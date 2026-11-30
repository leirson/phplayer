(function (global) {
    'use strict';

    var STORAGE_SERVER = 'phplayer_tizen_server_url';
    var STORAGE_USER = 'phplayer_tizen_user';
    var STORAGE_ROLE = 'phplayer_tizen_role';
    var STORAGE_PROFILES = 'phplayer_tizen_profiles';
    var STORAGE_WATCHED_PREFIX = 'phplayer_tizen_watched_';

    var NAV_TABS = [
        { id: 'home', label: 'Início' },
        { id: 'artists', label: 'Artistas' },
        { id: 'albums', label: 'Álbuns' },
        { id: 'songs', label: 'Músicas' },
        { id: 'favorites', label: 'Favoritas' },
        { id: 'playlists', label: 'Playlists' },
        { id: 'shows', label: 'Shows' },
        { id: 'clips', label: 'Clipes' },
        { id: 'radios', label: 'Rádios' },
        { id: 'podcasts', label: 'Podcasts' },
        { id: 'search', label: 'Buscar' },
        { id: 'settings', label: 'Config.' }
    ];

    var ASPECT_MODES = [
        { id: 'original', label: 'Original', cls: '' },
        { id: 'fill', label: 'Preencher', cls: 'aspect-fill' },
        { id: 'zoom', label: 'Zoom', cls: 'aspect-cover' }
    ];

    var NAV_ICONS = {
        home: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/></svg>',
        artists: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 5-6 8-6s6.5 2 8 6"/></svg>',
        albums: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/></svg>',
        songs: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>',
        favorites: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5l-1.4-1.3C5.4 14.6 2 11.5 2 7.8 2 5 4.2 3 7 3c1.7 0 3.4.8 4.4 2.1h1.2C13.6 3.8 15.3 3 17 3c2.8 0 5 2 5 4.8 0 3.7-3.4 6.8-8.6 11.4L12 20.5z"/></svg>',
        playlists: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="18" y2="6"/><line x1="4" y1="11" x2="18" y2="11"/><line x1="4" y1="16" x2="12" y2="16"/><polygon points="16,14 21,17 16,20" fill="currentColor" stroke="none"/></svg>',
        shows: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><polygon points="10,8.5 15.5,11 10,13.5" fill="currentColor" stroke="none"/></svg>',
        clips: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="4" x2="7" y2="20"/><line x1="17" y1="4" x2="17" y2="20"/><line x1="3" y1="12" x2="21" y2="12"/></svg>',
        radios: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="2"/><path d="M8.5 8.5a5 5 0 0 0 0 7"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M5.5 5.5a9.5 9.5 0 0 0 0 13"/><path d="M18.5 5.5a9.5 9.5 0 0 1 0 13"/></svg>',
        podcasts: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0"/><line x1="12" y1="18" x2="12" y2="22"/><line x1="8" y1="22" x2="16" y2="22"/></svg>',
        search: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="20" y1="20" x2="16.2" y2="16.2"/></svg>',
        settings: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l-.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.08a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>'
    };

    var CHECK_CIRCLE_SVG = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="8.5 12.5 11 15 16 9.5"/></svg>';

    var cfg = global.PHPlayerConfig || {
        APP_VERSION: '2.0.0',
        APP_ID: 'PHPlYrTzn1.PHPlayerTV',
        getInitialServerUrl: function () { return 'http://192.168.8.100:8085'; }
    };
    var api = new global.PhPlayerApi(cfg.getInitialServerUrl());

    var state = {
        screen: 'login', // 'profiles' | 'login' | 'main'
        profiles: [],
        manageProfiles: false,
        user: null,
        activeTab: 'home',
        isLoadingLibrary: false,
        statusBanner: '',
        tracks: [],
        musicTracks: [],
        artistPhotos: {},
        favorites: {},
        watchedVideos: {},
        playlists: [],
        radios: [],
        podcasts: [],
        shows: [],
        clips: [],
        artistsList: [],
        albumsList: [],
        artistLetter: 'TODOS',
        videoArtistFilter: { shows: '', clips: '' },
        songsDisplayLimit: 120,
        searchQuery: '',
        detail: null, // { type: 'artist'|'album'|'playlist'|'podcast', key: ... }
        audioOverlayOpen: false,
        audioSideTab: 'queue', // 'queue' | 'lyrics'
        lyricsText: '',
        lyricsKey: '',
        audio: {
            queue: [],
            index: -1,
            radio: null,
            isPlaying: false,
            shuffle: false,
            repeat: 'off', // 'off' | 'all' | 'one'
            fallbacks: [],
            fallbackIdx: 0,
            radioProxyTried: false,
            error: ''
        },
        video: {
            isOpen: false,
            playlist: [],
            index: -1,
            sessionId: 0,
            info: null,
            chapters: [],
            showCues: [],
            chapterCues: [],
            subtitlesEnabled: true,
            transcodeMode: 'direct',
            audioTrackIndex: 0,
            seekOffsetSec: 0,
            durationSec: 0,
            aspectIdx: 0,
            fallbackTried: false,
            activeChapterIdx: -1,
            lastBannerChapterIdx: -1,
            clipIntroShown: false,
            clipOutroShown: false,
            drawerOpen: false,
            osdVisible: true,
            osdTimer: null,
            mtvTimer: null,
            toastTimer: null,
            markModalOpen: false,
            watchedDirty: false
        },
        exitModalOpen: false,
        update: {
            info: null,
            checking: false,
            installing: false,
            statusText: '',
            statusError: false,
            bannerDismissed: false,
            modalOpen: false
        }
    };

    /* ==================== TIZEN NATIVE SCREENSAVER & LIFECYCLE ==================== */

    function setTizenScreenSaver(enable) {
        try {
            if (global.webapis && global.webapis.appcommon && typeof global.webapis.appcommon.setScreenSaver === 'function') {
                var st = global.webapis.appcommon.AppCommonScreenSaverState;
                var val = enable
                    ? (st && st.SCREEN_SAVER_ON !== undefined ? st.SCREEN_SAVER_ON : 1)
                    : (st && st.SCREEN_SAVER_OFF !== undefined ? st.SCREEN_SAVER_OFF : 0);
                global.webapis.appcommon.setScreenSaver(val, function () {}, function () {});
            }
        } catch (e) {}
    }

    function refreshScreenSaverState() {
        var v = getVideoEl();
        var a = getAudioEl();
        var isPlayingMedia = (state.video.isOpen && v && !v.paused) || (a && !a.paused);
        setTizenScreenSaver(!isPlayingMedia);
    }

    /* ==================== HELPERS DOM & FORMATAÇÃO ==================== */

    function $(id) {
        return document.getElementById(id);
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    function makeFocusDiv(className) {
        var node = el('div', className);
        node.setAttribute('role', 'button');
        node.setAttribute('tabindex', '0');
        node.setAttribute('data-focusable', 'true');
        return node;
    }

    function clearNode(node) {
        while (node && node.firstChild) {
            node.removeChild(node.firstChild);
        }
    }

    function formatTime(sec) {
        var s = Math.max(0, Math.floor(Number(sec) || 0));
        var h = Math.floor(s / 3600);
        var m = Math.floor((s % 3600) / 60);
        var r = s % 60;
        var mm = (m < 10 ? '0' : '') + m;
        var rr = (r < 10 ? '0' : '') + r;
        return h > 0 ? (h + ':' + mm + ':' + rr) : (mm + ':' + rr);
    }

    function formatBytes(bytes) {
        var b = Number(bytes) || 0;
        if (b <= 0) return '';
        if (b >= 1073741824) return (b / 1073741824).toFixed(2) + ' GB';
        if (b >= 1048576) return (b / 1048576).toFixed(1) + ' MB';
        return Math.round(b / 1024) + ' KB';
    }

    function normalizeKey(str) {
        var base = String(str || '').trim().toLowerCase();
        if (base.normalize) {
            return base.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        return base;
    }

    function getInitialLetter(name) {
        var n = normalizeKey(name).toUpperCase();
        var ch = n.charAt(0);
        return (ch >= 'A' && ch <= 'Z') ? ch : '#';
    }

    function createArtImage(url, fallbackLetter, fallbackUrl) {
        var wrap = el('div', 'art-placeholder');
        var letter = el('span', 'art-fallback-letter', String(fallbackLetter || '♪').trim().slice(0, 2).toUpperCase() || '♪');
        wrap.appendChild(letter);
        if (!url && !fallbackUrl) return wrap;
        var img = document.createElement('img');
        img.className = 'art-img';
        img.alt = '';
        img.setAttribute('referrerpolicy', 'no-referrer');
        img.onload = function () {
            img.classList.add('loaded');
        };
        img.onerror = function () {
            if (fallbackUrl && img.src !== fallbackUrl) {
                img.src = fallbackUrl;
            } else {
                img.style.display = 'none';
            }
        };
        img.src = url || fallbackUrl;
        if (img.complete && img.naturalWidth > 0) {
            img.classList.add('loaded');
        }
        wrap.appendChild(img);
        return wrap;
    }

    function setBanner(msg) {
        state.statusBanner = msg || '';
        var b = $('status-banner');
        var ws = $('tv-workspace');
        if (!b) return;
        if (state.statusBanner) {
            b.textContent = state.statusBanner;
            b.classList.remove('hidden');
            if (ws) ws.classList.add('has-status-banner');
        } else {
            b.classList.add('hidden');
            if (ws) ws.classList.remove('has-status-banner');
        }
    }

    /* ==================== HISTÓRICO DE VÍDEOS JÁ VISTOS (✓ VISTO) POR PERFIL ==================== */

    function getWatchedStorageKey() {
        var srv = normalizeKey(api.serverUrl || 'default');
        var usr = normalizeKey((state.user && state.user.username) ? state.user.username : 'visitante');
        return STORAGE_WATCHED_PREFIX + srv + '::' + usr;
    }

    function getVideoWatchedKey(item) {
        if (!item) return '';
        if (item.watchedKey) return String(item.watchedKey);
        return String(item.type || 'video').toLowerCase() + '|' + String(item.file || item.fileName || item.title || '');
    }

    function loadWatchedVideos() {
        var map = {};
        try {
            var raw = global.localStorage.getItem(getWatchedStorageKey());
            if (raw) {
                var parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    for (var i = 0; i < parsed.length; i++) {
                        if (parsed[i]) map[String(parsed[i])] = true;
                    }
                } else if (parsed && typeof parsed === 'object') {
                    var keys = Object.keys(parsed);
                    for (var j = 0; j < keys.length; j++) {
                        if (parsed[keys[j]]) map[keys[j]] = true;
                    }
                }
            }
        } catch (e) {}
        state.watchedVideos = map;
        return map;
    }

    function saveWatchedVideos() {
        try {
            var keys = Object.keys(state.watchedVideos).filter(function (k) {
                return !!state.watchedVideos[k];
            });
            global.localStorage.setItem(getWatchedStorageKey(), JSON.stringify(keys));
        } catch (e) {}
    }

    function isVideoWatched(item) {
        var key = getVideoWatchedKey(item);
        return !!(key && state.watchedVideos[key]);
    }

    function markVideoWatched(item) {
        var key = getVideoWatchedKey(item);
        if (!key || state.watchedVideos[key]) return;
        state.watchedVideos[key] = true;
        state.video.watchedDirty = true;
        saveWatchedVideos();
        updateVideoWatchedButton();
    }

    function toggleVideoWatched(item) {
        var key = getVideoWatchedKey(item);
        if (!key) return false;
        if (state.watchedVideos[key]) {
            delete state.watchedVideos[key];
        } else {
            state.watchedVideos[key] = true;
        }
        state.video.watchedDirty = true;
        saveWatchedVideos();
        updateVideoWatchedButton();
        return !!state.watchedVideos[key];
    }

    function updateVideoWatchedButton() {
        var btn = $('btn-video-watched');
        if (!btn) return;
        var item = getCurrentVideo();
        var watched = item ? isVideoWatched(item) : false;
        btn.textContent = watched ? '✓ Visto' : 'Marcar visto';
        btn.className = 'tv-btn tv-btn-sm' + (watched ? ' tv-btn-accent' : '');
    }

    /* ==================== ESCALA RESPONSIVA FLUIDA (720p / 1080p / 4K) ==================== */

    function fitTvViewport() {
        var vw = global.innerWidth || 1920;
        var vh = global.innerHeight || 1080;
        var root = $('tv-root');
        if (root) root.style.transform = '';
        var base = Math.max(10, Math.min(18, Math.min(vw / 120, vh / 67.5)));
        document.documentElement.style.fontSize = base.toFixed(2) + 'px';
    }

    /* ==================== INDEXAÇÃO DA BIBLIOTECA ==================== */

    function rebuildCatalogIndexes() {
        var artistsMap = {};
        var albumsMap = {};
        var musicTracks = [];

        for (var i = 0; i < state.tracks.length; i++) {
            var t = state.tracks[i];
            if (t.isPodcast) continue;
            musicTracks.push(t);

            var aName = t.artist || 'Artista Desconhecido';
            var aKey = aName.toLowerCase();
            if (!artistsMap[aKey]) {
                artistsMap[aKey] = {
                    name: aName,
                    photo: state.artistPhotos[aKey] || t.coverUrl || '',
                    tracks: [],
                    albums: {}
                };
            }
            artistsMap[aKey].tracks.push(t);
            if (!artistsMap[aKey].photo && t.coverUrl) {
                artistsMap[aKey].photo = t.coverUrl;
            }
            var albName = t.album || 'Single';
            var albKey = aKey + '::' + albName.toLowerCase();
            artistsMap[aKey].albums[albKey] = true;

            if (!albumsMap[albKey]) {
                albumsMap[albKey] = {
                    key: albKey,
                    name: albName,
                    artist: aName,
                    year: t.albumYear || '',
                    coverUrl: t.coverUrl || '',
                    tracks: []
                };
            }
            albumsMap[albKey].tracks.push(t);
            if (!albumsMap[albKey].coverUrl && t.coverUrl) {
                albumsMap[albKey].coverUrl = t.coverUrl;
            }
        }

        var artists = Object.keys(artistsMap).map(function (k) {
            var item = artistsMap[k];
            item.albumCount = Object.keys(item.albums).length;
            return item;
        });
        artists.sort(function (a, b) {
            return normalizeKey(a.name).localeCompare(normalizeKey(b.name));
        });

        var albums = Object.keys(albumsMap).map(function (k) {
            var alb = albumsMap[k];
            alb.tracks.sort(function (a, b) {
                if (a.trackNumber && b.trackNumber && a.trackNumber !== b.trackNumber) {
                    return a.trackNumber - b.trackNumber;
                }
                return a.title.localeCompare(b.title);
            });
            return alb;
        });
        albums.sort(function (a, b) {
            return normalizeKey(a.name).localeCompare(normalizeKey(b.name));
        });

        state.musicTracks = musicTracks;
        state.artistsList = artists;
        state.albumsList = albums;
    }

    function loadAllLibraryData() {
        if (!state.user) return Promise.resolve();
        state.isLoadingLibrary = true;
        setBanner('');
        renderCurrentView();

        var username = state.user.username;
        return Promise.all([
            api.getTracks().catch(function () { return []; }),
            api.getArtistPhotos(),
            api.getFavorites(username),
            api.getPlaylists(username),
            api.getRadios(),
            api.getPodcasts(),
            api.getVideosList('shows'),
            api.getVideosList('clips')
        ]).then(function (results) {
            state.tracks = results[0] || [];
            state.artistPhotos = results[1] || {};
            var favArr = results[2] || [];
            var favMap = {};
            for (var i = 0; i < favArr.length; i++) favMap[favArr[i]] = true;
            state.favorites = favMap;
            state.playlists = results[3] || [];
            state.radios = results[4] || [];
            state.podcasts = results[5] || [];
            state.shows = results[6] || [];
            state.clips = results[7] || [];
            rebuildCatalogIndexes();
            state.isLoadingLibrary = false;
            renderCurrentView();
            if (!state.video.isOpen && !state.audioOverlayOpen) {
                global.TvNav.setScope('#main-shell', '.tv-nav-item.active');
            }
        }).catch(function (err) {
            state.isLoadingLibrary = false;
            setBanner('Erro ao sincronizar biblioteca: ' + (err && err.message ? err.message : 'Falha de conexão'));
            renderCurrentView();
        });
    }

    /* ==================== PERFIS SALVOS (ESTILO NETFLIX) ==================== */

    function getProfileInitials(name) {
        var clean = String(name || '').trim();
        if (!clean) return 'U';
        var parts = clean.split(/[\s._-]+/).filter(Boolean);
        if (parts.length >= 2) {
            return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
        }
        return clean.slice(0, 2).toUpperCase();
    }

    function normalizeProfileServer(raw) {
        var val = String(raw || '').trim();
        if (!val || (cfg.isLocalhostPlaceholder && cfg.isLocalhostPlaceholder(val))) {
            return cfg.DEFAULT_SERVER_URL || 'http://192.168.8.100:8085';
        }
        return val.replace(/\/+$/, '');
    }

    function loadSavedProfiles() {
        var list = [];
        try {
            var raw = global.localStorage.getItem(STORAGE_PROFILES);
            if (raw) {
                var parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    for (var i = 0; i < parsed.length; i++) {
                        var p = parsed[i];
                        if (!p || !p.username) continue;
                        var role = String(p.role || 'ouvinte');
                        list.push({
                            username: String(p.username).trim(),
                            role: role,
                            isAdmin: role.toLowerCase() === 'admin',
                            serverUrl: normalizeProfileServer(p.serverUrl),
                            colorIdx: typeof p.colorIdx === 'number' ? (Math.abs(p.colorIdx) % 6) : (i % 6),
                            lastUsedAt: Number(p.lastUsedAt) || 0
                        });
                    }
                }
            }
            if (!list.length) {
                var legacyUser = global.localStorage.getItem(STORAGE_USER);
                if (legacyUser && legacyUser.trim() && legacyUser.trim().toLowerCase() !== 'visitante') {
                    var legacyRole = global.localStorage.getItem(STORAGE_ROLE) || 'ouvinte';
                    var legacyServer = normalizeProfileServer(global.localStorage.getItem(STORAGE_SERVER));
                    list.push({
                        username: legacyUser.trim(),
                        role: legacyRole,
                        isAdmin: legacyRole.toLowerCase() === 'admin',
                        serverUrl: legacyServer,
                        colorIdx: 0,
                        lastUsedAt: Date.now()
                    });
                    saveSavedProfiles(list);
                }
            }
        } catch (e) {}

        list.sort(function (a, b) {
            return (b.lastUsedAt || 0) - (a.lastUsedAt || 0);
        });
        return list;
    }

    function saveSavedProfiles(list) {
        state.profiles = list.slice();
        try {
            global.localStorage.setItem(STORAGE_PROFILES, JSON.stringify(list));
        } catch (e) {}
    }

    function upsertSavedProfile(user, serverUrl) {
        var cleanUrl = normalizeProfileServer(serverUrl);
        var uname = String(user.username || '').trim();
        if (!uname || uname.toLowerCase() === 'visitante') return null;
        var list = state.profiles.slice();
        var found = null;
        for (var i = 0; i < list.length; i++) {
            if (list[i].username.toLowerCase() === uname.toLowerCase() &&
                list[i].serverUrl.toLowerCase() === cleanUrl.toLowerCase()) {
                list[i].username = uname;
                list[i].role = user.role || 'ouvinte';
                list[i].isAdmin = String(list[i].role).toLowerCase() === 'admin';
                list[i].lastUsedAt = Date.now();
                found = list[i];
                break;
            }
        }
        if (!found) {
            found = {
                username: uname,
                role: user.role || 'ouvinte',
                isAdmin: String(user.role || 'ouvinte').toLowerCase() === 'admin',
                serverUrl: cleanUrl,
                colorIdx: list.length % 6,
                lastUsedAt: Date.now()
            };
            list.push(found);
        }
        list.sort(function (a, b) { return (b.lastUsedAt || 0) - (a.lastUsedAt || 0); });
        saveSavedProfiles(list);
        return found;
    }

    function removeSavedProfile(profile) {
        var list = state.profiles.filter(function (p) {
            return !(p.username.toLowerCase() === profile.username.toLowerCase() &&
                p.serverUrl.toLowerCase() === profile.serverUrl.toLowerCase());
        });
        saveSavedProfiles(list);
        if (!list.length) {
            state.manageProfiles = false;
            openLoginScreen();
        } else {
            renderProfileScreen();
            global.TvNav.setScope('#profile-screen', '.profile-tile');
        }
    }

    function renderProfileScreen() {
        var row = $('profiles-row');
        if (!row) return;
        clearNode(row);

        var heading = $('profile-heading');
        var sub = $('profile-subtitle');
        var btnManage = $('btn-manage-profiles');

        if (state.manageProfiles) {
            heading.textContent = 'Gerenciar Perfis';
            sub.textContent = 'Selecione um perfil para removê-lo desta Smart TV Samsung';
            btnManage.textContent = 'Concluído';
            btnManage.className = 'tv-btn tv-btn-primary';
        } else {
            heading.textContent = 'Quem está assistindo?';
            sub.textContent = 'Selecione seu perfil para entrar sem digitar a senha novamente';
            btnManage.textContent = 'Gerenciar Perfis';
            btnManage.className = 'tv-btn';
        }

        for (var i = 0; i < state.profiles.length; i++) {
            (function (prof) {
                var tile = makeFocusDiv('profile-tile' + (state.manageProfiles ? ' manage-mode' : ''));
                var avatar = el('div', 'profile-avatar color-' + (prof.colorIdx % 6));
                avatar.appendChild(el('div', 'profile-avatar-shine'));
                avatar.appendChild(el('div', 'profile-avatar-initials', getProfileInitials(prof.username)));

                if (state.manageProfiles) {
                    var remOv = el('div', 'profile-remove-overlay');
                    remOv.appendChild(el('div', 'profile-remove-pill', 'Remover'));
                    avatar.appendChild(remOv);
                }
                tile.appendChild(avatar);
                tile.appendChild(el('div', 'profile-name', prof.username));
                tile.appendChild(el('div', 'profile-role-meta', prof.isAdmin ? 'Administrador' : 'Perfil'));

                tile.addEventListener('click', function () {
                    if (state.manageProfiles) {
                        removeSavedProfile(prof);
                    } else {
                        selectSavedProfile(prof);
                    }
                });
                row.appendChild(tile);
            })(state.profiles[i]);
        }

        if (!state.manageProfiles) {
            var addTile = makeFocusDiv('profile-tile');
            var addAv = el('div', 'profile-avatar add-avatar');
            addAv.appendChild(el('div', 'profile-add-plus', '+'));
            addTile.appendChild(addAv);
            addTile.appendChild(el('div', 'profile-name', 'Adicionar Perfil'));
            addTile.appendChild(el('div', 'profile-role-meta', 'Nova conta'));
            addTile.addEventListener('click', function () {
                openLoginScreen();
            });
            row.appendChild(addTile);
        }
    }

    function openProfileScreen(manageMode) {
        state.screen = 'profiles';
        state.manageProfiles = !!manageMode;
        $('main-shell').classList.add('hidden');
        $('login-screen').classList.add('hidden');
        $('audio-overlay').classList.add('hidden');
        $('video-overlay').classList.add('hidden');
        $('profile-screen').classList.remove('hidden');
        renderProfileScreen();
        global.TvNav.setScope('#profile-screen', '.profile-tile');
    }

    function selectSavedProfile(profile) {
        var targetUrl = normalizeProfileServer(profile.serverUrl);
        api.updateServerUrl(targetUrl);
        api.currentUsername = profile.username;
        var saved = upsertSavedProfile(profile, targetUrl) || profile;
        state.user = {
            username: saved.username,
            role: saved.role,
            isAdmin: saved.isAdmin,
            colorIdx: saved.colorIdx
        };
        try {
            global.localStorage.setItem(STORAGE_SERVER, api.serverUrl);
            global.localStorage.setItem(STORAGE_USER, saved.username);
            global.localStorage.setItem(STORAGE_ROLE, saved.role);
        } catch (e) {}
        enterMainShell();
    }

    /* ==================== LOGIN & AUTENTICAÇÃO ==================== */

    function showLoginStatus(msg, type) {
        var box = $('login-status');
        if (!box) return;
        box.textContent = msg || '';
        box.className = 'login-status-box' + (type ? (' ' + type) : '');
    }

    function openLoginScreen() {
        state.screen = 'login';
        $('profile-screen').classList.add('hidden');
        $('main-shell').classList.add('hidden');
        $('audio-overlay').classList.add('hidden');
        $('video-overlay').classList.add('hidden');
        $('login-screen').classList.remove('hidden');
        if (!api.serverUrl || (cfg.isLocalhostPlaceholder && cfg.isLocalhostPlaceholder(api.serverUrl))) {
            api.updateServerUrl(cfg.DEFAULT_SERVER_URL || 'http://192.168.8.100:8085');
        }
        $('input-server-url').value = api.serverUrl;
        $('input-username').value = '';
        $('input-password').value = '';
        $('login-version-text').textContent = 'Samsung Tizen TV · v' + cfg.APP_VERSION;
        var backBtn = $('btn-login-back-profiles');
        if (backBtn) {
            if (state.profiles.length > 0) backBtn.classList.remove('hidden');
            else backBtn.classList.add('hidden');
        }
        global.TvNav.setScope('#login-screen', '#input-username');
        handleTestServer();
    }

    function enterMainShell() {
        state.screen = 'main';
        loadWatchedVideos();
        $('profile-screen').classList.add('hidden');
        $('login-screen').classList.add('hidden');
        $('main-shell').classList.remove('hidden');
        var dot = $('sidebar-user-dot');
        var nameEl = $('sidebar-user-name');
        if (dot) {
            dot.className = 'sidebar-user-dot color-' + ((state.user.colorIdx || 0) % 6);
            dot.textContent = getProfileInitials(state.user.username);
        }
        if (nameEl) {
            nameEl.textContent = state.user.username + (state.user.isAdmin ? ' · Admin' : '');
        }
        renderSidebar();
        renderUpdateBanner();
        global.TvNav.setScope('#main-shell', '.tv-nav-item.active');
        loadAllLibraryData();
        checkForTizenAppUpdate(false);
    }

    function handleTestServer() {
        var urlVal = $('input-server-url').value;
        api.updateServerUrl(urlVal);
        showLoginStatus('Testando conexão com ' + api.serverUrl + '...', '');
        api.ping().then(function (res) {
            if (res.online) {
                $('input-server-url').value = api.serverUrl;
                try { global.localStorage.setItem(STORAGE_SERVER, api.serverUrl); } catch (e) {}
                showLoginStatus(
                    'Servidor online em ' + api.serverUrl + ' (v' + (res.version || '?') + ') · ' +
                    res.tracksCount + ' músicas · ' + res.artistsCount + ' artistas',
                    'success'
                );
            } else {
                showLoginStatus('Falha ao conectar: ' + (res.error || 'Verifique o endereço'), 'error');
            }
        });
    }

    function handleLoginSubmit() {
        var urlVal = $('input-server-url').value;
        var userVal = $('input-username').value;
        var passVal = $('input-password').value;
        api.updateServerUrl(urlVal);
        showLoginStatus('Conectando em ' + api.serverUrl + '...', '');
        api.login(userVal, passVal).then(function (user) {
            var saved = upsertSavedProfile(user, api.serverUrl);
            state.user = {
                username: user.username,
                role: user.role,
                isAdmin: user.isAdmin,
                colorIdx: saved ? saved.colorIdx : 0
            };
            $('input-server-url').value = api.serverUrl;
            try {
                global.localStorage.setItem(STORAGE_SERVER, api.serverUrl);
                global.localStorage.setItem(STORAGE_USER, user.username);
                global.localStorage.setItem(STORAGE_ROLE, user.role);
            } catch (e) {}
            showLoginStatus('Conectado com sucesso!', 'success');
            enterMainShell();
        }).catch(function (err) {
            showLoginStatus(err && err.message ? err.message : 'Usuário ou senha inválidos.', 'error');
        });
    }

    function handleGuestLogin() {
        var urlVal = $('input-server-url').value;
        api.updateServerUrl(urlVal);
        showLoginStatus('Conectando como Visitante em ' + api.serverUrl + '...', '');
        api.ping().then(function (res) {
            if (!res.online) {
                showLoginStatus('Falha ao conectar: ' + (res.error || 'Verifique o endereço do servidor'), 'error');
                return;
            }
            api.currentUsername = 'visitante';
            state.user = {
                username: 'visitante',
                role: 'visitante',
                isAdmin: false,
                colorIdx: 2
            };
            $('input-server-url').value = api.serverUrl;
            try { global.localStorage.setItem(STORAGE_SERVER, api.serverUrl); } catch (e) {}
            enterMainShell();
        });
    }

    function handleSwitchProfile() {
        stopAudioPlayback();
        closeVideoPlayer();
        state.user = null;
        state.detail = null;
        state.activeTab = 'home';
        api.currentUsername = '';
        if (state.profiles.length > 0) {
            openProfileScreen(false);
        } else {
            openLoginScreen();
        }
    }

    function handleLogout() {
        stopAudioPlayback();
        closeVideoPlayer();
        state.user = null;
        state.detail = null;
        state.activeTab = 'home';
        api.currentUsername = '';
        $('input-password').value = '';
        showLoginStatus('Adicione uma conta ou altere o servidor.', '');
        openLoginScreen();
    }

    /* ==================== SIDEBAR & NAVEGAÇÃO DE ABAS ==================== */

    function renderSidebar() {
        var nav = $('sidebar-nav');
        clearNode(nav);
        for (var i = 0; i < NAV_TABS.length; i++) {
            (function (tab) {
                var btn = makeFocusDiv('tv-nav-item' + (state.activeTab === tab.id ? ' active' : ''));
                btn.setAttribute('data-tab-id', tab.id);
                var ico = el('span', 'nav-ico');
                ico.innerHTML = NAV_ICONS[tab.id] || '';
                btn.appendChild(ico);
                btn.appendChild(el('span', 'nav-label', tab.label));
                btn.addEventListener('click', function () {
                    selectTab(tab.id);
                });
                nav.appendChild(btn);
            })(NAV_TABS[i]);
        }
    }

    function selectTab(tabId) {
        state.activeTab = tabId;
        state.detail = null;
        renderSidebar();
        renderCurrentView();
        var activeBtn = document.querySelector('.tv-nav-item[data-tab-id="' + tabId + '"]');
        if (activeBtn) {
            global.TvNav.setFocus(activeBtn, false);
        }
    }

    /* ==================== RENDERIZAÇÃO DAS TELAS ==================== */

    function renderCurrentView() {
        var container = $('tv-content');
        clearNode(container);
        container.scrollTop = 0;

        if (state.isLoadingLibrary) {
            var loading = el('div', 'empty-state');
            loading.appendChild(el('div', 'empty-state-title', 'Carregando biblioteca...'));
            loading.appendChild(el('div', 'empty-state-sub', 'Sincronizando artistas, álbuns, músicas, shows, clipes, rádios e podcasts.'));
            container.appendChild(loading);
            return;
        }

        if (state.detail) {
            renderDetailView(container);
            return;
        }

        switch (state.activeTab) {
            case 'home': renderHomeTab(container); break;
            case 'artists': renderArtistsTab(container); break;
            case 'albums': renderAlbumsTab(container); break;
            case 'songs': renderSongsTab(container); break;
            case 'favorites': renderFavoritesTab(container); break;
            case 'playlists': renderPlaylistsTab(container); break;
            case 'shows': renderVideosTab(container, 'shows', 'Shows'); break;
            case 'clips': renderVideosTab(container, 'clips', 'Clipes'); break;
            case 'radios': renderRadiosTab(container); break;
            case 'podcasts': renderPodcastsTab(container); break;
            case 'search': renderSearchTab(container); break;
            case 'settings': renderSettingsTab(container); break;
            default: renderHomeTab(container); break;
        }
    }

    function buildSectionHeader(title, metaText, rightActionBtn) {
        var hdr = el('div', 'section-header');
        var left = el('div');
        left.appendChild(el('span', 'section-title', title));
        if (metaText) {
            left.appendChild(el('span', 'section-meta', metaText));
        }
        hdr.appendChild(left);
        if (rightActionBtn) {
            hdr.appendChild(rightActionBtn);
        }
        return hdr;
    }

    function buildVideoCard(item, playlist, idx) {
        var watched = isVideoWatched(item);
        var btn = makeFocusDiv('tv-video-card' + (watched ? ' is-watched' : ''));

        var thumb = el('div', 'tv-video-thumb');
        thumb.appendChild(createArtImage(item.poster, item.artist || item.title, item.fallbackPoster));
        thumb.appendChild(el('div', 'tv-video-thumb-scrim'));

        // Selo verde ✓ VISTO no canto superior esquerdo (paridade Android TV)
        if (watched) {
            thumb.appendChild(el('div', 'tv-video-watched-badge', '✓ VISTO'));
        }

        // Selos superiores direitos: CC e Capítulos
        if (item.subtitle || (item.type === 'shows' && item.chaptersCount > 0)) {
            var rightBadges = el('div', 'tv-video-badges-right');
            if (item.subtitle) {
                rightBadges.appendChild(el('span', 'tv-video-badge badge-cc', 'CC'));
            }
            if (item.type === 'shows' && item.chaptersCount > 0) {
                rightBadges.appendChild(el('span', 'tv-video-badge badge-chapters', item.chaptersCount + ' cap.'));
            }
            thumb.appendChild(rightBadges);
        }

        // Selo inferior esquerdo: formato + tamanho
        var fmtParts = [];
        if (item.ext) fmtParts.push(item.ext.toUpperCase());
        var sz = formatBytes(item.size);
        if (sz) fmtParts.push(sz);
        if (fmtParts.length) {
            thumb.appendChild(el('div', 'tv-video-format-badge', fmtParts.join(' · ')));
        }

        btn.appendChild(thumb);

        var body = el('div', 'tv-video-body');
        var titleRow = el('div', 'tv-video-title-row');
        if (watched) {
            var chk = el('span', 'tv-video-title-check');
            chk.innerHTML = CHECK_CIRCLE_SVG;
            titleRow.appendChild(chk);
        }
        titleRow.appendChild(el('div', 'tv-video-title', item.title));
        body.appendChild(titleRow);

        var metaParts = [item.artist || 'Diversos'];
        if (item.type === 'shows' && item.chaptersCount > 0) {
            metaParts.push(item.chaptersCount + ' capítulos');
        }
        if (watched) {
            metaParts.push('Visto');
        }
        body.appendChild(el('div', 'tv-video-meta', metaParts.join(' · ')));
        btn.appendChild(body);

        btn.addEventListener('click', function () {
            openVideoPlaylist(playlist, idx);
        });
        return btn;
    }

    function buildAlbumCard(alb) {
        var btn = makeFocusDiv('tv-card');

        var art = el('div', 'tv-card-art');
        art.appendChild(createArtImage(alb.coverUrl, alb.name));
        btn.appendChild(art);

        btn.appendChild(el('div', 'tv-card-title', alb.name));
        var sub = alb.artist + (alb.year ? (' · ' + alb.year) : '');
        btn.appendChild(el('div', 'tv-card-sub', sub));

        btn.addEventListener('click', function () {
            state.detail = { type: 'album', key: alb.key };
            renderCurrentView();
            global.TvNav.focusFirst('#tv-content [data-focusable="true"]');
        });
        return btn;
    }

    function buildArtistCard(artist) {
        var btn = makeFocusDiv('tv-artist-card');

        var av = el('div', 'tv-artist-avatar');
        av.appendChild(createArtImage(artist.photo, artist.name));
        btn.appendChild(av);

        btn.appendChild(el('div', 'tv-artist-name', artist.name));
        btn.appendChild(el('div', 'tv-artist-meta', artist.albumCount + ' álbuns · ' + artist.tracks.length + ' faixas'));

        btn.addEventListener('click', function () {
            state.detail = { type: 'artist', key: artist.name.toLowerCase() };
            renderCurrentView();
            global.TvNav.focusFirst('#tv-content [data-focusable="true"]');
        });
        return btn;
    }

    function buildPodcastCard(pod) {
        var btn = makeFocusDiv('tv-card');

        var art = el('div', 'tv-card-art');
        art.appendChild(createArtImage(pod.coverUrl, pod.name));
        btn.appendChild(art);

        btn.appendChild(el('div', 'tv-card-title', pod.name));
        btn.appendChild(el('div', 'tv-card-sub', pod.episodes.length + ' episódios'));

        btn.addEventListener('click', function () {
            state.detail = { type: 'podcast', key: pod.name };
            renderCurrentView();
            global.TvNav.focusFirst('#tv-content [data-focusable="true"]');
        });
        return btn;
    }

    function buildTrackRow(track, idx, queue) {
        var cur = getCurrentTrack();
        var isPlayingThis = cur && cur.id === track.id && !state.audio.radio;
        var row = makeFocusDiv('tv-row' + (isPlayingThis ? ' playing' : ''));

        row.appendChild(el('div', 'row-num tabular', isPlayingThis ? '▶' : String(idx + 1)));

        var th = el('div', 'row-thumb');
        th.appendChild(createArtImage(track.coverUrl, track.title));
        row.appendChild(th);

        var main = el('div', 'row-main');
        main.appendChild(el('div', 'row-title', track.title));
        var subParts = [track.artist];
        if (track.album && track.album !== track.artist) subParts.push(track.album);
        if (state.favorites[track.id]) subParts.push('★ Favorita');
        main.appendChild(el('div', 'row-sub', subParts.join(' · ')));
        row.appendChild(main);

        if (track.duration > 0) {
            row.appendChild(el('div', 'row-dur tabular', formatTime(track.duration)));
        }

        row.addEventListener('click', function () {
            playTrackQueue(queue, idx);
        });
        return row;
    }

    function playRandomMusic() {
        if (!state.musicTracks.length) return;
        var shuffled = state.musicTracks.slice();
        for (var i = shuffled.length - 1; i > 0; i--) {
            var j = Math.floor(Math.random() * (i + 1));
            var tmp = shuffled[i];
            shuffled[i] = shuffled[j];
            shuffled[j] = tmp;
        }
        state.audio.shuffle = true;
        playTrackQueue(shuffled, 0);
    }

    function renderHomeTab(container) {
        // Banner Hero (paridade Android TV HomeTab)
        var hero = el('div', 'home-hero');
        var heroInfo = el('div', 'home-hero-info');
        heroInfo.appendChild(el('div', 'home-hero-kicker', 'PHPlayer Samsung Tizen TV'));
        heroInfo.appendChild(el('div', 'home-hero-title', 'Olá, ' + (state.user ? state.user.username : 'Bem-vindo')));
        heroInfo.appendChild(el(
            'div',
            'home-hero-sub',
            state.musicTracks.length + ' músicas · ' +
            state.artistsList.length + ' artistas · ' +
            state.albumsList.length + ' álbuns · ' +
            state.shows.length + ' shows · ' +
            state.clips.length + ' clipes'
        ));
        hero.appendChild(heroInfo);

        var heroActs = el('div', 'home-hero-actions');
        if (state.musicTracks.length > 0) {
            var btnShuffle = el('button', 'tv-btn tv-btn-primary', 'Tocar Aleatório');
            btnShuffle.type = 'button';
            btnShuffle.setAttribute('data-focusable', 'true');
            btnShuffle.addEventListener('click', playRandomMusic);
            heroActs.appendChild(btnShuffle);
        }
        if (state.shows.length > 0) {
            var btnShows = el('button', 'tv-btn tv-btn-accent', 'Assistir Shows');
            btnShows.type = 'button';
            btnShows.setAttribute('data-focusable', 'true');
            btnShows.addEventListener('click', function () { selectTab('shows'); });
            heroActs.appendChild(btnShows);
        } else if (state.clips.length > 0) {
            var btnClips = el('button', 'tv-btn tv-btn-accent', 'Assistir Clipes');
            btnClips.type = 'button';
            btnClips.setAttribute('data-focusable', 'true');
            btnClips.addEventListener('click', function () { selectTab('clips'); });
            heroActs.appendChild(btnClips);
        }
        var btnSync = el('button', 'tv-btn', 'Atualizar');
        btnSync.type = 'button';
        btnSync.setAttribute('data-focusable', 'true');
        btnSync.addEventListener('click', function () { loadAllLibraryData(); });
        heroActs.appendChild(btnSync);

        hero.appendChild(heroActs);
        container.appendChild(hero);

        var hasAny = false;

        if (state.shows.length > 0) {
            hasAny = true;
            container.appendChild(el('h3', 'subsection-title', 'Shows em Destaque'));
            var rowShows = el('div', 'h-row');
            var sLimit = Math.min(state.shows.length, 10);
            for (var s = 0; s < sLimit; s++) {
                rowShows.appendChild(buildVideoCard(state.shows[s], state.shows, s));
            }
            container.appendChild(rowShows);
        }

        if (state.clips.length > 0) {
            hasAny = true;
            container.appendChild(el('h3', 'subsection-title', 'Clipes Musicais'));
            var rowClips = el('div', 'h-row');
            var cLimit = Math.min(state.clips.length, 10);
            for (var c = 0; c < cLimit; c++) {
                rowClips.appendChild(buildVideoCard(state.clips[c], state.clips, c));
            }
            container.appendChild(rowClips);
        }

        if (state.artistsList.length > 0) {
            hasAny = true;
            container.appendChild(el('h3', 'subsection-title', 'Artistas'));
            var rowArtists = el('div', 'h-row');
            var aLimit = Math.min(state.artistsList.length, 12);
            for (var a = 0; a < aLimit; a++) {
                rowArtists.appendChild(buildArtistCard(state.artistsList[a]));
            }
            container.appendChild(rowArtists);
        }

        if (state.albumsList.length > 0) {
            hasAny = true;
            container.appendChild(el('h3', 'subsection-title', 'Álbuns'));
            var rowAlbums = el('div', 'h-row');
            var alLimit = Math.min(state.albumsList.length, 12);
            for (var al = 0; al < alLimit; al++) {
                rowAlbums.appendChild(buildAlbumCard(state.albumsList[al]));
            }
            container.appendChild(rowAlbums);
        }

        if (state.podcasts.length > 0) {
            hasAny = true;
            container.appendChild(el('h3', 'subsection-title', 'Podcasts'));
            var rowPods = el('div', 'h-row');
            var pLimit = Math.min(state.podcasts.length, 10);
            for (var p = 0; p < pLimit; p++) {
                rowPods.appendChild(buildPodcastCard(state.podcasts[p]));
            }
            container.appendChild(rowPods);
        }

        if (!hasAny) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('div', 'empty-state-title', 'Nenhum conteúdo encontrado'));
            empty.appendChild(el('div', 'empty-state-sub', 'Adicione músicas, shows, clipes ou podcasts no seu servidor PHPlayer.'));
            container.appendChild(empty);
        }
    }

    function renderArtistsTab(container) {
        container.appendChild(buildSectionHeader('Artistas', state.artistsList.length + ' artistas'));

        var letters = ['TODOS', '#', 'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
        var azBar = el('div', 'az-bar');
        for (var i = 0; i < letters.length; i++) {
            (function (ltr) {
                var b = el('button', 'tv-az-btn' + (state.artistLetter === ltr ? ' active' : ''), ltr);
                b.type = 'button';
                b.setAttribute('data-focusable', 'true');
                b.addEventListener('click', function () {
                    state.artistLetter = ltr;
                    renderCurrentView();
                    global.TvNav.focusFirst('.tv-az-btn.active');
                });
                azBar.appendChild(b);
            })(letters[i]);
        }
        container.appendChild(azBar);

        var filtered = state.artistsList.filter(function (art) {
            if (state.artistLetter === 'TODOS') return true;
            return getInitialLetter(art.name) === state.artistLetter;
        });

        if (!filtered.length) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('div', 'empty-state-title', 'Nenhum artista com a letra "' + state.artistLetter + '"'));
            container.appendChild(empty);
            return;
        }

        var grid = el('div', 'card-grid');
        for (var j = 0; j < filtered.length; j++) {
            grid.appendChild(buildArtistCard(filtered[j]));
        }
        container.appendChild(grid);
    }

    function renderAlbumsTab(container) {
        container.appendChild(buildSectionHeader('Álbuns', state.albumsList.length + ' álbuns'));
        if (!state.albumsList.length) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('div', 'empty-state-title', 'Nenhum álbum encontrado'));
            container.appendChild(empty);
            return;
        }
        var grid = el('div', 'card-grid');
        for (var i = 0; i < state.albumsList.length; i++) {
            grid.appendChild(buildAlbumCard(state.albumsList[i]));
        }
        container.appendChild(grid);
    }

    function renderSongsTab(container) {
        var shuffleBtn = null;
        if (state.musicTracks.length > 0) {
            shuffleBtn = el('button', 'tv-btn tv-btn-sm tv-btn-primary', 'Tocar Aleatório');
            shuffleBtn.type = 'button';
            shuffleBtn.setAttribute('data-focusable', 'true');
            shuffleBtn.addEventListener('click', playRandomMusic);
        }
        container.appendChild(buildSectionHeader('Músicas', state.musicTracks.length + ' faixas', shuffleBtn));

        if (!state.musicTracks.length) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('div', 'empty-state-title', 'Nenhuma música encontrada'));
            container.appendChild(empty);
            return;
        }

        var limit = Math.min(state.musicTracks.length, state.songsDisplayLimit);
        var list = el('div', 'track-list');
        for (var i = 0; i < limit; i++) {
            list.appendChild(buildTrackRow(state.musicTracks[i], i, state.musicTracks));
        }
        container.appendChild(list);

        if (limit < state.musicTracks.length) {
            var moreWrap = el('div', 'detail-actions');
            var btnMore = el('button', 'tv-btn', 'Mostrar mais faixas (' + limit + ' de ' + state.musicTracks.length + ')');
            btnMore.type = 'button';
            btnMore.setAttribute('data-focusable', 'true');
            btnMore.addEventListener('click', function () {
                state.songsDisplayLimit += 120;
                renderCurrentView();
            });
            moreWrap.appendChild(btnMore);
            container.appendChild(moreWrap);
        }
    }

    function renderFavoritesTab(container) {
        var favTracks = state.tracks.filter(function (t) { return !!state.favorites[t.id]; });
        container.appendChild(buildSectionHeader('Favoritas', favTracks.length + ' faixas'));

        if (!favTracks.length) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('div', 'empty-state-title', 'Nenhuma música favorita'));
            empty.appendChild(el('div', 'empty-state-sub', 'Use o botão Favoritar no player para salvar suas faixas preferidas.'));
            container.appendChild(empty);
            return;
        }

        var list = el('div', 'track-list');
        for (var i = 0; i < favTracks.length; i++) {
            list.appendChild(buildTrackRow(favTracks[i], i, favTracks));
        }
        container.appendChild(list);
    }

    function renderPlaylistsTab(container) {
        container.appendChild(buildSectionHeader('Playlists', state.playlists.length + ' playlists'));
        if (!state.playlists.length) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('div', 'empty-state-title', 'Nenhuma playlist encontrada'));
            container.appendChild(empty);
            return;
        }
        var grid = el('div', 'card-grid');
        for (var i = 0; i < state.playlists.length; i++) {
            (function (pl) {
                var btn = makeFocusDiv('tv-card');

                var firstCover = '';
                for (var t = 0; t < state.tracks.length; t++) {
                    if (pl.trackIds.indexOf(state.tracks[t].id) !== -1 && state.tracks[t].coverUrl) {
                        firstCover = state.tracks[t].coverUrl;
                        break;
                    }
                }
                var art = el('div', 'tv-card-art');
                art.appendChild(createArtImage(firstCover, pl.name));
                btn.appendChild(art);

                btn.appendChild(el('div', 'tv-card-title', pl.name));
                btn.appendChild(el('div', 'tv-card-sub', pl.trackIds.length + ' faixas'));
                btn.addEventListener('click', function () {
                    state.detail = { type: 'playlist', key: pl.id };
                    renderCurrentView();
                    global.TvNav.focusFirst('#tv-content [data-focusable="true"]');
                });
                grid.appendChild(btn);
            })(state.playlists[i]);
        }
        container.appendChild(grid);
    }

    function renderVideosTab(container, type, label) {
        var allList = type === 'shows' ? state.shows : state.clips;
        var watchedTotal = 0;
        var artistCounts = {};
        for (var w = 0; w < allList.length; w++) {
            if (isVideoWatched(allList[w])) watchedTotal++;
            var an = allList[w].artist || 'Diversos';
            artistCounts[an] = (artistCounts[an] || 0) + 1;
        }

        var metaStr = allList.length + ' vídeos' + (watchedTotal > 0 ? (' · ' + watchedTotal + ' vistos ✓') : '');
        container.appendChild(buildSectionHeader(label, metaStr));

        if (!allList.length) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('div', 'empty-state-title', 'Nenhum vídeo em ' + label));
            empty.appendChild(el('div', 'empty-state-sub', 'Configure o diretório de ' + label + ' no painel do PHPlayer no navegador.'));
            container.appendChild(empty);
            return;
        }

        // Filtro por Artista (paridade Android TV Shows/Clips)
        var artistNames = Object.keys(artistCounts).sort(function (a, b) {
            return normalizeKey(a).localeCompare(normalizeKey(b));
        });
        var selectedArtist = state.videoArtistFilter[type] || '';
        if (selectedArtist && !artistCounts[selectedArtist]) {
            selectedArtist = '';
            state.videoArtistFilter[type] = '';
        }

        if (artistNames.length > 1) {
            var filterBar = el('div', 'filter-bar');
            var allBtn = el('button', 'tv-filter-btn' + (selectedArtist === '' ? ' active' : ''), 'Todos (' + allList.length + ')');
            allBtn.type = 'button';
            allBtn.setAttribute('data-focusable', 'true');
            allBtn.addEventListener('click', function () {
                state.videoArtistFilter[type] = '';
                renderCurrentView();
                global.TvNav.focusFirst('.tv-filter-btn.active');
            });
            filterBar.appendChild(allBtn);

            for (var a = 0; a < artistNames.length; a++) {
                (function (aName) {
                    var ab = el(
                        'button',
                        'tv-filter-btn' + (selectedArtist === aName ? ' active' : ''),
                        aName + ' (' + artistCounts[aName] + ')'
                    );
                    ab.type = 'button';
                    ab.setAttribute('data-focusable', 'true');
                    ab.addEventListener('click', function () {
                        state.videoArtistFilter[type] = aName;
                        renderCurrentView();
                        global.TvNav.focusFirst('.tv-filter-btn.active');
                    });
                    filterBar.appendChild(ab);
                })(artistNames[a]);
            }
            container.appendChild(filterBar);
        }

        var filteredList = selectedArtist
            ? allList.filter(function (v) { return (v.artist || 'Diversos') === selectedArtist; })
            : allList;

        var grid = el('div', 'card-grid');
        for (var i = 0; i < filteredList.length; i++) {
            grid.appendChild(buildVideoCard(filteredList[i], filteredList, i));
        }
        container.appendChild(grid);
    }

    function renderRadiosTab(container) {
        container.appendChild(buildSectionHeader('Rádios Online', state.radios.length + ' estações'));
        if (!state.radios.length) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('div', 'empty-state-title', 'Nenhuma rádio cadastrada'));
            container.appendChild(empty);
            return;
        }
        var list = el('div', 'track-list');
        for (var i = 0; i < state.radios.length; i++) {
            (function (st, idx) {
                var isCur = state.audio.radio && state.audio.radio.id === st.id;
                var row = makeFocusDiv('tv-row' + (isCur ? ' playing' : ''));
                row.appendChild(el('div', 'row-num tabular', isCur ? '▶' : String(idx + 1)));
                var main = el('div', 'row-main');
                main.appendChild(el('div', 'row-title', st.name));
                main.appendChild(el('div', 'row-sub', 'Transmissão ao vivo'));
                row.appendChild(main);
                row.addEventListener('click', function () {
                    playRadioStation(st);
                });
                list.appendChild(row);
            })(state.radios[i], i);
        }
        container.appendChild(list);
    }

    function renderPodcastsTab(container) {
        container.appendChild(buildSectionHeader('Podcasts', state.podcasts.length + ' programas'));
        if (!state.podcasts.length) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('div', 'empty-state-title', 'Nenhum podcast encontrado'));
            container.appendChild(empty);
            return;
        }
        var grid = el('div', 'card-grid');
        for (var i = 0; i < state.podcasts.length; i++) {
            grid.appendChild(buildPodcastCard(state.podcasts[i]));
        }
        container.appendChild(grid);
    }

    function renderSearchTab(container) {
        container.appendChild(buildSectionHeader('Buscar', 'Artistas, Álbuns, Músicas, Shows, Clipes e Podcasts'));

        var bar = el('div', 'search-bar-wrap');
        var input = el('input', 'tv-input');
        input.type = 'text';
        input.value = state.searchQuery;
        input.placeholder = 'Digite para pesquisar...';
        input.setAttribute('data-focusable', 'true');
        input.addEventListener('input', function () {
            state.searchQuery = input.value;
            renderSearchResults(resultsWrap);
        });
        bar.appendChild(input);

        var clearBtn = el('button', 'tv-btn', 'Limpar');
        clearBtn.type = 'button';
        clearBtn.setAttribute('data-focusable', 'true');
        clearBtn.addEventListener('click', function () {
            state.searchQuery = '';
            input.value = '';
            renderSearchResults(resultsWrap);
        });
        bar.appendChild(clearBtn);
        container.appendChild(bar);

        var resultsWrap = el('div');
        container.appendChild(resultsWrap);
        renderSearchResults(resultsWrap);
    }

    function renderSearchResults(wrap) {
        clearNode(wrap);
        var q = normalizeKey(state.searchQuery);
        if (!q || q.length < 2) {
            var hint = el('div', 'empty-state');
            hint.appendChild(el('div', 'empty-state-title', 'Pesquise sua biblioteca'));
            hint.appendChild(el('div', 'empty-state-sub', 'Digite pelo menos 2 caracteres para buscar músicas, artistas, shows ou clipes.'));
            wrap.appendChild(hint);
            return;
        }

        var matchedShows = state.shows.filter(function (v) {
            return normalizeKey(v.title + ' ' + v.artist).indexOf(q) !== -1;
        }).slice(0, 8);
        var matchedClips = state.clips.filter(function (v) {
            return normalizeKey(v.title + ' ' + v.artist).indexOf(q) !== -1;
        }).slice(0, 8);
        var matchedArtists = state.artistsList.filter(function (a) {
            return normalizeKey(a.name).indexOf(q) !== -1;
        }).slice(0, 8);
        var matchedAlbums = state.albumsList.filter(function (a) {
            return normalizeKey(a.name + ' ' + a.artist).indexOf(q) !== -1;
        }).slice(0, 8);
        var matchedTracks = state.musicTracks.filter(function (t) {
            return normalizeKey(t.title + ' ' + t.artist + ' ' + t.album).indexOf(q) !== -1;
        }).slice(0, 20);

        if (!matchedShows.length && !matchedClips.length && !matchedArtists.length && !matchedAlbums.length && !matchedTracks.length) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('div', 'empty-state-title', 'Nenhum resultado para "' + state.searchQuery + '"'));
            wrap.appendChild(empty);
            return;
        }

        if (matchedShows.length) {
            wrap.appendChild(el('h3', 'subsection-title', 'Shows'));
            var gs = el('div', 'card-grid');
            for (var s = 0; s < matchedShows.length; s++) gs.appendChild(buildVideoCard(matchedShows[s], matchedShows, s));
            wrap.appendChild(gs);
        }
        if (matchedClips.length) {
            wrap.appendChild(el('h3', 'subsection-title', 'Clipes'));
            var gc = el('div', 'card-grid');
            for (var c = 0; c < matchedClips.length; c++) gc.appendChild(buildVideoCard(matchedClips[c], matchedClips, c));
            wrap.appendChild(gc);
        }
        if (matchedArtists.length) {
            wrap.appendChild(el('h3', 'subsection-title', 'Artistas'));
            var ga = el('div', 'card-grid');
            for (var a = 0; a < matchedArtists.length; a++) ga.appendChild(buildArtistCard(matchedArtists[a]));
            wrap.appendChild(ga);
        }
        if (matchedAlbums.length) {
            wrap.appendChild(el('h3', 'subsection-title', 'Álbuns'));
            var gal = el('div', 'card-grid');
            for (var al = 0; al < matchedAlbums.length; al++) gal.appendChild(buildAlbumCard(matchedAlbums[al]));
            wrap.appendChild(gal);
        }
        if (matchedTracks.length) {
            wrap.appendChild(el('h3', 'subsection-title', 'Músicas'));
            var tl = el('div', 'track-list');
            for (var t = 0; t < matchedTracks.length; t++) tl.appendChild(buildTrackRow(matchedTracks[t], t, matchedTracks));
            wrap.appendChild(tl);
        }
    }

    function renderSettingsTab(container) {
        container.appendChild(buildSectionHeader('Configurações', 'PHPlayer TV para Samsung Tizen · v' + cfg.APP_VERSION));

        var watchedCount = Object.keys(state.watchedVideos).filter(function (k) { return !!state.watchedVideos[k]; }).length;
        var grid = el('div', 'settings-grid');

        var leftCard = el('div', 'settings-card');
        leftCard.appendChild(el('h3', 'subsection-title', 'Conexão e Conta'));

        var rows = [
            ['Servidor PHP', api.serverUrl],
            ['Usuário conectado', state.user ? (state.user.username + ' (' + state.user.role + ')') : '-'],
            ['Biblioteca sincronizada', state.musicTracks.length + ' faixas · ' + state.shows.length + ' shows · ' + state.clips.length + ' clipes'],
            ['Vídeos marcados como vistos', watchedCount + ' vídeos (por perfil)'],
            ['Versão do App Samsung', 'v' + cfg.APP_VERSION + ' (' + (cfg.APP_ID || 'PHPlYrTzn1.PHPlayerTV') + ')']
        ];
        for (var i = 0; i < rows.length; i++) {
            var r = el('div', 'settings-row');
            r.appendChild(el('span', 'settings-key', rows[i][0]));
            r.appendChild(el('span', 'settings-val', rows[i][1]));
            leftCard.appendChild(r);
        }

        var actions = el('div', 'detail-actions');
        var btnSync = el('button', 'tv-btn tv-btn-primary', 'Atualizar Biblioteca');
        btnSync.type = 'button';
        btnSync.setAttribute('data-focusable', 'true');
        btnSync.addEventListener('click', function () {
            loadAllLibraryData();
        });
        actions.appendChild(btnSync);

        var btnSwitch = el('button', 'tv-btn tv-btn-accent', 'Trocar Perfil');
        btnSwitch.type = 'button';
        btnSwitch.setAttribute('data-focusable', 'true');
        btnSwitch.addEventListener('click', handleSwitchProfile);
        actions.appendChild(btnSwitch);

        var btnLogout = el('button', 'tv-btn tv-btn-danger', 'Adicionar Conta / Servidor');
        btnLogout.type = 'button';
        btnLogout.setAttribute('data-focusable', 'true');
        btnLogout.addEventListener('click', handleLogout);
        actions.appendChild(btnLogout);
        leftCard.appendChild(actions);

        var rightCard = el('div', 'settings-card');
        rightCard.appendChild(el('h3', 'subsection-title', 'Atalhos do Controle Remoto Samsung'));
        var shortcuts = [
            ['Setas / Enter (OK)', 'Navegar e abrir itens'],
            ['Return / Exit', 'Voltar ou fechar aplicativo'],
            ['Play/Pause · RW · FF', 'Controlar áudio e vídeo (±15s)'],
            ['CH+ / CH- · Track', 'Próximo / anterior capítulo ou faixa'],
            ['Botão Vermelho / CC', 'Ativar / desativar Legendas (CC)'],
            ['Botão Verde', 'Abrir gaveta de Capítulos'],
            ['Botão Amarelo', 'Alternar proporção da tela'],
            ['Botão Azul', 'Trocar áudio / FFmpeg AC-3→AAC']
        ];
        var keyList = el('div', 'remote-key-list');
        for (var k = 0; k < shortcuts.length; k++) {
            var item = el('div', 'remote-key-item');
            item.appendChild(el('span', 'remote-key-name', shortcuts[k][0]));
            item.appendChild(el('span', 'settings-val', shortcuts[k][1]));
            keyList.appendChild(item);
        }
        rightCard.appendChild(keyList);

        grid.appendChild(leftCard);
        grid.appendChild(rightCard);
        container.appendChild(grid);

        // Card de Atualização via GitHub (phplayertizen.wgt)
        var upd = state.update;
        var updInfo = upd.info;
        var updCard = el('div', 'settings-update-card' + (updInfo && updInfo.hasUpdate ? ' has-update' : ''));
        updCard.appendChild(el('h3', 'subsection-title', 'Atualização do Aplicativo (GitHub)'));

        var updRows = [
            ['Versão instalada na TV', 'v' + cfg.APP_VERSION],
            ['Última versão no GitHub', updInfo ? ('v' + updInfo.latestVersion + (updInfo.hasUpdate ? ' (Nova versão disponível!)' : ' (Atualizado)')) : (upd.checking ? 'Verificando...' : 'Ainda não verificada')],
            ['Pacote oficial', 'https://github.com/leirson/phplayer/phplayertizen.wgt']
        ];
        if (updInfo && updInfo.changelog) {
            updRows.push(['Novidades', updInfo.changelog]);
        }
        for (var u = 0; u < updRows.length; u++) {
            var ur = el('div', 'settings-row');
            ur.appendChild(el('span', 'settings-key', updRows[u][0]));
            ur.appendChild(el('span', 'settings-val', updRows[u][1]));
            updCard.appendChild(ur);
        }

        if (upd.statusText) {
            updCard.appendChild(el('div', 'settings-update-status' + (upd.statusError ? ' error' : ''), upd.statusText));
        }

        var updActions = el('div', 'detail-actions');
        var btnCheckUpd = el('button', 'tv-btn tv-btn-primary', upd.checking ? 'Verificando...' : 'Verificar Atualização');
        btnCheckUpd.type = 'button';
        btnCheckUpd.setAttribute('data-focusable', 'true');
        btnCheckUpd.addEventListener('click', function () {
            checkForTizenAppUpdate(true);
        });
        updActions.appendChild(btnCheckUpd);

        var btnInstallUpd = el(
            'button',
            'tv-btn tv-btn-accent',
            updInfo && updInfo.hasUpdate ? ('Atualizar para v' + updInfo.latestVersion) : 'Atualizar / Baixar phplayertizen.wgt'
        );
        btnInstallUpd.type = 'button';
        btnInstallUpd.setAttribute('data-focusable', 'true');
        btnInstallUpd.addEventListener('click', function () {
            openUpdateModal();
        });
        updActions.appendChild(btnInstallUpd);

        updCard.appendChild(updActions);
        container.appendChild(updCard);
    }

    function renderDetailView(container) {
        var d = state.detail;
        var backBtn = el('button', 'tv-btn tv-btn-sm', '← Voltar');
        backBtn.type = 'button';
        backBtn.setAttribute('data-focusable', 'true');
        backBtn.style.marginBottom = '1.35rem';
        backBtn.addEventListener('click', function () {
            state.detail = null;
            renderCurrentView();
            global.TvNav.focusFirst('#tv-content [data-focusable="true"]');
        });
        container.appendChild(backBtn);

        if (d.type === 'artist') {
            var artist = null;
            for (var i = 0; i < state.artistsList.length; i++) {
                if (state.artistsList[i].name.toLowerCase() === d.key) {
                    artist = state.artistsList[i];
                    break;
                }
            }
            if (!artist) return;

            var hero = el('div', 'detail-hero');
            var cov = el('div', 'detail-cover round');
            cov.appendChild(createArtImage(artist.photo, artist.name));
            hero.appendChild(cov);

            var info = el('div', 'detail-info');
            info.appendChild(el('div', 'detail-kicker', 'Artista'));
            info.appendChild(el('div', 'detail-title', artist.name));
            info.appendChild(el('div', 'detail-sub', artist.albumCount + ' álbuns · ' + artist.tracks.length + ' músicas'));
            var acts = el('div', 'detail-actions');
            var btnPlayAll = el('button', 'tv-btn tv-btn-primary', 'Tocar Todas');
            btnPlayAll.type = 'button';
            btnPlayAll.setAttribute('data-focusable', 'true');
            btnPlayAll.addEventListener('click', function () {
                playTrackQueue(artist.tracks, 0);
            });
            acts.appendChild(btnPlayAll);
            info.appendChild(acts);
            hero.appendChild(info);
            container.appendChild(hero);

            var artAlbums = state.albumsList.filter(function (al) {
                return al.artist.toLowerCase() === d.key;
            });
            if (artAlbums.length) {
                container.appendChild(el('h3', 'subsection-title', 'Álbuns'));
                var g = el('div', 'card-grid');
                for (var a = 0; a < artAlbums.length; a++) g.appendChild(buildAlbumCard(artAlbums[a]));
                container.appendChild(g);
            }

            var topTracks = artist.tracks.slice().sort(function (x, y) { return y.playCount - x.playCount; }).slice(0, 10);
            container.appendChild(el('h3', 'subsection-title', 'Top 10 Mais Tocadas'));
            var tl = el('div', 'track-list');
            for (var t = 0; t < topTracks.length; t++) tl.appendChild(buildTrackRow(topTracks[t], t, topTracks));
            container.appendChild(tl);
            return;
        }

        if (d.type === 'album') {
            var alb = null;
            for (var j = 0; j < state.albumsList.length; j++) {
                if (state.albumsList[j].key === d.key) {
                    alb = state.albumsList[j];
                    break;
                }
            }
            if (!alb) return;

            var aHero = el('div', 'detail-hero');
            var aCov = el('div', 'detail-cover');
            aCov.appendChild(createArtImage(alb.coverUrl, alb.name));
            aHero.appendChild(aCov);

            var aInfo = el('div', 'detail-info');
            aInfo.appendChild(el('div', 'detail-kicker', 'Álbum'));
            aInfo.appendChild(el('div', 'detail-title', alb.name));
            aInfo.appendChild(el('div', 'detail-sub', alb.artist + (alb.year ? (' · ' + alb.year) : '') + ' · ' + alb.tracks.length + ' faixas'));
            var aActs = el('div', 'detail-actions');
            var btnAlbPlay = el('button', 'tv-btn tv-btn-primary', 'Reproduzir Álbum');
            btnAlbPlay.type = 'button';
            btnAlbPlay.setAttribute('data-focusable', 'true');
            btnAlbPlay.addEventListener('click', function () {
                playTrackQueue(alb.tracks, 0);
            });
            aActs.appendChild(btnAlbPlay);
            aInfo.appendChild(aActs);
            aHero.appendChild(aInfo);
            container.appendChild(aHero);

            var list = el('div', 'track-list');
            for (var k = 0; k < alb.tracks.length; k++) list.appendChild(buildTrackRow(alb.tracks[k], k, alb.tracks));
            container.appendChild(list);
            return;
        }

        if (d.type === 'playlist') {
            var pl = null;
            for (var p = 0; p < state.playlists.length; p++) {
                if (state.playlists[p].id === d.key) { pl = state.playlists[p]; break; }
            }
            if (!pl) return;
            var trackById = {};
            for (var m = 0; m < state.tracks.length; m++) trackById[state.tracks[m].id] = state.tracks[m];
            var plTracks = [];
            for (var r = 0; r < pl.trackIds.length; r++) {
                if (trackById[pl.trackIds[r]]) plTracks.push(trackById[pl.trackIds[r]]);
            }

            var pHero = el('div', 'detail-hero');
            var pInfo = el('div', 'detail-info');
            pInfo.appendChild(el('div', 'detail-kicker', 'Playlist'));
            pInfo.appendChild(el('div', 'detail-title', pl.name));
            pInfo.appendChild(el('div', 'detail-sub', plTracks.length + ' faixas'));
            if (plTracks.length) {
                var pActs = el('div', 'detail-actions');
                var btnPlPlay = el('button', 'tv-btn tv-btn-primary', 'Tocar Playlist');
                btnPlPlay.type = 'button';
                btnPlPlay.setAttribute('data-focusable', 'true');
                btnPlPlay.addEventListener('click', function () { playTrackQueue(plTracks, 0); });
                pActs.appendChild(btnPlPlay);
                pInfo.appendChild(pActs);
            }
            pHero.appendChild(pInfo);
            container.appendChild(pHero);

            var plList = el('div', 'track-list');
            for (var q = 0; q < plTracks.length; q++) plList.appendChild(buildTrackRow(plTracks[q], q, plTracks));
            container.appendChild(plList);
            return;
        }

        if (d.type === 'podcast') {
            var pod = null;
            for (var x = 0; x < state.podcasts.length; x++) {
                if (state.podcasts[x].name === d.key) { pod = state.podcasts[x]; break; }
            }
            if (!pod) return;

            var podHero = el('div', 'detail-hero');
            var podCov = el('div', 'detail-cover');
            podCov.appendChild(createArtImage(pod.coverUrl, pod.name));
            podHero.appendChild(podCov);

            var podInfo = el('div', 'detail-info');
            podInfo.appendChild(el('div', 'detail-kicker', 'Podcast'));
            podInfo.appendChild(el('div', 'detail-title', pod.name));
            podInfo.appendChild(el('div', 'detail-sub', pod.artist + ' · ' + pod.episodes.length + ' episódios'));
            podHero.appendChild(podInfo);
            container.appendChild(podHero);

            var epList = el('div', 'track-list');
            for (var e = 0; e < pod.episodes.length; e++) {
                epList.appendChild(buildTrackRow(pod.episodes[e], e, pod.episodes));
            }
            container.appendChild(epList);
        }
    }

    /* ==================== PLAYER DE ÁUDIO / RÁDIOS / PODCASTS ==================== */

    function getAudioEl() {
        return $('tv-audio-el');
    }

    function getCurrentTrack() {
        if (state.audio.index >= 0 && state.audio.index < state.audio.queue.length) {
            return state.audio.queue[state.audio.index];
        }
        return null;
    }

    function playTrackQueue(tracks, startIndex) {
        if (!tracks || !tracks.length) return;
        closeVideoPlayer();
        var idx = Math.max(0, Math.min(startIndex || 0, tracks.length - 1));
        var track = tracks[idx];

        var streamUrl = api.buildTrackStreamUrl(track.id);
        var directRemote = track.remoteUrl || (/^https?:\/\//i.test(track.fileName) ? track.fileName : '');
        var staticUrl = (track.fileName && !/^https?:\/\//i.test(track.fileName)) ? api.buildMediaUrl(track.fileName) : '';

        var candidates = [];
        function addUnique(u) {
            if (u && candidates.indexOf(u) === -1) candidates.push(u);
        }
        addUnique(streamUrl);
        if (directRemote) addUnique(directRemote);
        if (staticUrl) addUnique(staticUrl);
        if (directRemote) addUnique(api.buildProxyAudioUrl(directRemote, track.title));

        state.audio.queue = tracks.slice();
        state.audio.index = idx;
        state.audio.radio = null;
        state.audio.fallbacks = candidates.slice(1);
        state.audio.fallbackIdx = 0;
        state.audio.radioProxyTried = false;
        state.audio.error = '';

        var aud = getAudioEl();
        aud.src = candidates[0] || streamUrl;
        aud.load();
        var p = aud.play();
        if (p && typeof p.catch === 'function') {
            p.catch(function () {});
        }
        if (state.user) {
            api.logPlay(state.user.username, track.id);
        }
        updateAudioUi();
        if (state.audioSideTab === 'lyrics') loadLyricsForCurrent();
    }

    function playRadioStation(station) {
        closeVideoPlayer();
        state.audio.radio = station;
        state.audio.queue = [];
        state.audio.index = -1;
        state.audio.fallbacks = [];
        state.audio.fallbackIdx = 0;
        state.audio.radioProxyTried = false;
        state.audio.error = '';

        var aud = getAudioEl();
        aud.src = api.buildRadioStreamUrl(station, false);
        aud.load();
        var p = aud.play();
        if (p && typeof p.catch === 'function') p.catch(function () {});
        updateAudioUi();
    }

    function stopAudioPlayback() {
        var aud = getAudioEl();
        if (aud) {
            aud.pause();
            aud.removeAttribute('src');
            aud.load();
        }
        state.audio.queue = [];
        state.audio.index = -1;
        state.audio.radio = null;
        state.audio.isPlaying = false;
        state.audio.error = '';
        updateAudioUi();
        refreshScreenSaverState();
    }

    function toggleAudioPlayPause() {
        var aud = getAudioEl();
        if (!aud || (!getCurrentTrack() && !state.audio.radio)) return;
        if (aud.paused) {
            var p = aud.play();
            if (p && typeof p.catch === 'function') p.catch(function () {});
        } else {
            aud.pause();
        }
    }

    function seekAudioBy(deltaSec) {
        var aud = getAudioEl();
        if (!aud || state.audio.radio || !isFinite(aud.duration) || aud.duration <= 0) return;
        aud.currentTime = Math.max(0, Math.min(aud.duration, (aud.currentTime || 0) + deltaSec));
    }

    function nextAudioTrack() {
        if (!state.audio.queue.length || state.audio.radio) return;
        var nextIdx = -1;
        if (state.audio.shuffle && state.audio.queue.length > 1) {
            nextIdx = state.audio.index;
            while (nextIdx === state.audio.index) {
                nextIdx = Math.floor(Math.random() * state.audio.queue.length);
            }
        } else if (state.audio.index + 1 < state.audio.queue.length) {
            nextIdx = state.audio.index + 1;
        } else if (state.audio.repeat === 'all') {
            nextIdx = 0;
        }
        if (nextIdx >= 0) {
            playTrackQueue(state.audio.queue, nextIdx);
        }
    }

    function prevAudioTrack() {
        var aud = getAudioEl();
        if (!state.audio.queue.length || state.audio.radio) return;
        if (aud && aud.currentTime > 4) {
            aud.currentTime = 0;
            return;
        }
        var prevIdx = state.audio.index > 0 ? (state.audio.index - 1) : (state.audio.queue.length - 1);
        playTrackQueue(state.audio.queue, prevIdx);
    }

    function handleToggleFavoriteCurrent() {
        var track = getCurrentTrack();
        if (!track || !state.user || state.audio.radio || state.user.username === 'visitante') return;
        api.toggleFavorite(state.user.username, track.id).then(function (favArr) {
            var map = {};
            for (var i = 0; i < favArr.length; i++) map[favArr[i]] = true;
            state.favorites = map;
            updateAudioUi();
        }).catch(function () {});
    }

    function loadLyricsForCurrent() {
        var track = getCurrentTrack();
        if (!track || state.audio.radio) {
            state.lyricsText = 'Letras indisponíveis para transmissões ao vivo.';
            renderAudioSideBody();
            return;
        }
        var key = track.artist + '::' + track.title;
        if (state.lyricsKey === key && state.lyricsText) {
            renderAudioSideBody();
            return;
        }
        state.lyricsKey = key;
        state.lyricsText = 'Buscando letra...';
        renderAudioSideBody();
        api.getLyrics(track.artist, track.title).then(function (text) {
            if (state.lyricsKey === key) {
                state.lyricsText = text;
                renderAudioSideBody();
            }
        });
    }

    function openAudioOverlay() {
        if (!getCurrentTrack() && !state.audio.radio) return;
        state.audioOverlayOpen = true;
        $('audio-overlay').classList.remove('hidden');
        updateAudioUi();
        renderAudioSideBody();
        global.TvNav.setScope('#audio-overlay', '#btn-audio-play');
    }

    function closeAudioOverlay() {
        state.audioOverlayOpen = false;
        $('audio-overlay').classList.add('hidden');
        if (!state.video.isOpen && state.user) {
            global.TvNav.setScope('#main-shell', '.tv-nav-item.active');
        }
    }

    function renderAudioSideBody() {
        var body = $('audio-side-body');
        if (!body) return;
        clearNode(body);

        $('btn-audio-tab-queue').className = 'tv-btn tv-btn-sm' + (state.audioSideTab === 'queue' ? ' tv-btn-primary' : '');
        $('btn-audio-tab-lyrics').className = 'tv-btn tv-btn-sm' + (state.audioSideTab === 'lyrics' ? ' tv-btn-primary' : '');

        if (state.audioSideTab === 'lyrics') {
            body.appendChild(el('div', 'lyrics-text', state.lyricsText || 'Sem letra carregada.'));
            return;
        }

        if (state.audio.radio) {
            body.appendChild(el('div', 'lyrics-text', 'Rádio ao vivo: ' + state.audio.radio.name));
            return;
        }

        var list = el('div', 'track-list');
        for (var i = 0; i < state.audio.queue.length; i++) {
            list.appendChild(buildTrackRow(state.audio.queue[i], i, state.audio.queue));
        }
        body.appendChild(list);
    }

    function updateAudioUi() {
        var track = getCurrentTrack();
        var radio = state.audio.radio;
        var hasMedia = !!(track || radio);
        var mini = $('mini-player');
        var ws = $('tv-workspace');

        if (!hasMedia) {
            mini.classList.add('hidden');
            if (ws) ws.classList.remove('has-mini-player');
            return;
        }
        mini.classList.remove('hidden');
        if (ws) ws.classList.add('has-mini-player');

        var title = radio ? radio.name : track.title;
        var sub = state.audio.error
            ? state.audio.error
            : (radio ? 'Rádio Online · Ao Vivo' : (track.artist + (track.album ? (' · ' + track.album) : '')));
        var coverUrl = radio ? '' : track.coverUrl;

        $('mini-title').textContent = title;
        var miniSub = $('mini-sub');
        miniSub.textContent = sub;
        miniSub.className = 'mini-sub' + (state.audio.error ? ' mini-error' : '');
        clearNode($('mini-cover'));
        $('mini-cover').appendChild(createArtImage(coverUrl, title));
        $('btn-mini-play').textContent = state.audio.isPlaying ? 'Pausar' : 'Tocar';

        $('audio-top-context').textContent = radio ? 'Rádio Online' : (track.isPodcast ? 'Podcast' : 'Tocando agora');
        $('audio-big-title').textContent = title;
        $('audio-big-artist').textContent = radio ? 'Transmissão ao Vivo' : track.artist;
        $('audio-big-album').textContent = radio ? '' : (track.album || '');
        clearNode($('audio-big-cover'));
        $('audio-big-cover').appendChild(createArtImage(coverUrl, title));

        var errBox = $('audio-error-box');
        if (state.audio.error) {
            errBox.textContent = state.audio.error;
            errBox.classList.remove('hidden');
        } else {
            errBox.classList.add('hidden');
        }

        $('btn-audio-play').textContent = state.audio.isPlaying ? 'Pausar' : 'Tocar';
        $('btn-audio-shuffle').className = 'tv-btn tv-btn-sm' + (state.audio.shuffle ? ' tv-btn-accent' : '');
        var repLabel = state.audio.repeat === 'all' ? 'Repetir: Tudo' : (state.audio.repeat === 'one' ? 'Repetir: Uma' : 'Repetir: Off');
        $('btn-audio-repeat').textContent = repLabel;
        $('btn-audio-repeat').className = 'tv-btn tv-btn-sm' + (state.audio.repeat !== 'off' ? ' tv-btn-accent' : '');

        var isFav = track && !!state.favorites[track.id];
        $('btn-audio-fav').textContent = isFav ? '★ Favoritada' : '☆ Favoritar';
        $('btn-audio-fav').className = 'tv-btn tv-btn-sm' + (isFav ? ' tv-btn-accent' : '');
    }

    function updateAudioProgress() {
        var aud = getAudioEl();
        if (!aud || (!getCurrentTrack() && !state.audio.radio)) return;
        var cur = Number(aud.currentTime) || 0;
        var dur = (isFinite(aud.duration) && aud.duration > 0) ? aud.duration : (getCurrentTrack() ? getCurrentTrack().duration : 0);
        var pct = (dur > 0 && !state.audio.radio) ? Math.min(100, Math.max(0, (cur / dur) * 100)) : 0;

        $('mini-progress-fill').style.width = pct.toFixed(2) + '%';
        $('audio-progress-fill').style.width = pct.toFixed(2) + '%';
        $('audio-time-cur').textContent = state.audio.radio ? 'AO VIVO' : formatTime(cur);
        $('audio-time-dur').textContent = state.audio.radio ? '' : formatTime(dur);
    }

    /* ==================== PLAYER DE VÍDEO (SHOWS & CLIPES + MTV LOWER-THIRD + ✓ VISTO) ==================== */

    function getVideoEl() {
        return $('tv-video-el');
    }

    function getCurrentVideo() {
        if (state.video.index >= 0 && state.video.index < state.video.playlist.length) {
            return state.video.playlist[state.video.index];
        }
        return null;
    }

    function showVideoToast(msg) {
        var toast = $('video-toast');
        if (!toast) return;
        toast.textContent = msg;
        toast.classList.remove('hidden');
        if (state.video.toastTimer) clearTimeout(state.video.toastTimer);
        state.video.toastTimer = setTimeout(function () {
            toast.classList.add('hidden');
        }, 2600);
    }

    function showMtvLowerThird(tag, timeText, artistText, titleText, showNameText) {
        var box = $('mtv-lower-third');
        if (!box) return;
        $('mtv-tag').textContent = tag;
        $('mtv-time').textContent = timeText || '';
        $('mtv-artist').textContent = artistText || 'ARTISTA';
        $('mtv-title').textContent = '"' + (titleText || '') + '"';
        var showEl = $('mtv-show-name');
        if (showNameText) {
            showEl.textContent = showNameText;
            showEl.classList.remove('hidden');
        } else {
            showEl.textContent = '';
            showEl.classList.add('hidden');
        }

        if (state.video.osdVisible) {
            box.classList.add('shifted-up');
        } else {
            box.classList.remove('shifted-up');
        }
        box.classList.add('visible');

        if (state.video.mtvTimer) clearTimeout(state.video.mtvTimer);
        state.video.mtvTimer = setTimeout(function () {
            box.classList.remove('visible');
        }, 6800);
    }

    function wakeVideoOsd() {
        if (!state.video.isOpen || state.video.drawerOpen || state.video.markModalOpen) return;
        state.video.osdVisible = true;
        $('video-osd').classList.remove('osd-hidden');
        $('video-subtitle-box').classList.add('shifted-up');
        $('mtv-lower-third').classList.add('shifted-up');
        if (state.video.osdTimer) clearTimeout(state.video.osdTimer);
        state.video.osdTimer = setTimeout(function () {
            var v = getVideoEl();
            if (state.video.isOpen && !state.video.drawerOpen && !state.video.markModalOpen && v && !v.paused) {
                state.video.osdVisible = false;
                $('video-osd').classList.add('osd-hidden');
                $('video-subtitle-box').classList.remove('shifted-up');
                $('mtv-lower-third').classList.remove('shifted-up');
            }
        }, 5200);
    }

    function openVideoPlaylist(playlist, startIndex) {
        if (!playlist || !playlist.length) return;
        var aud = getAudioEl();
        if (aud && !aud.paused) aud.pause();
        state.audioOverlayOpen = false;
        $('audio-overlay').classList.add('hidden');

        var idx = Math.max(0, Math.min(startIndex || 0, playlist.length - 1));
        var item = playlist[idx];
        var mySession = ++state.video.sessionId;

        state.video.isOpen = true;
        state.video.playlist = playlist.slice();
        state.video.index = idx;
        state.video.info = null;
        state.video.chapters = [];
        state.video.showCues = [];
        state.video.chapterCues = [];
        state.video.transcodeMode = 'direct';
        state.video.audioTrackIndex = 0;
        state.video.seekOffsetSec = 0;
        state.video.durationSec = 0;
        state.video.fallbackTried = false;
        state.video.activeChapterIdx = -1;
        state.video.lastBannerChapterIdx = -1;
        state.video.clipIntroShown = false;
        state.video.clipOutroShown = false;
        state.video.drawerOpen = false;
        state.video.markModalOpen = false;

        // Marca o vídeo automaticamente como visto ao iniciar a reprodução (paridade Android TV)
        markVideoWatched(item);

        $('chapters-drawer').classList.add('hidden');
        $('chapter-modal').classList.add('hidden');
        $('mtv-lower-third').classList.remove('visible');
        $('video-subtitle-box').classList.add('hidden');
        $('video-overlay').classList.remove('hidden');

        $('video-osd-title').textContent = item.title;
        $('video-osd-sub').textContent = item.artist + (item.type === 'shows' ? ' · Show' : ' · Clipe');
        $('btn-vid-chapters').className = item.type === 'shows' ? 'tv-btn' : 'tv-btn hidden';
        $('btn-vid-mark-ch').className = (item.type === 'shows' && state.user && state.user.isAdmin) ? 'tv-btn tv-btn-accent' : 'tv-btn tv-btn-accent hidden';
        updateVideoWatchedButton();
        updateVideoToolbarLabels();
        wakeVideoOsd();
        global.TvNav.setScope('#video-overlay', '#btn-vid-play');

        if (item.type === 'shows') {
            api.getVideoChapters(item.file).then(function (res) {
                if (state.video.sessionId !== mySession) return;
                state.video.chapters = res.chapters || [];
                state.video.showCues = res.showSubtitle ? global.PHPlayerSubtitles.parseSubtitle(res.showSubtitle, 0, null, false) : [];
                state.video.chapterCues = global.PHPlayerSubtitles.buildChapterCues(state.video.chapters);
                renderChaptersDrawer();
            });
        } else if (item.subtitle) {
            // Legenda externa em clipes, se houver
            api._requestTextRaw(item.subtitle, 8000).then(function (rawSub) {
                if (state.video.sessionId !== mySession) return;
                state.video.showCues = global.PHPlayerSubtitles.parseSubtitle(rawSub, 0, null, false);
            }).catch(function () {});
        }

        api.getVideoInfo(item.type, item.file).then(function (info) {
            if (state.video.sessionId !== mySession) return;
            state.video.info = info;
            if (info && info.duration > 0) {
                state.video.durationSec = info.duration;
            }
            var initialMode = (info && info.ffmpegAvailable && info.defaultAudioIsAc3)
                ? (info.needsVideoTranscode ? 'full' : 'audio')
                : 'direct';
            attachVideoStream(item, initialMode, 0, 0);
        });
    }

    function attachVideoStream(item, mode, audioTrack, startSec) {
        var v = getVideoEl();
        var url = api.buildVideoStreamUrl(item, mode, audioTrack, startSec);
        state.video.transcodeMode = mode;
        state.video.audioTrackIndex = audioTrack || 0;
        state.video.seekOffsetSec = (mode === 'direct') ? 0 : (startSec || 0);
        updateVideoToolbarLabels();

        v.src = url;
        v.load();
        if (mode === 'direct' && startSec > 0.5) {
            var onLoaded = function () {
                v.removeEventListener('loadedmetadata', onLoaded);
                try { v.currentTime = startSec; } catch (e) {}
            };
            v.addEventListener('loadedmetadata', onLoaded);
        }
        var p = v.play();
        if (p && typeof p.catch === 'function') p.catch(function () {});
    }

    function getAbsoluteVideoTime() {
        var v = getVideoEl();
        var raw = v ? (Number(v.currentTime) || 0) : 0;
        return state.video.transcodeMode === 'direct' ? raw : (state.video.seekOffsetSec + raw);
    }

    function seekVideoTo(targetSec) {
        var item = getCurrentVideo();
        if (!item) return;
        var maxDur = state.video.durationSec || (getVideoEl().duration || 86400);
        var safe = Math.max(0, Math.min(maxDur, targetSec));
        if (state.video.transcodeMode === 'direct') {
            try { getVideoEl().currentTime = safe; } catch (e) {}
        } else {
            attachVideoStream(item, state.video.transcodeMode, state.video.audioTrackIndex, safe);
        }
        wakeVideoOsd();
    }

    function seekVideoBy(deltaSec) {
        seekVideoTo(getAbsoluteVideoTime() + deltaSec);
    }

    function toggleVideoPlayPause() {
        var v = getVideoEl();
        if (!v) return;
        if (v.paused) {
            var p = v.play();
            if (p && typeof p.catch === 'function') p.catch(function () {});
        } else {
            v.pause();
        }
        wakeVideoOsd();
    }

    function playAdjacentVideo(delta) {
        var next = state.video.index + delta;
        if (next >= 0 && next < state.video.playlist.length) {
            openVideoPlaylist(state.video.playlist, next);
        }
    }

    function jumpToChapter(idx) {
        var ch = state.video.chapters[idx];
        var item = getCurrentVideo();
        if (!ch || !item) return;
        seekVideoTo(ch.timeSeconds);
        state.video.activeChapterIdx = idx;
        state.video.lastBannerChapterIdx = idx;
        var numStr = (idx + 1 < 10 ? '0' : '') + (idx + 1);
        showMtvLowerThird('CAP. ' + numStr, formatTime(ch.timeSeconds), item.artist, ch.title, item.title);
        closeChaptersDrawer();
    }

    function jumpAdjacentChapter(delta) {
        if (!state.video.chapters.length) {
            playAdjacentVideo(delta);
            return;
        }
        var cur = state.video.activeChapterIdx;
        var target = cur < 0 ? (delta > 0 ? 0 : state.video.chapters.length - 1)
            : Math.max(0, Math.min(state.video.chapters.length - 1, cur + delta));
        jumpToChapter(target);
    }

    function openChaptersDrawer() {
        if (!state.video.isOpen || state.video.chapters.length === 0) {
            showVideoToast('Este vídeo não possui capítulos cadastrados.');
            return;
        }
        state.video.drawerOpen = true;
        renderChaptersDrawer();
        $('chapters-drawer').classList.remove('hidden');
        global.TvNav.setScope('#chapters-drawer', '#chapters-list [data-focusable="true"]');
    }

    function closeChaptersDrawer() {
        if (!state.video.drawerOpen) return;
        state.video.drawerOpen = false;
        $('chapters-drawer').classList.add('hidden');
        if (state.video.isOpen) {
            wakeVideoOsd();
            global.TvNav.setScope('#video-overlay', '#btn-vid-chapters');
        }
    }

    function renderChaptersDrawer() {
        var list = $('chapters-list');
        if (!list) return;
        clearNode(list);
        for (var i = 0; i < state.video.chapters.length; i++) {
            (function (ch, idx) {
                var row = makeFocusDiv('tv-row' + (state.video.activeChapterIdx === idx ? ' playing' : ''));
                row.appendChild(el('div', 'row-num tabular', (idx + 1 < 10 ? '0' : '') + (idx + 1)));
                var main = el('div', 'row-main');
                main.appendChild(el('div', 'row-title', ch.title));
                row.appendChild(main);
                row.appendChild(el('div', 'row-dur tabular', formatTime(ch.timeSeconds)));
                row.addEventListener('click', function () { jumpToChapter(idx); });
                list.appendChild(row);
            })(state.video.chapters[i], i);
        }
    }

    function toggleVideoSubtitles() {
        state.video.subtitlesEnabled = !state.video.subtitlesEnabled;
        if (!state.video.subtitlesEnabled) {
            $('video-subtitle-box').classList.add('hidden');
        }
        updateVideoToolbarLabels();
        showVideoToast(state.video.subtitlesEnabled ? 'Legendas: Ativadas' : 'Legendas: Desativadas');
    }

    function cycleVideoAspect() {
        state.video.aspectIdx = (state.video.aspectIdx + 1) % ASPECT_MODES.length;
        var mode = ASPECT_MODES[state.video.aspectIdx];
        var v = getVideoEl();
        v.className = mode.cls;
        updateVideoToolbarLabels();
        showVideoToast('Proporção: ' + mode.label);
    }

    function cycleVideoAudioOrFfmpeg() {
        var item = getCurrentVideo();
        if (!item) return;
        var info = state.video.info;
        var curTime = getAbsoluteVideoTime();
        if (info && info.audioTracks && info.audioTracks.length > 1) {
            var nextTrack = (state.video.audioTrackIndex + 1) % info.audioTracks.length;
            var tr = info.audioTracks[nextTrack];
            var nextMode = (nextTrack === 0 && !tr.isStrictAc3) ? 'direct' : (info.needsVideoTranscode ? 'full' : 'audio');
            attachVideoStream(item, nextMode, nextTrack, curTime);
            showVideoToast('Áudio: ' + (tr.title || tr.language || ('Faixa ' + (nextTrack + 1))) + (tr.codec ? (' (' + tr.codec.toUpperCase() + ')') : ''));
        } else {
            var toggleMode = state.video.transcodeMode === 'direct' ? 'audio' : 'direct';
            attachVideoStream(item, toggleMode, 0, curTime);
            showVideoToast(toggleMode === 'audio' ? 'FFmpeg AC-3 → AAC ativado' : 'Stream direto ativado');
        }
    }

    function openMarkChapterModal() {
        var item = getCurrentVideo();
        if (!item || item.type !== 'shows' || !state.user || !state.user.isAdmin) return;
        var curSec = getAbsoluteVideoTime();
        state.video.markModalOpen = true;
        $('chapter-modal-desc').textContent = 'Salvar o instante ' + formatTime(curSec) + ' como novo capítulo de "' + item.title + '".';
        $('input-chapter-title').value = '';
        $('chapter-modal').classList.remove('hidden');
        global.TvNav.setScope('#chapter-modal', '#input-chapter-title');
    }

    function closeMarkChapterModal() {
        state.video.markModalOpen = false;
        $('chapter-modal').classList.add('hidden');
        if (state.video.isOpen) {
            wakeVideoOsd();
            global.TvNav.setScope('#video-overlay', '#btn-vid-mark-ch');
        }
    }

    function saveMarkedChapter() {
        var item = getCurrentVideo();
        if (!item) return;
        var curSec = getAbsoluteVideoTime();
        var titleVal = String($('input-chapter-title').value || '').trim() || ('Capítulo ' + (state.video.chapters.length + 1));
        var updated = state.video.chapters.concat([{
            id: 0,
            title: titleVal,
            timeSeconds: curSec,
            subtitle: ''
        }]);
        api.saveVideoChapters(item.file, updated).then(function (saved) {
            state.video.chapters = saved;
            state.video.chapterCues = global.PHPlayerSubtitles.buildChapterCues(saved);
            renderChaptersDrawer();
            closeMarkChapterModal();
            showVideoToast('Capítulo salvo: ' + titleVal);
        }).catch(function (err) {
            showVideoToast('Erro ao salvar: ' + (err && err.message ? err.message : 'Falha'));
        });
    }

    function updateVideoToolbarLabels() {
        var v = getVideoEl();
        $('btn-vid-play').textContent = (v && !v.paused) ? 'Pausar' : 'Tocar';
        $('btn-vid-subs').textContent = state.video.subtitlesEnabled ? 'Legenda: ON' : 'Legenda: OFF';
        $('btn-vid-aspect').textContent = 'Tela: ' + ASPECT_MODES[state.video.aspectIdx].label;
        $('btn-vid-audio').textContent = state.video.transcodeMode === 'direct' ? 'Áudio: Direto' : 'Áudio: FFmpeg AAC';
    }

    function closeVideoPlayer() {
        if (!state.video.isOpen) return;
        var shouldRefreshCards = state.video.watchedDirty;
        state.video.watchedDirty = false;
        state.video.sessionId++;
        state.video.isOpen = false;
        state.video.drawerOpen = false;
        state.video.markModalOpen = false;
        if (state.video.osdTimer) clearTimeout(state.video.osdTimer);
        if (state.video.mtvTimer) clearTimeout(state.video.mtvTimer);
        var v = getVideoEl();
        if (v) {
            v.pause();
            v.removeAttribute('src');
            v.load();
        }
        $('chapters-drawer').classList.add('hidden');
        $('chapter-modal').classList.add('hidden');
        $('video-overlay').classList.add('hidden');
        refreshScreenSaverState();
        if (state.user) {
            if (shouldRefreshCards && (state.activeTab === 'home' || state.activeTab === 'shows' || state.activeTab === 'clips' || state.activeTab === 'search' || state.activeTab === 'settings')) {
                renderCurrentView();
            }
            global.TvNav.setScope('#main-shell', '.tv-nav-item.active');
        }
    }

    function tickVideoState() {
        if (!state.video.isOpen) return;
        var v = getVideoEl();
        var item = getCurrentVideo();
        if (!v || !item) return;

        var absPos = getAbsoluteVideoTime();
        var nativeDur = (isFinite(v.duration) && v.duration > 0) ? v.duration : 0;
        var dur = state.video.durationSec > 1 ? state.video.durationSec : nativeDur;
        if (dur > 0) state.video.durationSec = dur;

        var pct = dur > 0 ? Math.min(100, Math.max(0, (absPos / dur) * 100)) : 0;
        $('video-progress-fill').style.width = pct.toFixed(2) + '%';
        $('video-time-cur').textContent = formatTime(absPos);
        $('video-time-dur').textContent = formatTime(dur);

        // Capítulos (Shows) + Efeito MTV Lower-Third
        if (item.type === 'shows' && state.video.chapters.length > 0) {
            var activeCh = -1;
            for (var i = 0; i < state.video.chapters.length; i++) {
                if (state.video.chapters[i].timeSeconds <= absPos + 0.5) activeCh = i;
                else break;
            }
            if (activeCh !== state.video.activeChapterIdx) {
                state.video.activeChapterIdx = activeCh;
                if (activeCh >= 0 && activeCh !== state.video.lastBannerChapterIdx) {
                    state.video.lastBannerChapterIdx = activeCh;
                    var ch = state.video.chapters[activeCh];
                    var num = (activeCh + 1 < 10 ? '0' : '') + (activeCh + 1);
                    showMtvLowerThird('CAP. ' + num, formatTime(ch.timeSeconds), item.artist, ch.title, item.title);
                }
            }
        }

        // Clipes — Efeito MTV Lower-Third no início (1.2s) e nos últimos 12s
        if (item.type === 'clips' && !v.paused) {
            if (!state.video.clipIntroShown && absPos >= 1.2) {
                state.video.clipIntroShown = true;
                showMtvLowerThird('CLIPE', dur > 0 ? formatTime(dur) : '', item.artist, item.title, '');
            } else if (!state.video.clipOutroShown && dur > 25 && (dur - absPos) <= 12 && (dur - absPos) > 4) {
                state.video.clipOutroShown = true;
                showMtvLowerThird('CLIPE', formatTime(dur), item.artist, item.title, '');
            }
        }

        // Legendas sincronizadas
        if (state.video.subtitlesEnabled && (state.video.showCues.length || state.video.chapterCues.length)) {
            var cueText = global.PHPlayerSubtitles.findActiveText(state.video.showCues, state.video.chapterCues, absPos);
            var subBox = $('video-subtitle-box');
            var subText = $('video-subtitle-text');
            if (cueText) {
                subText.textContent = cueText;
                subBox.classList.remove('hidden');
            } else {
                subBox.classList.add('hidden');
            }
        }
    }

    /* ==================== MODAL SAÍDA SAMSUNG TIZEN ==================== */

    function openExitModal() {
        state.exitModalOpen = true;
        $('exit-modal').classList.remove('hidden');
        global.TvNav.setScope('#exit-modal', '#btn-exit-cancel');
    }

    function closeExitModal() {
        state.exitModalOpen = false;
        $('exit-modal').classList.add('hidden');
        if (state.screen === 'main' && state.user) {
            global.TvNav.setScope('#main-shell', '.tv-nav-item.active');
        } else if (state.screen === 'profiles') {
            global.TvNav.setScope('#profile-screen', '.profile-tile');
        } else {
            global.TvNav.setScope('#login-screen', '#btn-login-submit');
        }
    }

    function confirmExitApp() {
        setTizenScreenSaver(true);
        try {
            if (global.tizen && global.tizen.application && typeof global.tizen.application.getCurrentApplication === 'function') {
                global.tizen.application.getCurrentApplication().exit();
                return;
            }
        } catch (e) {}
        try {
            global.close();
        } catch (e2) {}
        closeExitModal();
    }

    /* ==================== ATUALIZAÇÃO VIA GITHUB (phplayertizen.wgt) ==================== */

    function renderUpdateBanner() {
        var banner = $('update-banner');
        var ws = $('tv-workspace');
        if (!banner || !ws) return;
        var info = state.update.info;
        if (info && info.hasUpdate && !state.update.bannerDismissed) {
            $('update-banner-title').textContent = 'Nova versão v' + info.latestVersion + ' disponível no GitHub (instalada: v' + info.currentVersion + ')';
            $('update-banner-sub').textContent = info.changelog || 'Atualize o PHPlayer TV Samsung (phplayertizen.wgt) diretamente pelo aplicativo.';
            banner.classList.remove('hidden');
            ws.classList.add('has-update-banner');
        } else {
            banner.classList.add('hidden');
            ws.classList.remove('has-update-banner');
        }
    }

    function checkForTizenAppUpdate(manual) {
        if (state.update.checking) return;
        state.update.checking = true;
        state.update.statusError = false;
        if (manual) {
            state.update.statusText = 'Consultando versão mais recente no GitHub (leirson/phplayer)...';
            if (state.activeTab === 'settings') renderCurrentView();
        }
        api.checkAppUpdate(cfg.APP_VERSION).then(function (info) {
            state.update.checking = false;
            state.update.info = info;
            state.update.statusError = false;
            if (info.hasUpdate) {
                if (manual) state.update.bannerDismissed = false;
                state.update.statusText = 'Nova versão v' + info.latestVersion + ' disponível no GitHub!';
            } else {
                state.update.statusText = manual
                    ? ('Você já está na versão mais recente (v' + info.currentVersion + ').')
                    : '';
            }
            renderUpdateBanner();
            if (state.activeTab === 'settings') renderCurrentView();
            if (state.update.modalOpen) updateUpdateModalContent();
        }).catch(function (err) {
            state.update.checking = false;
            state.update.statusError = true;
            state.update.statusText = manual
                ? ('Não foi possível verificar no GitHub: ' + (err && err.message ? err.message : 'sem acesso à internet'))
                : '';
            if (state.activeTab === 'settings') renderCurrentView();
            if (state.update.modalOpen) updateUpdateModalContent();
        });
    }

    function updateUpdateModalContent() {
        var info = state.update.info;
        var titleEl = $('update-modal-title');
        var descEl = $('update-modal-desc');
        var chEl = $('update-modal-changelog');
        var statusEl = $('update-modal-status');
        var urlEl = $('update-modal-url');
        var btnInst = $('btn-update-modal-install');

        var wgtUrl = (info && info.downloadUrl)
            ? info.downloadUrl
            : 'https://raw.githubusercontent.com/leirson/phplayer/main/phplayertizen.wgt';
        urlEl.textContent = wgtUrl;

        if (info && info.hasUpdate) {
            titleEl.textContent = 'Nova Atualização: v' + info.latestVersion;
            descEl.textContent = 'Versão instalada: v' + info.currentVersion + ' · Disponível no GitHub: v' + info.latestVersion + '. Baixe o pacote phplayertizen.wgt e atualize via Tizen Studio ou modo navegador.';
        } else if (info) {
            titleEl.textContent = 'PHPlayer TV Atualizado (v' + info.currentVersion + ')';
            descEl.textContent = 'Você já está na versão mais recente publicada no GitHub (v' + info.latestVersion + '). Caso queira baixar novamente o pacote phplayertizen.wgt, clique abaixo.';
        } else {
            titleEl.textContent = 'Atualizar PHPlayer TV (Samsung Tizen)';
            descEl.textContent = 'Baixe o pacote oficial phplayertizen.wgt diretamente do repositório GitHub.';
        }

        if (info && info.changelog) {
            chEl.textContent = 'Novidades: ' + info.changelog;
            chEl.classList.remove('hidden');
        } else {
            chEl.classList.add('hidden');
        }

        statusEl.textContent = state.update.statusText || '';
        statusEl.className = 'update-modal-status' + (state.update.statusError ? ' error' : '');
        btnInst.textContent = state.update.installing ? 'Atualizando...' : 'Atualizar / Baixar WGT';
    }

    function openUpdateModal() {
        state.update.modalOpen = true;
        updateUpdateModalContent();
        $('update-modal').classList.remove('hidden');
        global.TvNav.setScope('#update-modal', '#btn-update-modal-install');
        if (!state.update.info && !state.update.checking) {
            checkForTizenAppUpdate(true);
        }
    }

    function closeUpdateModal() {
        state.update.modalOpen = false;
        $('update-modal').classList.add('hidden');
        if (state.screen === 'main' && state.user) {
            global.TvNav.setScope('#main-shell', state.activeTab === 'settings' ? '#tv-content [data-focusable="true"]' : '.tv-nav-item.active');
        } else if (state.screen === 'profiles') {
            global.TvNav.setScope('#profile-screen', '.profile-tile');
        } else {
            global.TvNav.setScope('#login-screen', '#btn-login-submit');
        }
    }

    function triggerWgtBrowserDownload(wgtUrl) {
        try {
            var a = document.createElement('a');
            a.href = wgtUrl;
            a.setAttribute('download', 'phplayertizen.wgt');
            a.style.display = 'none';
            document.body.appendChild(a);
            a.click();
            setTimeout(function () {
                if (a.parentNode) a.parentNode.removeChild(a);
            }, 600);
        } catch (e) {}
    }

    function startTizenAppUpdate() {
        if (state.update.installing) return;
        var info = state.update.info;
        var wgtUrl = (info && info.downloadUrl)
            ? info.downloadUrl
            : 'https://raw.githubusercontent.com/leirson/phplayer/main/phplayertizen.wgt';

        // Caso 1: Aberto diretamente pelo navegador da TV Samsung (http://servidor/samsung-tizen/)
        if (global.location && (global.location.protocol === 'http:' || global.location.protocol === 'https:')) {
            state.update.statusError = false;
            state.update.statusText = 'Baixando phplayertizen.wgt e recarregando a versão mais recente...';
            updateUpdateModalContent();
            triggerWgtBrowserDownload(wgtUrl);
            setTimeout(function () {
                try {
                    var sep = global.location.href.indexOf('?') !== -1 ? '&' : '?';
                    global.location.replace(global.location.href.replace(/([?&])_upd=\d+/g, '') + sep + '_upd=' + Date.now());
                } catch (e) {
                    global.location.reload();
                }
            }, 1400);
            return;
        }

        // Caso 2: Aplicativo instalado como WGT na TV Samsung (file://)
        state.update.statusError = false;
        state.update.statusText = 'Por segurança do Samsung Tizen, baixe o phplayertizen.wgt no link abaixo e instale via Tizen Studio (tizen install -n phplayertizen.wgt) ou use o modo navegador (/samsung-tizen/).';
        triggerWgtBrowserDownload(wgtUrl);
        updateUpdateModalContent();
    }

    /* ==================== CONTROLE REMOTO SAMSUNG (RETURN / EXIT / MEDIA / CORES / CC) ==================== */

    function handleBackPress() {
        if (state.update.modalOpen) {
            closeUpdateModal();
            return;
        }
        if (state.exitModalOpen) {
            closeExitModal();
            return;
        }
        if (state.video.markModalOpen) {
            closeMarkChapterModal();
            return;
        }
        if (state.video.drawerOpen) {
            closeChaptersDrawer();
            return;
        }
        if (state.video.isOpen) {
            closeVideoPlayer();
            return;
        }
        if (state.audioOverlayOpen) {
            closeAudioOverlay();
            return;
        }
        if (state.screen === 'profiles') {
            if (state.manageProfiles) {
                openProfileScreen(false);
                return;
            }
            openExitModal();
            return;
        }
        if (state.screen === 'login' || !state.user) {
            if (state.profiles.length > 0) {
                openProfileScreen(false);
                return;
            }
            openExitModal();
            return;
        }
        if (state.detail) {
            state.detail = null;
            renderCurrentView();
            global.TvNav.focusFirst('#tv-content [data-focusable="true"]');
            return;
        }
        if (state.activeTab !== 'home') {
            selectTab('home');
            return;
        }
        openExitModal();
    }

    function handleExitKey() {
        if (!state.exitModalOpen) {
            openExitModal();
        } else {
            confirmExitApp();
        }
    }

    function handleMediaKey(code) {
        var K = global.TvNav.KEYS;
        if (state.video.isOpen) {
            if (code === K.PLAY_PAUSE) {
                toggleVideoPlayPause();
            } else if (code === K.PLAY) {
                var v = getVideoEl();
                if (v && v.paused) toggleVideoPlayPause();
            } else if (code === K.PAUSE) {
                var vp = getVideoEl();
                if (vp && !vp.paused) toggleVideoPlayPause();
            } else if (code === K.STOP) {
                closeVideoPlayer();
            } else if (code === K.REWIND) {
                seekVideoBy(-15);
            } else if (code === K.FAST_FORWARD) {
                seekVideoBy(15);
            } else if (code === K.TRACK_NEXT) {
                jumpAdjacentChapter(1);
            } else if (code === K.TRACK_PREV) {
                jumpAdjacentChapter(-1);
            }
            return;
        }
        if (code === K.PLAY_PAUSE || code === K.PLAY || code === K.PAUSE) {
            toggleAudioPlayPause();
        } else if (code === K.STOP) {
            stopAudioPlayback();
        } else if (code === K.REWIND) {
            seekAudioBy(-15);
        } else if (code === K.FAST_FORWARD) {
            seekAudioBy(15);
        } else if (code === K.TRACK_NEXT) {
            nextAudioTrack();
        } else if (code === K.TRACK_PREV) {
            prevAudioTrack();
        }
    }

    function handleChannelKey(delta) {
        if (state.video.isOpen) {
            jumpAdjacentChapter(delta);
        } else if (getCurrentTrack()) {
            if (delta > 0) nextAudioTrack();
            else prevAudioTrack();
        }
    }

    function handleCaptionKey() {
        if (state.video.isOpen) {
            toggleVideoSubtitles();
        }
    }

    function handleColorKey(code) {
        var K = global.TvNav.KEYS;
        if (state.video.isOpen) {
            if (code === K.RED) toggleVideoSubtitles();
            else if (code === K.GREEN) {
                if (state.video.drawerOpen) closeChaptersDrawer();
                else openChaptersDrawer();
            } else if (code === K.YELLOW) cycleVideoAspect();
            else if (code === K.BLUE) cycleVideoAudioOrFfmpeg();
            return;
        }
        if (state.audioOverlayOpen && code === K.RED) {
            handleToggleFavoriteCurrent();
        }
    }

    /* ==================== EVENT LISTENERS & BOOTSTRAP ==================== */

    function bindMediaEvents() {
        var aud = getAudioEl();
        aud.addEventListener('play', function () {
            state.audio.isPlaying = true;
            state.audio.error = '';
            updateAudioUi();
            refreshScreenSaverState();
        });
        aud.addEventListener('pause', function () {
            state.audio.isPlaying = false;
            updateAudioUi();
            refreshScreenSaverState();
        });
        aud.addEventListener('ended', function () {
            if (state.audio.radio) return;
            if (state.audio.repeat === 'one') {
                aud.currentTime = 0;
                aud.play();
            } else {
                nextAudioTrack();
            }
        });
        aud.addEventListener('error', function () {
            if (state.audio.radio && !state.audio.radioProxyTried) {
                state.audio.radioProxyTried = true;
                aud.src = api.buildRadioStreamUrl(state.audio.radio, true);
                aud.load();
                var p1 = aud.play();
                if (p1 && typeof p1.catch === 'function') p1.catch(function () {});
                return;
            }
            if (state.audio.fallbackIdx < state.audio.fallbacks.length) {
                var nextUrl = state.audio.fallbacks[state.audio.fallbackIdx++];
                aud.src = nextUrl;
                aud.load();
                var p2 = aud.play();
                if (p2 && typeof p2.catch === 'function') p2.catch(function () {});
                return;
            }
            state.audio.isPlaying = false;
            state.audio.error = 'Falha ao reproduzir este áudio no servidor.';
            updateAudioUi();
            refreshScreenSaverState();
        });

        var vid = getVideoEl();
        vid.addEventListener('play', function () {
            var curItem = getCurrentVideo();
            if (curItem) markVideoWatched(curItem);
            updateVideoToolbarLabels();
            refreshScreenSaverState();
        });
        vid.addEventListener('pause', function () {
            updateVideoToolbarLabels();
            wakeVideoOsd();
            refreshScreenSaverState();
        });
        vid.addEventListener('ended', function () {
            var curItem = getCurrentVideo();
            if (curItem) markVideoWatched(curItem);
            if (state.video.isOpen) playAdjacentVideo(1);
        });
        vid.addEventListener('error', function () {
            var item = getCurrentVideo();
            if (!state.video.isOpen || !item) return;
            var info = state.video.info;
            if (!state.video.fallbackTried && info && info.ffmpegAvailable && state.video.transcodeMode !== 'full') {
                state.video.fallbackTried = true;
                var nextMode = state.video.transcodeMode === 'direct' ? 'audio' : 'full';
                showVideoToast('Convertendo áudio/vídeo via FFmpeg...');
                attachVideoStream(item, nextMode, state.video.audioTrackIndex, getAbsoluteVideoTime());
            } else {
                showVideoToast('Não foi possível reproduzir este vídeo na TV Samsung.');
            }
        });

        // Política Samsung TV Multitasking: pausa mídia ao ir para segundo plano
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                var v = getVideoEl();
                var a = getAudioEl();
                if (v && !v.paused) v.pause();
                if (a && !a.paused) a.pause();
                setTizenScreenSaver(true);
            }
        });
    }

    function bindUiButtons() {
        // Tela de Perfis (estilo Netflix)
        $('btn-manage-profiles').addEventListener('click', function () {
            openProfileScreen(!state.manageProfiles);
        });
        $('btn-profiles-server').addEventListener('click', function () {
            openLoginScreen();
        });
        $('btn-login-back-profiles').addEventListener('click', function () {
            if (state.profiles.length > 0) openProfileScreen(false);
        });
        $('sidebar-user').addEventListener('click', handleSwitchProfile);

        $('btn-toggle-pass').addEventListener('click', function () {
            var inp = $('input-password');
            var showing = inp.type === 'text';
            inp.type = showing ? 'password' : 'text';
            $('btn-toggle-pass').textContent = showing ? 'Mostrar' : 'Ocultar';
        });
        $('btn-test-server').addEventListener('click', handleTestServer);
        $('btn-login-submit').addEventListener('click', handleLoginSubmit);
        var btnGuest = $('btn-login-guest');
        if (btnGuest) {
            btnGuest.addEventListener('click', handleGuestLogin);
        }

        // Mini player
        $('btn-mini-prev').addEventListener('click', prevAudioTrack);
        $('btn-mini-play').addEventListener('click', toggleAudioPlayPause);
        $('btn-mini-next').addEventListener('click', nextAudioTrack);
        $('btn-mini-expand').addEventListener('click', openAudioOverlay);

        // Full audio overlay
        $('btn-audio-close').addEventListener('click', closeAudioOverlay);
        $('btn-audio-fav').addEventListener('click', handleToggleFavoriteCurrent);
        $('btn-audio-shuffle').addEventListener('click', function () {
            state.audio.shuffle = !state.audio.shuffle;
            updateAudioUi();
        });
        $('btn-audio-rw').addEventListener('click', function () { seekAudioBy(-15); });
        $('btn-audio-prev').addEventListener('click', prevAudioTrack);
        $('btn-audio-play').addEventListener('click', toggleAudioPlayPause);
        $('btn-audio-next').addEventListener('click', nextAudioTrack);
        $('btn-audio-ff').addEventListener('click', function () { seekAudioBy(15); });
        $('btn-audio-repeat').addEventListener('click', function () {
            state.audio.repeat = state.audio.repeat === 'off' ? 'all' : (state.audio.repeat === 'all' ? 'one' : 'off');
            updateAudioUi();
        });
        $('btn-audio-tab-queue').addEventListener('click', function () {
            state.audioSideTab = 'queue';
            renderAudioSideBody();
        });
        $('btn-audio-tab-lyrics').addEventListener('click', function () {
            state.audioSideTab = 'lyrics';
            loadLyricsForCurrent();
        });
        $('audio-progress-bar').addEventListener('click', function (e) {
            var aud = getAudioEl();
            if (!aud || state.audio.radio || !isFinite(aud.duration) || aud.duration <= 0) return;
            var rect = this.getBoundingClientRect();
            var ratio = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
            aud.currentTime = ratio * aud.duration;
        });

        // Video overlay
        var btnVidWatched = $('btn-video-watched');
        if (btnVidWatched) {
            btnVidWatched.addEventListener('click', function () {
                var cur = getCurrentVideo();
                if (!cur) return;
                var nowWatched = toggleVideoWatched(cur);
                showVideoToast(nowWatched ? 'Marcado como visto ✓' : 'Desmarcado como não visto');
                wakeVideoOsd();
            });
        }
        $('btn-video-close').addEventListener('click', closeVideoPlayer);
        $('btn-vid-rw').addEventListener('click', function () { seekVideoBy(-15); });
        $('btn-vid-play').addEventListener('click', toggleVideoPlayPause);
        $('btn-vid-ff').addEventListener('click', function () { seekVideoBy(15); });
        $('btn-vid-prev').addEventListener('click', function () { playAdjacentVideo(-1); });
        $('btn-vid-next').addEventListener('click', function () { playAdjacentVideo(1); });
        $('btn-vid-chapters').addEventListener('click', openChaptersDrawer);
        $('btn-chapters-close').addEventListener('click', closeChaptersDrawer);
        $('btn-vid-subs').addEventListener('click', toggleVideoSubtitles);
        $('btn-vid-audio').addEventListener('click', cycleVideoAudioOrFfmpeg);
        $('btn-vid-aspect').addEventListener('click', cycleVideoAspect);
        $('btn-vid-mark-ch').addEventListener('click', openMarkChapterModal);
        $('video-progress-bar').addEventListener('click', function (e) {
            if (!state.video.durationSec) return;
            var rect = this.getBoundingClientRect();
            var ratio = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
            seekVideoTo(ratio * state.video.durationSec);
        });

        // Modals & Update Banner
        $('btn-banner-update').addEventListener('click', openUpdateModal);
        $('btn-banner-dismiss').addEventListener('click', function () {
            state.update.bannerDismissed = true;
            renderUpdateBanner();
            global.TvNav.setScope('#main-shell', '.tv-nav-item.active');
        });
        $('btn-update-modal-close').addEventListener('click', closeUpdateModal);
        $('btn-update-modal-install').addEventListener('click', startTizenAppUpdate);
        $('btn-chapter-cancel').addEventListener('click', closeMarkChapterModal);
        $('btn-chapter-save').addEventListener('click', saveMarkedChapter);
        $('btn-exit-cancel').addEventListener('click', closeExitModal);
        $('btn-exit-confirm').addEventListener('click', confirmExitApp);
    }

    function initApp() {
        fitTvViewport();
        global.addEventListener('resize', fitTvViewport);
        bindMediaEvents();
        bindUiButtons();

        global.TvNav.init({
            onBack: handleBackPress,
            onExit: handleExitKey,
            onMediaKey: handleMediaKey,
            onChannelKey: handleChannelKey,
            onCaptionKey: handleCaptionKey,
            onColorKey: handleColorKey,
            onAnyActivity: function () {
                if (state.video.isOpen) wakeVideoOsd();
            }
        });

        setInterval(function () {
            updateAudioProgress();
            tickVideoState();
        }, 250);

        state.profiles = loadSavedProfiles();
        try {
            var savedServer = global.localStorage.getItem(STORAGE_SERVER);
            if (savedServer && !(cfg.isLocalhostPlaceholder && cfg.isLocalhostPlaceholder(savedServer))) {
                api.updateServerUrl(savedServer);
            } else {
                api.updateServerUrl(cfg.getInitialServerUrl());
            }
        } catch (e) {}

        if (state.profiles.length > 0) {
            openProfileScreen(false);
        } else {
            openLoginScreen();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initApp);
    } else {
        initApp();
    }
})(window);
