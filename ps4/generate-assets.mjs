#!/usr/bin/env node
/**
 * Gerador zero-dependencia de assets oficiais do PlayStation 4 (PNG RGBA/RGB):
 *   - ps4/sce_sys/icon0.png (512x512 — icone principal na XMB do PS4)
 *   - ps4/sce_sys/pic0.png  (1920x1080 — fundo/overlay de inicio)
 *   - ps4/sce_sys/pic1.png  (1920x1080 — tela de fundo na XMB e splash screen)
 */

import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const SCE_SYS_DIR = path.join(__dirname, 'sce_sys');

const CRC_TABLE = new Uint32Array(256);
for (let n = 0; n < 256; n++) {
    let c = n;
    for (let k = 0; k < 8; k++) {
        c = (c & 1) ? (0xEDB88320 ^ (c >>> 1)) : (c >>> 1);
    }
    CRC_TABLE[n] = c >>> 0;
}

function crc32(buf) {
    let c = 0xFFFFFFFF;
    for (let i = 0; i < buf.length; i++) {
        c = CRC_TABLE[(c ^ buf[i]) & 0xFF] ^ (c >>> 8);
    }
    return (c ^ 0xFFFFFFFF) >>> 0;
}

function pngChunk(type, data) {
    const len = Buffer.alloc(4);
    len.writeUInt32BE(data.length, 0);
    const typeBuf = Buffer.from(type, 'ascii');
    const crcBuf = Buffer.alloc(4);
    crcBuf.writeUInt32BE(crc32(Buffer.concat([typeBuf, data])), 0);
    return Buffer.concat([len, typeBuf, data, crcBuf]);
}

function encodePngRgb(width, height, raw) {
    const ihdr = Buffer.alloc(13);
    ihdr.writeUInt32BE(width, 0);
    ihdr.writeUInt32BE(height, 4);
    ihdr[8] = 8; // bit depth 8
    ihdr[9] = 2; // RGB (24-bit — padrao recomendado pela Sony PS4 para icon0/pic0/pic1)
    ihdr[10] = 0;
    ihdr[11] = 0;
    ihdr[12] = 0;

    const idat = zlib.deflateSync(raw, { level: 9 });
    const sig = Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]);
    return Buffer.concat([
        sig,
        pngChunk('IHDR', ihdr),
        pngChunk('IDAT', idat),
        pngChunk('IEND', Buffer.alloc(0))
    ]);
}

function pointInTri(px, py, x1, y1, x2, y2, x3, y3) {
    const d1 = (px - x2) * (y1 - y2) - (x1 - x2) * (py - y2);
    const d2 = (px - x3) * (y2 - y3) - (x2 - x3) * (py - y3);
    const d3 = (px - x1) * (y3 - y1) - (x3 - x1) * (py - y1);
    const hasNeg = (d1 < 0) || (d2 < 0) || (d3 < 0);
    const hasPos = (d1 > 0) || (d2 > 0) || (d3 > 0);
    return !(hasNeg && hasPos);
}

function renderPs4Icon(size) {
    const stride = size * 3 + 1;
    const raw = Buffer.alloc(size * stride);
    const cx = (size - 1) / 2;
    const cy = (size - 1) / 2;

    const tx1 = size * 0.415, ty1 = size * 0.305;
    const tx2 = size * 0.415, ty2 = size * 0.695;
    const tx3 = size * 0.725, ty3 = size * 0.500;

    for (let y = 0; y < size; y++) {
        const row = y * stride;
        raw[row] = 0;
        for (let x = 0; x < size; x++) {
            // Fundo PlayStation Blue profundo (#040B1C -> #003791 -> #0070D1)
            const t = (x + y) / (size * 2);
            const dist = Math.hypot(x - cx, y - cy);
            const glow = Math.max(0, 1 - dist / (size * 0.55));

            let r = 4 + t * 8 + glow * 10;
            let g = 14 + t * 52 + glow * 45;
            let b = 42 + t * 145 + glow * 70;

            // Anel luminoso PlayStation Cyan/Blue
            if (dist >= size * 0.345 && dist <= size * 0.388) {
                const rt = Math.min(1, Math.max(0, y / size));
                r = 0 + rt * 56;
                g = 158 + rt * 60;
                b = 255;
            } else if (dist < size * 0.345) {
                // Disco central escuro
                r = 7;
                g = 15;
                b = 34;

                // Barras de equalizador sutis abaixo do play
                if (pointInTri(x, y, tx1, ty1, tx2, ty2, tx3, ty3)) {
                    const pt = Math.min(1, Math.max(0, (y - ty1) / (ty2 - ty1)));
                    r = 56 + pt * (52 - 56);
                    g = 189 + pt * (232 - 189);
                    b = 255 + pt * (200 - 255);
                }
            } else if (dist >= size * 0.425 && dist <= size * 0.436) {
                // Anel externo sutil
                r = 24;
                g = 112;
                b = 212;
            }

            const idx = row + 1 + x * 3;
            raw[idx] = Math.min(255, Math.max(0, Math.round(r)));
            raw[idx + 1] = Math.min(255, Math.max(0, Math.round(g)));
            raw[idx + 2] = Math.min(255, Math.max(0, Math.round(b)));
        }
    }
    return encodePngRgb(size, size, raw);
}

function renderPs4Backdrop(width, height) {
    const stride = width * 3 + 1;
    const raw = Buffer.alloc(height * stride);
    const cx = width * 0.50;
    const cy = height * 0.46;
    const discR = height * 0.165;
    const ringOuter = height * 0.195;

    const tx1 = cx - discR * 0.34, ty1 = cy - discR * 0.48;
    const tx2 = cx - discR * 0.34, ty2 = cy + discR * 0.48;
    const tx3 = cx + discR * 0.56, ty3 = cy;

    for (let y = 0; y < height; y++) {
        const row = y * stride;
        raw[row] = 0;
        const yn = y / height;
        // Ondas suaves horizontais inspiradas na XMB do PlayStation 4
        const waveY = height * 0.68 + Math.sin(yn * Math.PI) * 18;
        for (let x = 0; x < width; x++) {
            const xn = x / width;
            const dx = x - cx;
            const dy = y - cy;
            const dist = Math.hypot(dx, dy);

            const radial = Math.max(0, 1 - dist / (width * 0.58));
            const w1 = Math.sin(xn * 6.28318 * 1.4 + 0.5) * 44;
            const waveDist = Math.abs(y - (waveY + w1));
            const waveGlow = waveDist < 90 ? (1 - waveDist / 90) * 0.32 : 0;

            let r = 3 + xn * 6 + radial * 10 + waveGlow * 18;
            let g = 10 + yn * 24 + radial * 54 + waveGlow * 120;
            let b = 30 + (1 - yn) * 58 + radial * 145 + waveGlow * 220;

            if (dist <= ringOuter && dist >= discR) {
                r = 16;
                g = 178;
                b = 255;
            } else if (dist < discR) {
                r = 6;
                g = 14;
                b = 32;
                if (pointInTri(x, y, tx1, ty1, tx2, ty2, tx3, ty3)) {
                    const pt = Math.min(1, Math.max(0, (y - ty1) / (ty2 - ty1)));
                    r = 56 + pt * (52 - 56);
                    g = 189 + pt * (232 - 189);
                    b = 255 + pt * (200 - 255);
                }
            }

            const idx = row + 1 + x * 3;
            raw[idx] = Math.min(255, Math.max(0, Math.round(r)));
            raw[idx + 1] = Math.min(255, Math.max(0, Math.round(g)));
            raw[idx + 2] = Math.min(255, Math.max(0, Math.round(b)));
        }
    }
    return encodePngRgb(width, height, raw);
}

fs.mkdirSync(SCE_SYS_DIR, { recursive: true });

const iconPng = renderPs4Icon(512);
fs.writeFileSync(path.join(SCE_SYS_DIR, 'icon0.png'), iconPng);

const backdropPng = renderPs4Backdrop(1920, 1080);
fs.writeFileSync(path.join(SCE_SYS_DIR, 'pic0.png'), backdropPng);
fs.writeFileSync(path.join(SCE_SYS_DIR, 'pic1.png'), backdropPng);

console.log(
    `Assets PS4 gerados em ps4/sce_sys/ (icon0.png ${(iconPng.length / 1024).toFixed(1)} KB, pic0/pic1.png ${(backdropPng.length / 1024).toFixed(1)} KB)`
);
