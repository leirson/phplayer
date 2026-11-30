(function (global) {
    'use strict';

    // Códigos oficiais do Controle Remoto Samsung Smart TV (Tizen TV)
    var KEYS = {
        LEFT: 37,
        UP: 38,
        RIGHT: 39,
        DOWN: 40,
        ENTER: 13,
        RETURN_TIZEN: 10009,
        EXIT_TIZEN: 10182,
        BACKSPACE: 8,
        ESCAPE: 27,
        PLAY_PAUSE: 10252,
        PLAY: 415,
        PAUSE: 19,
        STOP: 413,
        REWIND: 412,
        FAST_FORWARD: 417,
        TRACK_NEXT: 10233,
        TRACK_PREV: 10232,
        CH_UP: 427,
        CH_DOWN: 428,
        PAGE_UP: 33,
        PAGE_DOWN: 34,
        RED: 403,
        GREEN: 404,
        YELLOW: 405,
        BLUE: 406,
        CAPTION: 10221,
        INFO: 457,
        TOOLS: 10135
    };

    var TIZEN_REGISTER_KEYS = [
        'MediaPlayPause',
        'MediaPlay',
        'MediaPause',
        'MediaStop',
        'MediaRewind',
        'MediaFastForward',
        'MediaTrackNext',
        'MediaTrackPrevious',
        'ChannelUp',
        'ChannelDown',
        'ColorF0Red',
        'ColorF1Green',
        'ColorF2Yellow',
        'ColorF3Blue',
        'Caption',
        'Info',
        'Tools'
    ];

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

    function registerTizenRemoteKeys() {
        try {
            if (!global.tizen || !global.tizen.tvinputdevice) return;
            var dev = global.tizen.tvinputdevice;
            if (typeof dev.registerKeyBatch === 'function') {
                dev.registerKeyBatch(TIZEN_REGISTER_KEYS, function () {}, function () {
                    // Fallback individual caso alguma tecla não exista em TVs antigas
                    for (var i = 0; i < TIZEN_REGISTER_KEYS.length; i++) {
                        try { dev.registerKey(TIZEN_REGISTER_KEYS[i]); } catch (e) {}
                    }
                });
            } else if (typeof dev.registerKey === 'function') {
                for (var j = 0; j < TIZEN_REGISTER_KEYS.length; j++) {
                    try { dev.registerKey(TIZEN_REGISTER_KEYS[j]); } catch (e2) {}
                }
            }
        } catch (err) {}
    }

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

    function isEditingInput(el) {
        return el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') && document.activeElement === el;
    }

    function handleKeyDown(e) {
        var code = e.keyCode || e.which;
        if (handlers.onAnyActivity) handlers.onAnyActivity(code);

        // Tecla Exit dedicada do controle Samsung (10182)
        if (code === KEYS.EXIT_TIZEN) {
            e.preventDefault();
            if (handlers.onExit) handlers.onExit();
            return;
        }

        // Return / Back (Samsung 10009, Escape 27, Backspace 8 fora de input)
        if (code === KEYS.RETURN_TIZEN || code === KEYS.ESCAPE) {
            e.preventDefault();
            if (handlers.onBack) handlers.onBack();
            return;
        }
        if (code === KEYS.BACKSPACE && !isEditingInput(document.activeElement)) {
            e.preventDefault();
            if (handlers.onBack) handlers.onBack();
            return;
        }

        // Tecla Caption / CC dedicada do controle Samsung
        if (code === KEYS.CAPTION) {
            e.preventDefault();
            if (handlers.onCaptionKey) handlers.onCaptionKey();
            return;
        }

        // Teclas de mídia do controle remoto Samsung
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

        // Teclas CH+ / CH- (Capítulos / Faixas)
        if (code === KEYS.CH_UP || code === KEYS.PAGE_UP) {
            e.preventDefault();
            if (handlers.onChannelKey) handlers.onChannelKey(1);
            return;
        }
        if (code === KEYS.CH_DOWN || code === KEYS.PAGE_DOWN) {
            e.preventDefault();
            if (handlers.onChannelKey) handlers.onChannelKey(-1);
            return;
        }

        // Teclas coloridas Samsung (A=Vermelho, B=Verde, C=Amarelo, D=Azul)
        if (code === KEYS.RED || code === KEYS.GREEN || code === KEYS.YELLOW || code === KEYS.BLUE) {
            e.preventDefault();
            if (handlers.onColorKey) handlers.onColorKey(code);
            return;
        }

        // Em campos de texto, Left/Right movem cursor; Up/Down navegam para outros elementos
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
            var next = findNextInDirection(dirMap[code]);
            if (next) {
                setFocus(next, true);
            }
            return;
        }

        if (code === KEYS.ENTER) {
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
                            e.preventDefault();
                            setFocus(nextField, true);
                            return;
                        }
                    }
                    var onSubmit = currentEl.getAttribute('data-enter-action');
                    if (onSubmit) {
                        var targetBtn = document.querySelector(onSubmit);
                        if (targetBtn) {
                            e.preventDefault();
                            targetBtn.click();
                        }
                    }
                }
                return;
            }
            e.preventDefault();
            currentEl.click();
        }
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

        registerTizenRemoteKeys();
        document.addEventListener('keydown', handleKeyDown, false);

        // Compatibilidade com ponteiro/mouse em navegadores ou Smart Remote com cursor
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
