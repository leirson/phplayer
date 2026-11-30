(function (global) {
    'use strict';

    function normalizeServerUrl(raw) {
        var clean = String(raw || '').trim();
        if (!clean) return global.PHPlayerConfig ? global.PHPlayerConfig.DEFAULT_SERVER_URL : 'http://localhost';
        clean = clean.replace(/\s+/g, '');
        if (!/^https?:\/\//i.test(clean)) {
            clean = 'http://' + clean;
        }
        clean = clean.replace(/\/(samsung-tizen|lg-webos)(\/index\.html)?\/?$/i, '');
        clean = clean.replace(/\/(api|index|mobile)\.php$/i, '');
        return clean.replace(/\/+$/, '');
    }

    function flipProtocol(url) {
        var hasCustomPort = /^http:\/\/[^\/]+:(\d+)/i.exec(url);
        if (hasCustomPort && hasCustomPort[1] !== '80') return '';
        if (/^http:\/\//i.test(url)) return 'https://' + url.slice(7);
        if (/^https:\/\//i.test(url)) return 'http://' + url.slice(8);
        return '';
    }

    function probeNetworkReachability(url) {
        if (typeof global.fetch !== 'function') {
            return Promise.resolve('unknown');
        }
        return new Promise(function (resolve) {
            var done = false;
            var timer = setTimeout(function () {
                if (!done) { done = true; resolve('unreachable'); }
            }, 4500);
            try {
                global.fetch(url, { mode: 'no-cors', cache: 'no-store' }).then(function () {
                    if (!done) { done = true; clearTimeout(timer); resolve('cors_blocked'); }
                }, function () {
                    if (!done) { done = true; clearTimeout(timer); resolve('unreachable'); }
                });
            } catch (e) {
                if (!done) { done = true; clearTimeout(timer); resolve('unknown'); }
            }
        });
    }

    function extractJsonPayload(raw) {
        var text = String(raw || '').replace(/^\uFEFF/, '').trim();
        var iArr = text.indexOf('[');
        var iObj = text.indexOf('{');
        var start = -1;
        if (iArr !== -1 && (iObj === -1 || iArr < iObj)) {
            start = iArr;
        } else if (iObj !== -1) {
            start = iObj;
        }
        return start >= 0 ? text.slice(start) : text;
    }

    function PhPlayerApi(initialUrl) {
        this.serverUrl = normalizeServerUrl(initialUrl);
        this.currentUsername = '';
        this._serverUrlExplicitProtocol = /^https?:\/\//i.test(String(initialUrl || '').trim());
    }

    PhPlayerApi.prototype.updateServerUrl = function (raw) {
        this._serverUrlExplicitProtocol = /^https?:\/\//i.test(String(raw || '').trim());
        this.serverUrl = normalizeServerUrl(raw);
        return this.serverUrl;
    };

    PhPlayerApi.prototype.apiEndpoint = function (route, params, includeAuthUser, baseOverride) {
        var base = baseOverride || this.serverUrl;
        var url = base + '/api.php?route=' + encodeURIComponent(route);
        var hasAdminParam = false;
        if (params) {
            var keys = Object.keys(params);
            for (var i = 0; i < keys.length; i++) {
                var k = keys[i];
                if (k === 'admin_username') hasAdminParam = true;
                url += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(String(params[k]));
            }
        }
        if (includeAuthUser !== false && this.currentUsername && !hasAdminParam) {
            url += '&admin_username=' + encodeURIComponent(this.currentUsername);
        }
        return url;
    };

    PhPlayerApi.prototype.buildMediaUrl = function (relativeOrAbsolute) {
        var clean = String(relativeOrAbsolute || '').trim();
        if (!clean) return '';
        var lower = clean.toLowerCase();
        if (lower === 'no_cover' || lower === 'no_photo' || lower === 'null' || lower === 'undefined') {
            return '';
        }
        if (/^https?:\/\//i.test(clean)) {
            return clean.replace(/ /g, '%20');
        }
        var norm = clean.replace(/^\/+/, '');
        var qIdx = norm.indexOf('?');
        var pathPart = qIdx >= 0 ? norm.slice(0, qIdx) : norm;
        var queryPart = qIdx >= 0 ? norm.slice(qIdx) : '';
        var segs = pathPart.split('/');
        var encodedSegs = [];
        for (var i = 0; i < segs.length; i++) {
            var seg = segs[i];
            if (seg.indexOf('%') !== -1) {
                encodedSegs.push(seg.replace(/ /g, '%20'));
            } else {
                encodedSegs.push(encodeURIComponent(seg));
            }
        }
        return this.serverUrl + '/' + encodedSegs.join('/') + queryPart;
    };

    PhPlayerApi.prototype.buildTrackStreamUrl = function (trackId) {
        return this.apiEndpoint('stream', { id: trackId }, true);
    };

    PhPlayerApi.prototype.buildProxyAudioUrl = function (targetUrl, name) {
        return this.apiEndpoint('proxy_radio', { url: targetUrl, name: name || '' }, true);
    };

    PhPlayerApi.prototype.buildRadioStreamUrl = function (station, useProxy) {
        var target = (station.resolvedUrl && station.resolvedUrl.trim()) ? station.resolvedUrl.trim() : station.url;
        if (useProxy) {
            return this.apiEndpoint('proxy_radio', { url: target, name: station.name || '' }, true);
        }
        return target;
    };

    PhPlayerApi.prototype.buildVideoStreamUrl = function (item, transcodeMode, audioTrack, seekSec) {
        var base = this.buildMediaUrl(
            item.streamUrl || ('api.php?route=video_stream&type=' + encodeURIComponent(item.type) + '&file=' + encodeURIComponent(item.file))
        );
        var sep = base.indexOf('?') !== -1 ? '&' : '?';
        var extra = [];
        if (this.currentUsername) {
            extra.push('admin_username=' + encodeURIComponent(this.currentUsername));
        }
        if (transcodeMode === 'audio' || transcodeMode === 'full') {
            extra.push('transcode=' + encodeURIComponent(transcodeMode));
            if (audioTrack > 0) extra.push('audio_track=' + String(audioTrack));
            if (seekSec > 0.5) extra.push('t=' + String(Math.floor(seekSec)));
        }
        return extra.length ? (base + sep + extra.join('&')) : base;
    };

    /**
     * Requisição CORS simples (sem cabeçalhos customizados que disparam preflight OPTIONS)
     * ideal para pacotes Tizen .wgt rodando em origem file:// na Smart TV Samsung.
     */
    PhPlayerApi.prototype._requestRaw = function (method, url, bodyStr, contentType) {
        var self = this;
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open(method, url, true);
            xhr.timeout = 20000;
            if (method === 'POST' && contentType) {
                try {
                    xhr.setRequestHeader('Content-Type', contentType);
                } catch (e) {}
            }
            xhr.onload = function () {
                if (xhr.responseURL) {
                    var apiIdx = xhr.responseURL.toLowerCase().indexOf('/api.php');
                    if (apiIdx > 0) {
                        var canonical = normalizeServerUrl(xhr.responseURL.slice(0, apiIdx));
                        if (canonical && canonical !== self.serverUrl) {
                            self.serverUrl = canonical;
                        }
                    }
                }
                var raw = extractJsonPayload(xhr.responseText || '');
                if ((xhr.status < 200 || xhr.status >= 300) && !(xhr.status === 0 && raw.length > 0)) {
                    var msg = 'HTTP ' + xhr.status;
                    try {
                        var errObj = JSON.parse(raw);
                        if (errObj && errObj.error) msg = errObj.error;
                    } catch (e) {}
                    var err = new Error(msg);
                    err.httpStatus = xhr.status;
                    reject(err);
                    return;
                }
                try {
                    resolve(JSON.parse(raw));
                } catch (parseErr) {
                    var pe = new Error('Resposta inválida em ' + url + ' (verifique se o endereço aponta para a pasta do PHPlayer).');
                    pe.httpStatus = xhr.status;
                    reject(pe);
                }
            };
            xhr.onerror = function () {
                var netErr = new Error('Não foi possível alcançar ' + url + ' (verifique IP/domínio, porta, Wi-Fi da TV ou HTTPS).');
                netErr.isNetworkError = true;
                netErr.httpStatus = 0;
                reject(netErr);
            };
            xhr.ontimeout = function () {
                var toErr = new Error('Tempo esgotado ao conectar em ' + url + '.');
                toErr.isNetworkError = true;
                toErr.httpStatus = 0;
                reject(toErr);
            };
            try {
                xhr.send(bodyStr || null);
            } catch (sendErr) {
                var se = new Error('Erro ao enviar requisição para ' + url + ': ' + (sendErr && sendErr.message ? sendErr.message : 'bloqueado'));
                se.isNetworkError = true;
                se.httpStatus = 0;
                reject(se);
            }
        });
    };

    PhPlayerApi.prototype._request = function (method, url, bodyObj) {
        if (method === 'POST') {
            return this._requestRaw('POST', url, JSON.stringify(bodyObj || {}), 'text/plain; charset=UTF-8');
        }
        return this._requestRaw('GET', url, null, null);
    };

    PhPlayerApi.prototype._pingBase = function (baseUrl) {
        var self = this;
        var url = this.apiEndpoint('android_ping', { _t: Date.now() }, false, baseUrl);
        return this._requestRaw('GET', url, null, null).then(function (obj) {
            if (obj && (obj.success || obj.status === 'online')) {
                if (self.serverUrl !== baseUrl && self.serverUrl.indexOf('http') !== 0) {
                    self.serverUrl = baseUrl;
                }
                var stats = obj.stats || {};
                return {
                    online: true,
                    version: obj.version || '',
                    serverUrl: self.serverUrl,
                    tracksCount: Number(stats.tracks) || 0,
                    artistsCount: Number(stats.artists) || 0,
                    albumsCount: Number(stats.albums) || 0,
                    error: null
                };
            }
            throw new Error('O servidor respondeu, mas não é uma API PHPlayer válida.');
        });
    };

    PhPlayerApi.prototype.ping = function () {
        var self = this;
        var primary = this.serverUrl;
        return this._pingBase(primary).catch(function (firstErr) {
            function buildDiagFailure() {
                if (firstErr && firstErr.isNetworkError) {
                    var probeUrl = self.apiEndpoint('android_ping', { _probe: Date.now() }, false, primary);
                    return probeNetworkReachability(probeUrl).then(function (probeRes) {
                        var detail = firstErr.message || 'Servidor inacessível';
                        if (probeRes === 'cors_blocked') {
                            detail = 'Servidor alcançável em ' + primary + ', mas bloqueado por CORS (atualize .htaccess e api.php no servidor).';
                        } else if (probeRes === 'unreachable') {
                            detail = 'TV Samsung sem acesso de rede a ' + primary + ' (verifique se a TV está na mesma rede e se a porta está liberada no firewall).';
                        }
                        return {
                            online: false,
                            version: '',
                            serverUrl: self.serverUrl,
                            tracksCount: 0,
                            artistsCount: 0,
                            albumsCount: 0,
                            error: detail
                        };
                    });
                }
                return Promise.resolve({
                    online: false,
                    version: '',
                    serverUrl: self.serverUrl,
                    tracksCount: 0,
                    artistsCount: 0,
                    albumsCount: 0,
                    error: firstErr && firstErr.message ? firstErr.message : 'Servidor inacessível'
                });
            }

            var alt = flipProtocol(primary);
            if (!alt || (!firstErr.isNetworkError && firstErr.httpStatus !== 0 && firstErr.httpStatus !== 400)) {
                return buildDiagFailure();
            }
            return self._pingBase(alt).then(function (okRes) {
                self.serverUrl = okRes.serverUrl || alt;
                okRes.serverUrl = self.serverUrl;
                return okRes;
            }).catch(function () {
                return buildDiagFailure();
            });
        });
    };

    PhPlayerApi.prototype.login = function (username, password) {
        var self = this;
        var cleanUser = String(username || '').trim();
        var cleanPass = String(password || '');
        if (!cleanUser || !cleanPass.trim()) {
            return Promise.reject(new Error('Informe o usuário e a senha.'));
        }

        return this.ping().then(function (pingRes) {
            if (!pingRes.online) {
                throw new Error(pingRes.error || ('Não foi possível conectar em ' + self.serverUrl));
            }
            var loginUrl = self.apiEndpoint('login', null, false);
            var jsonPayload = JSON.stringify({ username: cleanUser, password: cleanPass });

            return self._requestRaw('POST', loginUrl, jsonPayload, 'text/plain; charset=UTF-8')
                .catch(function (err) {
                    if (err && (err.isNetworkError || err.httpStatus === 400 || err.httpStatus === 415)) {
                        var formBody = 'username=' + encodeURIComponent(cleanUser) + '&password=' + encodeURIComponent(cleanPass);
                        return self._requestRaw('POST', loginUrl, formBody, 'application/x-www-form-urlencoded; charset=UTF-8');
                    }
                    throw err;
                });
        }).then(function (obj) {
            if (!obj || !obj.success) {
                throw new Error((obj && obj.error) || 'Usuário ou senha incorretos.');
            }
            var user = {
                username: obj.username || cleanUser,
                role: obj.role || 'ouvinte',
                isAdmin: String(obj.role || '').toLowerCase() === 'admin'
            };
            self.currentUsername = user.username;
            return user;
        });
    };

    PhPlayerApi.prototype.getTracks = function () {
        var self = this;
        return this._request('GET', this.apiEndpoint('tracks', null, true), null)
            .then(function (arr) {
                if (!Array.isArray(arr)) return [];
                var out = [];
                for (var i = 0; i < arr.length; i++) {
                    var o = arr[i];
                    if (!o) continue;
                    var id = String(o.id || '').trim();
                    if (!id || id === '0') continue;
                    var coverRaw = o.cover_url || o.coverUrl || '';
                    out.push({
                        id: id,
                        title: (o.title && String(o.title).trim()) || 'Sem Título',
                        artist: (o.artist && String(o.artist).trim()) || 'Artista Desconhecido',
                        album: (o.album && String(o.album).trim()) || 'Single',
                        genre: String(o.genre || ''),
                        fileName: String(o.file_name || o.fileName || ''),
                        duration: Number(o.duration) || 0,
                        coverUrl: self.buildMediaUrl(coverRaw),
                        playCount: Number(o.play_count) || 0,
                        albumYear: String(o.album_year || ''),
                        trackNumber: Number(o.track_number) || 0,
                        createdAt: String(o.created_at || o.createdAt || ''),
                        remoteUrl: '',
                        isPodcast: String(o.genre || '').toLowerCase() === 'podcast'
                    });
                }
                return out;
            });
    };

    PhPlayerApi.prototype.getArtistPhotos = function () {
        var self = this;
        return this._request('GET', this.apiEndpoint('artist_photos', null, true), null)
            .then(function (obj) {
                var photos = (obj && obj.photos) ? obj.photos : {};
                var map = {};
                var keys = Object.keys(photos);
                for (var i = 0; i < keys.length; i++) {
                    var k = keys[i];
                    var val = String(photos[k] || '').trim();
                    if (val && val !== 'no_photo' && val !== 'no_cover') {
                        map[k.toLowerCase()] = self.buildMediaUrl(val);
                    }
                }
                return map;
            })
            .catch(function () { return {}; });
    };

    PhPlayerApi.prototype.getFavorites = function (username) {
        if (!username || username === 'visitante') return Promise.resolve([]);
        return this._request('GET', this.apiEndpoint('favorites', { username: username }, true), null)
            .then(function (arr) {
                if (!Array.isArray(arr)) return [];
                return arr.map(function (id) { return String(id).trim(); }).filter(Boolean);
            })
            .catch(function () { return []; });
    };

    PhPlayerApi.prototype.toggleFavorite = function (username, trackId) {
        if (!username || username === 'visitante') return Promise.resolve([]);
        return this._request('POST', this.apiEndpoint('favorites_toggle', null, true), {
            username: username,
            trackId: parseInt(trackId, 10) || 0
        }).then(function (arr) {
            if (!Array.isArray(arr)) return [];
            return arr.map(function (id) { return String(id).trim(); }).filter(Boolean);
        });
    };

    PhPlayerApi.prototype.getPlaylists = function (username) {
        var params = (username && username !== 'visitante') ? { username: username } : null;
        return this._request('GET', this.apiEndpoint('playlists', params, true), null)
            .then(function (arr) {
                if (!Array.isArray(arr)) return [];
                return arr.map(function (o, i) {
                    var ids = Array.isArray(o.trackIds) ? o.trackIds.map(function (t) { return String(t).trim(); }).filter(Boolean) : [];
                    return {
                        id: String(o.id || i),
                        name: o.name || 'Playlist',
                        username: o.username || '',
                        trackIds: ids
                    };
                });
            })
            .catch(function () { return []; });
    };

    PhPlayerApi.prototype.getRadios = function () {
        return this._request('GET', this.apiEndpoint('radios', null, true), null)
            .then(function (arr) {
                if (!Array.isArray(arr)) return [];
                return arr.map(function (o, i) {
                    return {
                        id: String(o.id || ('radio-' + i)),
                        name: o.name || 'Rádio',
                        url: o.url || '',
                        resolvedUrl: o.resolved_url || ''
                    };
                });
            })
            .catch(function () { return []; });
    };

    PhPlayerApi.prototype.getPodcasts = function () {
        var self = this;
        return this._request('GET', this.apiEndpoint('podcasts', null, true), null)
            .then(function (arr) {
                if (!Array.isArray(arr)) return [];
                var out = [];
                for (var i = 0; i < arr.length; i++) {
                    var o = arr[i];
                    if (!o) continue;
                    var podName = (o.name && String(o.name).trim()) || 'Podcast';
                    var podArtist = (o.artist && String(o.artist).trim()) || podName;
                    var rawShowCover = o.coverUrl || o.cover_url || '';
                    var showCover = self.buildMediaUrl(rawShowCover);
                    var epsArr = Array.isArray(o.episodes) ? o.episodes : [];
                    var episodes = [];
                    for (var j = 0; j < epsArr.length; j++) {
                        var eo = epsArr[j];
                        if (!eo) continue;
                        var eid = String(eo.id || '').trim();
                        if (!eid || eid === '0') continue;
                        var epFileName = String(eo.fileName || eo.file_name || '');
                        var rawEpCover = eo.coverUrl || eo.cover_url || rawShowCover;
                        var epRemoteUrl = eo.remoteUrl || eo.remote_url || (/^https?:\/\//i.test(epFileName) ? epFileName : '');
                        episodes.push({
                            id: eid,
                            title: (eo.title && String(eo.title).trim()) || ('Episódio ' + (j + 1)),
                            artist: (eo.artist && String(eo.artist).trim()) || podArtist,
                            album: (eo.album && String(eo.album).trim()) || podName,
                            genre: 'Podcast',
                            fileName: epFileName,
                            duration: Number(eo.duration) || 0,
                            coverUrl: self.buildMediaUrl(rawEpCover) || showCover,
                            playCount: Number(eo.play_count) || 0,
                            albumYear: '',
                            trackNumber: j + 1,
                            createdAt: String(eo.createdAt || eo.created_at || ''),
                            remoteUrl: epRemoteUrl,
                            isPodcast: true
                        });
                    }
                    var finalCover = showCover;
                    if (!finalCover) {
                        for (var c = 0; c < episodes.length; c++) {
                            if (episodes[c].coverUrl) {
                                finalCover = episodes[c].coverUrl;
                                break;
                            }
                        }
                    }
                    out.push({
                        name: podName,
                        artist: podArtist,
                        coverUrl: finalCover,
                        episodes: episodes
                    });
                }
                return out;
            })
            .catch(function () { return []; });
    };

    PhPlayerApi.prototype.getLyrics = function (artist, title) {
        return this._request('GET', this.apiEndpoint('lyrics', { artist: artist, title: title }, true), null)
            .then(function (obj) {
                return (obj && obj.lyrics) ? String(obj.lyrics) : 'Letra não encontrada.';
            })
            .catch(function () {
                return 'Não foi possível carregar a letra no momento.';
            });
    };

    PhPlayerApi.prototype.logPlay = function (username, songId) {
        var sid = parseInt(songId, 10);
        if (!username || username === 'visitante' || isNaN(sid) || sid <= 0) return Promise.resolve();
        return this._request('POST', this.apiEndpoint('log_play', null, true), {
            username: username,
            song_id: sid
        }).catch(function () {});
    };

    PhPlayerApi.prototype.getVideosList = function (type) {
        var self = this;
        return this._request('GET', this.apiEndpoint('videos_list', { type: type }, true), null)
            .then(function (obj) {
                if (!obj || !obj.success || !Array.isArray(obj.videos)) return [];
                return obj.videos.map(function (o) {
                    var fileVal = o.file || '';
                    var fileNameVal = o.file_name || '';
                    return {
                        type: type,
                        artist: o.artist || 'Diversos',
                        title: o.title || fileNameVal || 'Vídeo',
                        fileName: fileNameVal,
                        file: fileVal,
                        watchedKey: String(type).toLowerCase() + '|' + (fileVal || fileNameVal),
                        subfolder: o.subfolder || '',
                        ext: o.ext || '',
                        size: Number(o.size) || 0,
                        poster: self.buildMediaUrl(o.poster || ''),
                        fallbackPoster: self.buildMediaUrl(o.fallback_poster || ''),
                        chaptersCount: Number(o.chapters_count) || 0,
                        subtitle: self.buildMediaUrl(o.subtitle || ''),
                        streamUrl: o.stream_url || ''
                    };
                });
            })
            .catch(function () { return []; });
    };

    PhPlayerApi.prototype.getVideoInfo = function (type, relFile) {
        return this._request('GET', this.apiEndpoint('video_info', { type: type, file: relFile }, true), null)
            .then(function (obj) {
                if (!obj || !obj.success) return null;
                var tracks = Array.isArray(obj.audio_tracks) ? obj.audio_tracks.map(function (t, i) {
                    return {
                        index: Number(t.index !== undefined ? t.index : i),
                        codec: String(t.codec || ''),
                        language: String(t.language || ''),
                        title: String(t.title || ''),
                        channels: Number(t.channels) || 0,
                        isStrictAc3: !!t.is_strict_ac3
                    };
                }) : [];
                return {
                    duration: Number(obj.duration) || 0,
                    defaultAudioIsAc3: !!obj.default_audio_is_ac3,
                    hasAc3: !!obj.has_ac3,
                    ffmpegAvailable: !!obj.ffmpeg_available,
                    needsVideoTranscode: !!obj.needs_video_transcode,
                    audioTracks: tracks
                };
            })
            .catch(function () { return null; });
    };

    PhPlayerApi.prototype.getVideoChapters = function (relFile) {
        return this._request('GET', this.apiEndpoint('video_chapters', { type: 'shows', file: relFile }, true), null)
            .then(function (obj) {
                var arr = (obj && Array.isArray(obj.chapters)) ? obj.chapters : [];
                var chapters = arr.map(function (c, i) {
                    return {
                        id: Number(c.id || (i + 1)),
                        title: c.title || ('Capítulo ' + (i + 1)),
                        timeSeconds: Number(c.time_seconds) || 0,
                        subtitle: String(c.subtitle || '')
                    };
                });
                return {
                    chapters: chapters,
                    hasShowSubtitle: !!(obj && obj.has_show_subtitle),
                    showSubtitle: (obj && obj.show_subtitle) ? String(obj.show_subtitle) : '',
                    showSubtitleFile: (obj && obj.show_subtitle_file) ? String(obj.show_subtitle_file) : ''
                };
            })
            .catch(function () {
                return { chapters: [], hasShowSubtitle: false, showSubtitle: '', showSubtitleFile: '' };
            });
    };

    PhPlayerApi.prototype.saveVideoChapters = function (relFile, chapters) {
        var sorted = chapters.slice().sort(function (a, b) { return a.timeSeconds - b.timeSeconds; });
        var payload = {
            type: 'shows',
            file: relFile,
            chapters: sorted.map(function (ch) {
                return {
                    title: ch.title,
                    time_seconds: ch.timeSeconds,
                    subtitle: ch.subtitle || ''
                };
            })
        };
        return this._request('POST', this.apiEndpoint('video_chapters_save', null, true), payload)
            .then(function (obj) {
                if (!obj || !obj.success) {
                    throw new Error((obj && obj.error) || 'Erro ao salvar capítulos.');
                }
                var arr = Array.isArray(obj.chapters) ? obj.chapters : [];
                return arr.map(function (c, i) {
                    return {
                        id: Number(c.id || (i + 1)),
                        title: c.title || ('Capítulo ' + (i + 1)),
                        timeSeconds: Number(c.time_seconds) || 0,
                        subtitle: String(c.subtitle || '')
                    };
                });
            });
    };

    PhPlayerApi.prototype._requestTextRaw = function (url, timeoutMs) {
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', url, true);
            xhr.timeout = timeoutMs || 10000;
            xhr.onload = function () {
                if (xhr.status >= 200 && xhr.status < 300) {
                    resolve(String(xhr.responseText || ''));
                } else {
                    reject(new Error('HTTP ' + xhr.status));
                }
            };
            xhr.onerror = function () {
                reject(new Error('Falha de rede ao consultar ' + url));
            };
            xhr.ontimeout = function () {
                reject(new Error('Tempo esgotado ao consultar ' + url));
            };
            try {
                xhr.send(null);
            } catch (e) {
                reject(e);
            }
        });
    };

    function compareSemver(a, b) {
        var pa = String(a || '').replace(/^v/i, '').split('.');
        var pb = String(b || '').replace(/^v/i, '').split('.');
        var len = Math.max(pa.length, pb.length);
        for (var i = 0; i < len; i++) {
            var na = parseInt(pa[i], 10) || 0;
            var nb = parseInt(pb[i], 10) || 0;
            if (na !== nb) return na > nb ? 1 : -1;
        }
        return 0;
    }

    PhPlayerApi.prototype.checkAppUpdate = function (currentVersion) {
        var self = this;
        var curVer = String(currentVersion || (global.PHPlayerConfig ? global.PHPlayerConfig.APP_VERSION : '2.0.0'));
        var ts = Date.now();
        var rawBase = 'https://raw.githubusercontent.com/leirson/phplayer/main';
        var defaultUrls = [
            rawBase + '/phplayertizen.wgt',
            'https://github.com/leirson/phplayer/raw/main/phplayertizen.wgt',
            'https://github.com/leirson/phplayer/releases/latest/download/phplayertizen.wgt',
            self.apiEndpoint('download_tizen_wgt', null, false)
        ];

        function buildResult(latestVer, changelogText, urls) {
            var cleanLatest = String(latestVer || '').trim();
            return {
                currentVersion: curVer,
                latestVersion: cleanLatest,
                hasUpdate: cleanLatest ? (compareSemver(cleanLatest, curVer) > 0) : false,
                changelog: String(changelogText || '').trim(),
                downloadUrl: (urls && urls.length) ? urls[0] : defaultUrls[0],
                downloadUrls: (urls && urls.length) ? urls : defaultUrls,
                repoUrl: 'https://github.com/leirson/phplayer/phplayertizen.wgt'
            };
        }

        // 1. Consulta direta ao GitHub (repositório oficial leirson/phplayer)
        return Promise.all([
            self._requestTextRaw(rawBase + '/samsung-tizen/config.xml?t=' + ts, 9000).catch(function () { return ''; }),
            self._requestTextRaw(rawBase + '/version.php?t=' + ts, 9000).catch(function () { return ''; }),
            self._requestTextRaw(rawBase + '/changelog.php?t=' + ts, 9000).catch(function () { return ''; })
        ]).then(function (texts) {
            var latest = '';
            if (texts[0]) {
                var mXml = /<widget[^>]*\bversion=["']([0-9]+(?:\.[0-9]+)*)["']/i.exec(texts[0]);
                if (mXml && mXml[1]) latest = mXml[1].trim();
            }
            if (texts[1]) {
                var mVer = /PHPLAYER_VERSION['"]\s*,\s*['"]([0-9]+(?:\.[0-9]+)*)['"]/.exec(texts[1]);
                if (mVer && mVer[1]) {
                    if (!latest || compareSemver(mVer[1], latest) > 0) {
                        latest = mVer[1];
                    }
                }
            }
            var changelogSummary = '';
            if (texts[2]) {
                var mCh = /-\s*\*\*([^*]+)\*\*/.exec(texts[2]);
                if (mCh && mCh[1]) changelogSummary = mCh[1].trim();
            }
            if (latest) {
                return buildResult(latest, changelogSummary, defaultUrls);
            }
            // 2. Fallback via servidor PHP local (útil em TVs Samsung antigas com certificados SSL desatualizados)
            return self._request('GET', self.apiEndpoint('check_app_update', { platform: 'tizen', current: curVer, _t: ts }, false), null)
                .then(function (obj) {
                    if (obj && obj.ok && obj.latest_version) {
                        var srvUrls = Array.isArray(obj.download_urls) && obj.download_urls.length ? obj.download_urls.slice() : defaultUrls.slice();
                        var srvFallback = self.apiEndpoint('download_tizen_wgt', null, false);
                        if (srvUrls.indexOf(srvFallback) === -1) srvUrls.push(srvFallback);
                        return buildResult(obj.latest_version, obj.changelog || '', srvUrls);
                    }
                    throw new Error((obj && obj.error) || 'Não foi possível consultar a versão no GitHub.');
                });
        });
    };

    global.PhPlayerApi = PhPlayerApi;
})(window);
