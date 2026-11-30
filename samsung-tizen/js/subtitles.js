(function (global) {
    'use strict';

    function parseTimestamp(raw) {
        if (!raw) return NaN;
        var clean = String(raw).trim().replace(',', '.');
        var parts = clean.split(':');
        if (parts.length === 3) {
            return (parseFloat(parts[0]) || 0) * 3600 + (parseFloat(parts[1]) || 0) * 60 + (parseFloat(parts[2]) || 0);
        }
        if (parts.length === 2) {
            return (parseFloat(parts[0]) || 0) * 60 + (parseFloat(parts[1]) || 0);
        }
        return parseFloat(clean);
    }

    function stripTags(str) {
        return String(str || '')
            .replace(/<[^>]+>/g, '')
            .replace(/\{\\[^}]*\}/g, '')
            .trim();
    }

    function parseLrc(text, offsetSec, maxEndSec, applyOffset) {
        var lines = String(text || '').replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n');
        var rawCues = [];
        var tagRe = /\[(\d{1,2}):(\d{2})(?:[.,](\d{1,3}))?\]/g;
        for (var i = 0; i < lines.length; i++) {
            var line = lines[i];
            var timestamps = [];
            var match;
            tagRe.lastIndex = 0;
            while ((match = tagRe.exec(line)) !== null) {
                var mins = parseInt(match[1], 10) || 0;
                var secs = parseInt(match[2], 10) || 0;
                var fracStr = match[3] || '0';
                var frac = fracStr.length === 2 ? parseInt(fracStr, 10) / 100 : parseInt(fracStr, 10) / 1000;
                timestamps.push(mins * 60 + secs + frac);
            }
            var content = stripTags(line.replace(tagRe, ''));
            if (!content || timestamps.length === 0) continue;
            for (var j = 0; j < timestamps.length; j++) {
                rawCues.push({ start: timestamps[j], text: content });
            }
        }
        rawCues.sort(function (a, b) { return a.start - b.start; });
        var cues = [];
        for (var k = 0; k < rawCues.length; k++) {
            var start = rawCues[k].start + (applyOffset ? offsetSec : 0);
            var end = (k + 1 < rawCues.length)
                ? rawCues[k + 1].start + (applyOffset ? offsetSec : 0)
                : start + 5.0;
            if (maxEndSec !== null && maxEndSec !== undefined && end > maxEndSec) {
                end = maxEndSec;
            }
            if (end > start) {
                cues.push({ start: start, end: end, text: rawCues[k].text });
            }
        }
        return cues;
    }

    function parseSubtitle(rawText, offsetSec, maxEndSec, applyOffset) {
        if (!rawText || !String(rawText).trim()) return [];
        var text = String(rawText).replace(/^\uFEFF/, '').replace(/\r\n/g, '\n').replace(/\r/g, '\n');
        if (text.indexOf('-->') === -1) {
            if (/\[\d{1,2}:\d{2}/.test(text)) {
                return parseLrc(text, offsetSec || 0, maxEndSec, !!applyOffset);
            }
            return [];
        }
        var blocks = text.split(/\n\s*\n/);
        var cues = [];
        var offset = applyOffset ? (offsetSec || 0) : 0;
        for (var i = 0; i < blocks.length; i++) {
            var lines = blocks[i].split('\n');
            var timeLineIdx = -1;
            for (var j = 0; j < lines.length; j++) {
                if (lines[j].indexOf('-->') !== -1) {
                    timeLineIdx = j;
                    break;
                }
            }
            if (timeLineIdx === -1) continue;
            var timeParts = lines[timeLineIdx].split('-->');
            var start = parseTimestamp(timeParts[0]);
            var end = parseTimestamp((timeParts[1] || '').trim().split(/\s+/)[0]);
            if (isNaN(start) || isNaN(end)) continue;
            var bodyLines = [];
            for (var b = timeLineIdx + 1; b < lines.length; b++) {
                var cleanLine = stripTags(lines[b]);
                if (cleanLine) bodyLines.push(cleanLine);
            }
            if (bodyLines.length === 0) continue;
            var finalStart = start + offset;
            var finalEnd = end + offset;
            if (maxEndSec !== null && maxEndSec !== undefined && finalEnd > maxEndSec) {
                finalEnd = maxEndSec;
            }
            if (finalEnd > finalStart) {
                cues.push({
                    start: finalStart,
                    end: finalEnd,
                    text: bodyLines.join('\n')
                });
            }
        }
        cues.sort(function (a, b) { return a.start - b.start; });
        return cues;
    }

    function buildChapterCues(chapters) {
        if (!chapters || !chapters.length) return [];
        var sorted = chapters.slice().sort(function (a, b) { return a.timeSeconds - b.timeSeconds; });
        var all = [];
        for (var i = 0; i < sorted.length; i++) {
            var ch = sorted[i];
            if (!ch.subtitle || !String(ch.subtitle).trim()) continue;
            var nextStart = (i + 1 < sorted.length) ? sorted[i + 1].timeSeconds : null;
            var localCues = parseSubtitle(ch.subtitle, ch.timeSeconds, nextStart, true);
            for (var j = 0; j < localCues.length; j++) {
                all.push(localCues[j]);
            }
        }
        all.sort(function (a, b) { return a.start - b.start; });
        return all;
    }

    function findActiveText(showCues, chapterCues, currentSec) {
        if (chapterCues && chapterCues.length) {
            for (var i = 0; i < chapterCues.length; i++) {
                if (currentSec >= chapterCues[i].start && currentSec <= chapterCues[i].end) {
                    return chapterCues[i].text;
                }
            }
        }
        if (showCues && showCues.length) {
            for (var j = 0; j < showCues.length; j++) {
                if (currentSec >= showCues[j].start && currentSec <= showCues[j].end) {
                    return showCues[j].text;
                }
            }
        }
        return '';
    }

    global.PHPlayerSubtitles = {
        parseSubtitle: parseSubtitle,
        buildChapterCues: buildChapterCues,
        findActiveText: findActiveText
    };
})(window);
