(function (global) {
    'use strict';

    // Polyfill mínimo de Promise para Smart TVs Samsung Tizen 2.4 / 3.0 (Chromium antigo)
    if (typeof global.Promise !== 'function') {
        var MiniPromise = function (executor) {
            var self = this;
            self._state = 'pending';
            self._value = undefined;
            self._handlers = [];
            function finish(state, val) {
                if (self._state !== 'pending') return;
                if (state === 'fulfilled' && val && typeof val.then === 'function') {
                    val.then(function (v) { finish('fulfilled', v); }, function (e) { finish('rejected', e); });
                    return;
                }
                self._state = state;
                self._value = val;
                setTimeout(function () {
                    for (var i = 0; i < self._handlers.length; i++) self._handlers[i]();
                    self._handlers = [];
                }, 0);
            }
            try {
                executor(function (v) { finish('fulfilled', v); }, function (e) { finish('rejected', e); });
            } catch (err) {
                finish('rejected', err);
            }
        };
        MiniPromise.prototype.then = function (onOk, onErr) {
            var self = this;
            return new MiniPromise(function (resolve, reject) {
                function run() {
                    try {
                        if (self._state === 'fulfilled') {
                            resolve(typeof onOk === 'function' ? onOk(self._value) : self._value);
                        } else {
                            if (typeof onErr === 'function') resolve(onErr(self._value));
                            else reject(self._value);
                        }
                    } catch (e) { reject(e); }
                }
                if (self._state === 'pending') self._handlers.push(run);
                else setTimeout(run, 0);
            });
        };
        MiniPromise.prototype['catch'] = function (onErr) { return this.then(null, onErr); };
        MiniPromise.resolve = function (v) { return new MiniPromise(function (res) { res(v); }); };
        MiniPromise.reject = function (e) { return new MiniPromise(function (_, rej) { rej(e); }); };
        MiniPromise.all = function (arr) {
            return new MiniPromise(function (resolve, reject) {
                if (!arr || !arr.length) return resolve([]);
                var out = new Array(arr.length);
                var done = 0;
                for (var i = 0; i < arr.length; i++) {
                    (function (idx) {
                        MiniPromise.resolve(arr[idx]).then(function (val) {
                            out[idx] = val;
                            if (++done === arr.length) resolve(out);
                        }, reject);
                    })(i);
                }
            });
        };
        global.Promise = MiniPromise;
    }

    // Endereço padrão do servidor PHP (pré-configurado automaticamente)
    var DEFAULT_SERVER_URL = "http://192.168.8.100:8085";

    function isLocalhostPlaceholder(url) {
        return /^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?(\/|$)/i.test(String(url || '').trim());
    }

    // Se aberto diretamente no navegador da TV a partir de http://servidor/samsung-tizen/, detecta automaticamente a raiz do servidor
    function detectInitialServerUrl() {
        try {
            var saved = global.localStorage ? global.localStorage.getItem('phplayer_tizen_server_url') : '';
            if (saved && saved.trim() && !isLocalhostPlaceholder(saved)) {
                return saved.trim();
            }
            if (global.location && (global.location.protocol === 'http:' || global.location.protocol === 'https:')) {
                var locPath = global.location.pathname || '';
                var baseDir = locPath.replace(/\/samsung-tizen(\/.*)?$/i, '').replace(/\/index\.html$/i, '').replace(/\/$/, '');
                var detected = global.location.origin + baseDir;
                if (!isLocalhostPlaceholder(detected)) {
                    return detected;
                }
            }
        } catch (e) {}
        return DEFAULT_SERVER_URL;
    }

    global.PHPlayerConfig = {
        APP_VERSION: '2.0.0',
        APP_ID: 'PHPlYrTzn1.PHPlayerTV',
        PLATFORM: 'tizen',
        DEFAULT_SERVER_URL: DEFAULT_SERVER_URL,
        isLocalhostPlaceholder: isLocalhostPlaceholder,
        getInitialServerUrl: detectInitialServerUrl
    };
})(window);
