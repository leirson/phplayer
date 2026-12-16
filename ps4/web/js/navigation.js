(function (global) {
    'use strict';

    // Códigos de teclado + controle DualShock 4 (PS4 WebBrowser + HTML5 Gamepad API)
    var KEYS = {
        LEFT: 37,
        UP: 38,
        RIGHT: 39,
        DOWN: 40,
        ENTER: 13,
        RETURN_PS4: 27,
        BACKSPACE: 8,
        ESCAPE: 27,
        PLAY_PAUSE: 179,
        PLAY: 415,
        PAUSE: 19,
        STOP: 413,
        REWIND: 412,
        FAST_FORWARD: 417,
        TRACK_NEXT: 176,
        TRACK_PREV: 177,
        CH_UP: 33,
        CH_DOWN: 34,
        PAGE_UP: 33,
        PAGE_DOWN: 34,
        RED: 403,
        GREEN: 404,
        YELLOW: 405,
        BLUE: 406,
        CAPTION: 67, // Tecla C ou Triângulo no player de vídeo
        INFO: 457
    };

    var currentEl = null;
    var activeScopeSelector = '#tv-root';
    var handlers = {
        onBack: null,
        onExit: null,
        onMediaKey: null,
        onColorKey: null,
        onChannelKey: null,
        onCaptionKey: null,
        onAnyActivity: null
    };

    // Estado de polling do controle DualShock 4 via Gamepad API
    var prevGamepadButtons = {};
    var lastDirRepeatAt = 0;
    var activeDirHeld = '';
    var gamepadRafId = 0;

    function isVisible(el) {
        if (!el || el.disabled) return false;
        if (el.getAttribute('aria-hidden') === 'true') return false;
        if (el.offsetWidth <= 0 || el.offsetHeight <= 0) return false;
        var style = global.getComputedStyle ? global.getComputedStyle(el) : null;
        if (style && (style.visibility === 'hidden' || style.display === 'none' || style.opacity === '0')) {
            return false;
        }
        return true;
    }

    function getScopeRoot() {
        var root = document.querySelector(activeScopeSelector);
        return root || document.body;
    }

    function getFocusables() {
        var root = getScopeRoot();
        var nodes = root.querySelectorAll('[data-focusable="true"]');
        var out = [];
        for (var i = 0; i < nodes.length; i++) {
            if (isVisible(nodes[i])) out.push(nodes[i]);
        }
        return out;
    }

    function setFocus(el, shouldScroll) {
        if (!el || !isVisible(el)) return false;
        if (currentEl && currentEl !== el) {
            currentEl.classList.remove('tv-focused');
        }
        currentEl = el;
        currentEl.classList.add('tv-focused');
        try {
            if (currentEl.tagName === 'INPUT' || currentEl.tagName === 'TEXTAREA') {
                currentEl.focus({ preventScroll: true });
            } else {
                if (document.activeElement && (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'TEXTAREA')) {
                    document.activeElement.blur();
                }
                if (typeof currentEl.focus === 'function') {
                    currentEl.focus({ preventScroll: true });
                }
            }
        } catch (e) {
            try { currentEl.focus(); } catch (e2) {}
        }
        if (shouldScroll !== false) {
            scrollIntoViewSafe(currentEl);
        }
        return true;
    }

    function scrollIntoViewSafe(el) {
        try {
            el.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
        } catch (e) {
            try { el.scrollIntoView(false); } catch (e2) {}
        }
    }

    function focusFirst(preferredSelector) {
        if (preferredSelector) {
            var root = getScopeRoot();
            var pref = root.querySelector(preferredSelector);
            if (pref && isVisible(pref)) {
                return setFocus(pref, false);
            }
        }
        var list = getFocusables();
        if (list.length > 0) {
            return setFocus(list[0], false);
        }
        return false;
    }

    function setScope(selector, preferredSelector) {
        activeScopeSelector = selector || '#tv-root';
        currentEl = null;
        var prev = document.querySelectorAll('.tv-focused');
        for (var i = 0; i < prev.length; i++) {
            prev[i].classList.remove('tv-focused');
        }
        setTimeout(function () {
            focusFirst(preferredSelector);
        }, 25);
    }

    function findNextInDirection(dir) {
        var list = getFocusables();
        if (!list.length) return null;
        if (!currentEl || !isVisible(currentEl) || list.indexOf(currentEl) === -1) {
            return list[0];
        }

        var rect = currentEl.getBoundingClientRect();
        var cx = rect.left + rect.width / 2;
        var cy = rect.top + rect.height / 2;

        var best = null;
        var bestScore = Infinity;

        for (var i = 0; i < list.length; i++) {
            var cand = list[i];
            if (cand === currentEl) continue;
            var r = cand.getBoundingClientRect();
            var rx = r.left + r.width / 2;
            var ry = r.top + r.height / 2;

            var dx = rx - cx;
            var dy = ry - cy;
            var primary = 0;
            var secondary = 0;

            if (dir === 'left') {
                if (dx >= -4) continue;
                primary = -dx;
                secondary = Math.abs(dy);
            } else if (dir === 'right') {
                if (dx <= 4) continue;
                primary = dx;
                secondary = Math.abs(dy);
            } else if (dir === 'up') {
                if (dy >= -4) continue;
                primary = -dy;
                secondary = Math.abs(dx);
            } else if (dir === 'down') {
                if (dy <= 4) continue;
                primary = dy;
                secondary = Math.abs(dx);
            }

            var overlapBonus = 0;
            if (dir === 'up' || dir === 'down') {
                var horizOverlap = Math.min(rect.right, r.right) - Math.max(rect.left, r.left);
                if (horizOverlap > 0) overlapBonus = -120;
            } else {
                var vertOverlap = Math.min(rect.bottom, r.bottom) - Math.max(rect.top, r.top);
                if (vertOverlap > 0) overlapBonus = -120;
            }

            var score = primary + (secondary * 2.6) + overlapBonus;
            if (score < bestScore) {
                bestScore = score;
                best = cand;
            }
        }
        return best;
    }

    function moveDirection(dir) {
        var next = findNextInDirection(dir);
        if (next) {
            setFocus(next, true);
        } else if (!currentEl || !isVisible(currentEl)) {
            focusFirst();
        }
    }

    function activateCurrent() {
        if (!currentEl || !isVisible(currentEl)) {
            focusFirst();
            return;
        }
        if (currentEl.tagName === 'INPUT') {
            if (document.activeElement !== currentEl) {
                currentEl.focus();
            } else {
                var nextSel = currentEl.getAttribute('data-enter-next');
                if (nextSel) {
                    var nextField = document.querySelector(nextSel);
                    if (nextField && isVisible(nextField)) {
                        setFocus(nextField, true);
                        return;
                    }
                }
                var onSubmit = currentEl.getAttribute('data-enter-action');
                if (onSubmit) {
                    var targetBtn = document.querySelector(onSubmit);
                    if (targetBtn) {
                        targetBtn.click();
                    }
                }
            }
            return;
        }
        currentEl.click();
    }

    function isEditingInput(el) {
        return el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') && document.activeElement === el;
    }

    function handleKeyDown(e) {
        var code = e.keyCode || e.which;
        if (handlers.onAnyActivity) handlers.onAnyActivity(code);

        if (code === KEYS.ESCAPE) {
            e.preventDefault();
            if (handlers.onBack) handlers.onBack();
            return;
        }
        if (code === KEYS.BACKSPACE && !isEditingInput(document.activeElement)) {
            e.preventDefault();
            if (handlers.onBack) handlers.onBack();
            return;
        }

        if (
            code === KEYS.PLAY_PAUSE ||
            code === KEYS.PLAY ||
            code === KEYS.PAUSE ||
            code === KEYS.STOP ||
            code === KEYS.REWIND ||
            code === KEYS.FAST_FORWARD ||
            code === KEYS.TRACK_NEXT ||
            code === KEYS.TRACK_PREV
        ) {
            e.preventDefault();
            if (handlers.onMediaKey) handlers.onMediaKey(code);
            return;
        }

        if (code === KEYS.CH_UP) {
            e.preventDefault();
            if (handlers.onChannelKey) handlers.onChannelKey(1);
            return;
        }
        if (code === KEYS.CH_DOWN) {
            e.preventDefault();
            if (handlers.onChannelKey) handlers.onChannelKey(-1);
            return;
        }

        if (code === KEYS.RED || code === KEYS.GREEN || code === KEYS.YELLOW || code === KEYS.BLUE) {
            e.preventDefault();
            if (handlers.onColorKey) handlers.onColorKey(code);
            return;
        }

        var editing = isEditingInput(document.activeElement);
        if (editing && (code === KEYS.LEFT || code === KEYS.RIGHT)) {
            return;
        }

        if (code === KEYS.LEFT || code === KEYS.RIGHT || code === KEYS.UP || code === KEYS.DOWN) {
            e.preventDefault();
            var dirMap = {};
            dirMap[KEYS.LEFT] = 'left';
            dirMap[KEYS.RIGHT] = 'right';
            dirMap[KEYS.UP] = 'up';
            dirMap[KEYS.DOWN] = 'down';
            moveDirection(dirMap[code]);
            return;
        }

        if (code === KEYS.ENTER) {
            e.preventDefault();
            activateCurrent();
        }
    }

    function isBtnPressed(gp, idx) {
        if (!gp || !gp.buttons || !gp.buttons[idx]) return false;
        var b = gp.buttons[idx];
        return typeof b === 'object' ? (b.pressed || b.value > 0.5) : (b > 0.5);
    }

    function pollDualShock4() {
        try {
            var pads = navigator.getGamepads ? navigator.getGamepads() : [];
            var now = Date.now();
            for (var p = 0; p < pads.length; p++) {
                var gp = pads[p];
                if (!gp || !gp.connected) continue;

                // Direcional: D-Pad (12..15) ou Analógico Esquerdo (axes 0, 1)
                var dir = '';
                var axX = (gp.axes && gp.axes.length > 0) ? gp.axes[0] : 0;
                var axY = (gp.axes && gp.axes.length > 1) ? gp.axes[1] : 0;
                if (isBtnPressed(gp, 12) || axY < -0.55) dir = 'up';
                else if (isBtnPressed(gp, 13) || axY > 0.55) dir = 'down';
                else if (isBtnPressed(gp, 14) || axX < -0.55) dir = 'left';
                else if (isBtnPressed(gp, 15) || axX > 0.55) dir = 'right';

                if (dir) {
                    var repeatInterval = (dir === activeDirHeld) ? 175 : 0;
                    if (dir !== activeDirHeld || (now - lastDirRepeatAt) >= repeatInterval) {
                        activeDirHeld = dir;
                        lastDirRepeatAt = now;
                        if (handlers.onAnyActivity) handlers.onAnyActivity(100);
                        moveDirection(dir);
                    }
                } else {
                    activeDirHeld = '';
                }

                // Botões de ação com edge detection (apenas no momento do clique)
                var actionButtons = [0, 1, 2, 3, 4, 5, 6, 7, 9];
                for (var k = 0; k < actionButtons.length; k++) {
                    var btnIdx = actionButtons[k];
                    var key = p + ':' + btnIdx;
                    var pressed = isBtnPressed(gp, btnIdx);
                    var wasPressed = !!prevGamepadButtons[key];
                    prevGamepadButtons[key] = pressed;

                    if (pressed && !wasPressed) {
                        if (handlers.onAnyActivity) handlers.onAnyActivity(200 + btnIdx);
                        if (btnIdx === 0) {
                            // X (Cross): Confirmar
                            activateCurrent();
                        } else if (btnIdx === 1) {
                            // O (Circle): Voltar
                            if (handlers.onBack) handlers.onBack();
                        } else if (btnIdx === 2) {
                            // Quadrado: Tocar / Pausar
                            if (handlers.onMediaKey) handlers.onMediaKey(KEYS.PLAY_PAUSE);
                        } else if (btnIdx === 3) {
                            // Triângulo: Tocando Agora / Legendas no vídeo
                            var videoOverlay = document.getElementById('video-overlay');
                            if (videoOverlay && !videoOverlay.classList.contains('hidden')) {
                                if (handlers.onCaptionKey) handlers.onCaptionKey();
                            } else {
                                var btnOpenNow = document.getElementById('mini-btn-expand') || document.querySelector('[data-nav-action="now-playing"]');
                                if (btnOpenNow && isVisible(btnOpenNow)) {
                                    btnOpenNow.click();
                                } else if (handlers.onColorKey) {
                                    handlers.onColorKey(KEYS.BLUE);
                                }
                            }
                        } else if (btnIdx === 4) {
                            // L1: Faixa / Capítulo anterior
                            if (handlers.onChannelKey) handlers.onChannelKey(-1);
                            else if (handlers.onMediaKey) handlers.onMediaKey(KEYS.TRACK_PREV);
                        } else if (btnIdx === 5) {
                            // R1: Próxima faixa / capítulo
                            if (handlers.onChannelKey) handlers.onChannelKey(1);
                            else if (handlers.onMediaKey) handlers.onMediaKey(KEYS.TRACK_NEXT);
                        } else if (btnIdx === 6) {
                            // L2: Retroceder 10s
                            if (handlers.onMediaKey) handlers.onMediaKey(KEYS.REWIND);
                        } else if (btnIdx === 7) {
                            // R2: Avançar 10s
                            if (handlers.onMediaKey) handlers.onMediaKey(KEYS.FAST_FORWARD);
                        } else if (btnIdx === 9) {
                            // OPTIONS: Configurações
                            var settingsBtn = document.querySelector('[data-tab="settings"]');
                            if (settingsBtn && isVisible(settingsBtn)) {
                                settingsBtn.click();
                            }
                        }
                    }
                }
                break; // Usa o primeiro DualShock 4 conectado
            }
        } catch (err) {}
        gamepadRafId = global.requestAnimationFrame ? global.requestAnimationFrame(pollDualShock4) : setTimeout(pollDualShock4, 33);
    }

    function init(opts) {
        if (opts) {
            handlers.onBack = opts.onBack || null;
            handlers.onExit = opts.onExit || null;
            handlers.onMediaKey = opts.onMediaKey || null;
            handlers.onColorKey = opts.onColorKey || null;
            handlers.onChannelKey = opts.onChannelKey || null;
            handlers.onCaptionKey = opts.onCaptionKey || null;
            handlers.onAnyActivity = opts.onAnyActivity || null;
        }

        document.addEventListener('keydown', handleKeyDown, false);

        document.addEventListener('mouseover', function (e) {
            var target = e.target;
            while (target && target !== document.body) {
                if (target.getAttribute && target.getAttribute('data-focusable') === 'true') {
                    var root = getScopeRoot();
                    if (root.contains(target) && isVisible(target)) {
                        setFocus(target, false);
                    }
                    break;
                }
                target = target.parentNode;
            }
        }, false);

        document.addEventListener('mousemove', function () {
            if (handlers.onAnyActivity) handlers.onAnyActivity(0);
        }, false);

        // Inicia polling contínuo do DualShock 4
        if (gamepadRafId) {
            try { global.cancelAnimationFrame(gamepadRafId); } catch (e) {}
        }
        pollDualShock4();
    }

    global.TvNav = {
        KEYS: KEYS,
        init: init,
        setScope: setScope,
        setFocus: setFocus,
        focusFirst: focusFirst,
        getCurrent: function () { return currentEl; }
    };
})(window);
