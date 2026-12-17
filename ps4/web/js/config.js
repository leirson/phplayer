(function (global) {
    'use strict';

    // Endereço padrão do servidor PHP (pré-configurado automaticamente)
    var DEFAULT_SERVER_URL = "http://192.168.8.100:8085";

    function isLocalhostPlaceholder(url) {
        return /^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?(\/|$)/i.test(String(url || '').trim());
    }

    // Se aberto no PS4 a partir de http://servidor/ps4/web/, detecta automaticamente a raiz do servidor PHP
    function detectInitialServerUrl() {
        try {
            var saved = global.localStorage ? global.localStorage.getItem('phplayer_ps4_server_url') : '';
            if (saved && saved.trim() && !isLocalhostPlaceholder(saved)) {
                return saved.trim();
            }
            if (global.location && (global.location.protocol === 'http:' || global.location.protocol === 'https:')) {
                var locPath = global.location.pathname || '';
                var baseDir = locPath.replace(/\/ps4\/web(\/.*)?$/i, '').replace(/\/index\.html$/i, '').replace(/\/$/, '');
                var detected = global.location.origin + baseDir;
                if (!isLocalhostPlaceholder(detected)) {
                    return detected;
                }
            }
        } catch (e) {}
        return DEFAULT_SERVER_URL;
    }

    global.PHPlayerConfig = {
        APP_VERSION: '2.2.12',
        APP_ID: 'PHPL00001',
        CONTENT_ID: 'IV0000-PHPL00001_00-PHPLAYERPS400001',
        PLATFORM: 'ps4',
        DEFAULT_SERVER_URL: DEFAULT_SERVER_URL,
        isLocalhostPlaceholder: isLocalhostPlaceholder,
        getInitialServerUrl: detectInitialServerUrl
    };
})(window);
