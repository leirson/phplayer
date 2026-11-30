#!/usr/bin/env node
/**
 * PHPlayer Samsung Tizen TV — Gerador zero-dependências de ícone 512x512 e pacote phplayertizen.wgt
 * Uso: node samsung-tizen/pack-wgt.mjs
 *
 * Gera um pacote W3C Widget (.wgt = arquivo ZIP padrão) na raiz do projeto (../phplayertizen.wgt)
 * pronto para importação no Tizen Studio, assinatura com certificado Samsung Developer e instalação via SDB/USB.
 */
import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const APP_DIR = __dirname;
const ROOT_DIR = path.resolve(APP_DIR, '..');
const OUT_WGT = path.join(ROOT_DIR, 'phplayertizen.wgt');

/* ==================== CRC32 (PNG + ZIP) ==================== */
const CRC_TABLE = new Uint32Array(256);
for (let n = 0; n < 256; n++) {
    let c = n;
    for (let k = 0; k < 8; k++) {
        c = (c & 1) ? (0xedb88320 ^ (c >>> 1)) : (c >>> 1);
    }
    CRC_TABLE[n] = c >>> 0;
}

function crc32(buf) {
    let c = 0xffffffff;
    for (let i = 0; i < buf.length; i++) {
        c = CRC_TABLE[(c ^ buf[i]) & 0xff] ^ (c >>> 8);
    }
    return (c ^ 0xffffffff) >>> 0;
}

/* ==================== GERADOR PNG 512x512 (ÍCONE TIZEN) ==================== */
function makePngChunk(type, data) {
    const typeBuf = Buffer.from(type, 'ascii');
    const lenBuf = Buffer.alloc(4);
    lenBuf.writeUInt32BE(data.length, 0);
    const crcBuf = Buffer.alloc(4);
    crcBuf.writeUInt32BE(crc32(Buffer.concat([typeBuf, data])), 0);
    return Buffer.concat([lenBuf, typeBuf, data, crcBuf]);
}

function createIconPng(size) {
    const raw = Buffer.alloc((size * 4 + 1) * size);
    const cx = size / 2;
    const cy = size / 2;
    const cornerR = size * 0.18;

    for (let y = 0; y < size; y++) {
        const rowOff = y * (size * 4 + 1);
        raw[rowOff] = 0;
        for (let x = 0; x < size; x++) {
            const p = rowOff + 1 + x * 4;
            const nx = x / size;
            const ny = y / size;

            // Fundo gradiente azul-marinho -> ciano -> esmeralda (identidade PHPlayer TV)
            const t = (nx * 0.55 + ny * 0.45);
            let r = Math.round(10 + t * 14);
            let g = Math.round(24 + t * 124);
            let b = Math.round(54 + t * 165);
            let a = 255;

            // Cantos arredondados suaves (anti-aliased)
            const dx = Math.max(0, cornerR - x, x - (size - 1 - cornerR));
            const dy = Math.max(0, cornerR - y, y - (size - 1 - cornerR));
            const cornerDist = Math.hypot(dx, dy);
            if (cornerDist > cornerR) {
                a = 0;
            } else if (cornerDist > cornerR - 1.5) {
                a = Math.round(255 * (cornerR - cornerDist) / 1.5);
            }

            if (a > 0) {
                // Anel luminoso interno
                const distC = Math.hypot(x - cx, y - cy);
                const ringOuter = size * 0.36;
                const ringInner = size * 0.315;
                if (distC <= ringOuter && distC >= ringInner) {
                    r = 56; g = 189; b = 248;
                } else if (distC < ringInner) {
                    // Disco central escuro elegante
                    r = Math.round(10 + ny * 10);
                    g = Math.round(19 + ny * 18);
                    b = Math.round(38 + ny * 26);
                }

                // Triângulo Play central branco nítido
                const px = (x - cx) / size;
                const py = (y - cy) / size;
                if (px >= -0.10 && px <= 0.16) {
                    const maxY = (0.16 - px) * 0.65;
                    if (Math.abs(py) <= maxY) {
                        r = 248; g = 250; b = 252;
                    }
                }
            }

            raw[p] = r;
            raw[p + 1] = g;
            raw[p + 2] = b;
            raw[p + 3] = a;
        }
    }

    const sig = Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]);
    const ihdr = Buffer.alloc(13);
    ihdr.writeUInt32BE(size, 0);
    ihdr.writeUInt32BE(size, 4);
    ihdr[8] = 8; // bit depth
    ihdr[9] = 6; // RGBA
    ihdr[10] = 0;
    ihdr[11] = 0;
    ihdr[12] = 0;
    const idat = zlib.deflateSync(raw, { level: 9 });

    return Buffer.concat([
        sig,
        makePngChunk('IHDR', ihdr),
        makePngChunk('IDAT', idat),
        makePngChunk('IEND', Buffer.alloc(0))
    ]);
}

function ensureIcons() {
    const iconPath = path.join(APP_DIR, 'icon.png');
    if (!fs.existsSync(iconPath)) {
        fs.writeFileSync(iconPath, createIconPng(512));
    }
}

/* ==================== EMPACOTADOR ZIP / WGT ==================== */
function dosDateTime(date) {
    const dt = date || new Date();
    const dosTime = ((dt.getHours() & 0x1f) << 11) | ((dt.getMinutes() & 0x3f) << 5) | ((dt.getSeconds() >> 1) & 0x1f);
    const dosDate = (((Math.max(1980, dt.getFullYear()) - 1980) & 0x7f) << 9) | (((dt.getMonth() + 1) & 0x0f) << 5) | (dt.getDate() & 0x1f);
    return { dosTime, dosDate };
}

function createZipBuffer(entries) {
    const localParts = [];
    const centralParts = [];
    let offset = 0;
    const { dosTime, dosDate } = dosDateTime(new Date());

    for (const entry of entries) {
        const nameBuf = Buffer.from(entry.name.replace(/\\/g, '/'), 'utf8');
        const uncompressed = entry.data;
        const compressed = zlib.deflateRawSync(uncompressed, { level: 9 });
        const useDeflate = compressed.length < uncompressed.length;
        const payload = useDeflate ? compressed : uncompressed;
        const method = useDeflate ? 8 : 0;
        const crc = crc32(uncompressed);

        // Local file header (30 bytes)
        const localHdr = Buffer.alloc(30);
        localHdr.writeUInt32LE(0x04034b50, 0);
        localHdr.writeUInt16LE(20, 4);
        localHdr.writeUInt16LE(0x0800, 6); // UTF-8 filename flag
        localHdr.writeUInt16LE(method, 8);
        localHdr.writeUInt16LE(dosTime, 10);
        localHdr.writeUInt16LE(dosDate, 12);
        localHdr.writeUInt32LE(crc, 14);
        localHdr.writeUInt32LE(payload.length, 18);
        localHdr.writeUInt32LE(uncompressed.length, 22);
        localHdr.writeUInt16LE(nameBuf.length, 26);
        localHdr.writeUInt16LE(0, 28);

        localParts.push(localHdr, nameBuf, payload);

        // Central directory file header (46 bytes)
        const centralHdr = Buffer.alloc(46);
        centralHdr.writeUInt32LE(0x02014b50, 0);
        centralHdr.writeUInt16LE(20, 4);
        centralHdr.writeUInt16LE(20, 6);
        centralHdr.writeUInt16LE(0x0800, 8);
        centralHdr.writeUInt16LE(method, 10);
        centralHdr.writeUInt16LE(dosTime, 12);
        centralHdr.writeUInt16LE(dosDate, 14);
        centralHdr.writeUInt32LE(crc, 16);
        centralHdr.writeUInt32LE(payload.length, 20);
        centralHdr.writeUInt32LE(uncompressed.length, 24);
        centralHdr.writeUInt16LE(nameBuf.length, 28);
        centralHdr.writeUInt16LE(0, 30);
        centralHdr.writeUInt16LE(0, 32);
        centralHdr.writeUInt16LE(0, 34);
        centralHdr.writeUInt16LE(0, 36);
        centralHdr.writeUInt32LE(0, 38);
        centralHdr.writeUInt32LE(offset, 42);

        centralParts.push(centralHdr, nameBuf);
        offset += localHdr.length + nameBuf.length + payload.length;
    }

    const centralDir = Buffer.concat(centralParts);
    const eocd = Buffer.alloc(22);
    eocd.writeUInt32LE(0x06054b50, 0);
    eocd.writeUInt16LE(0, 4);
    eocd.writeUInt16LE(0, 6);
    eocd.writeUInt16LE(entries.length, 8);
    eocd.writeUInt16LE(entries.length, 10);
    eocd.writeUInt32LE(centralDir.length, 12);
    eocd.writeUInt32LE(offset, 16);
    eocd.writeUInt16LE(0, 20);

    return Buffer.concat([...localParts, centralDir, eocd]);
}

function collectFiles(dir, relPrefix = '') {
    const excludedNames = new Set([
        'pack-wgt.mjs',
        'package.json',
        'README_SAMSUNG_TIZEN.md',
        '.project',
        '.tproject',
        '.DS_Store',
        '.gitkeep'
    ]);
    const out = [];
    const items = fs.readdirSync(dir, { withFileTypes: true }).sort((a, b) => a.name.localeCompare(b.name));
    for (const item of items) {
        if (excludedNames.has(item.name) || item.name.endsWith('.wgt') || item.name.endsWith('.zip')) continue;
        const full = path.join(dir, item.name);
        const rel = relPrefix ? `${relPrefix}/${item.name}` : item.name;
        if (item.isDirectory()) {
            out.push(...collectFiles(full, rel));
        } else if (item.isFile()) {
            out.push({ name: rel, data: fs.readFileSync(full) });
        }
    }
    return out;
}

function readVersionFromConfigXml() {
    try {
        const xml = fs.readFileSync(path.join(APP_DIR, 'config.xml'), 'utf8');
        const m = xml.match(/<widget[^>]*\bversion=["']([0-9]+(?:\.[0-9]+)*)["']/i);
        return m ? m[1] : '2.0.0';
    } catch {
        return '2.0.0';
    }
}

function main() {
    ensureIcons();
    const version = readVersionFromConfigXml();
    const entries = collectFiles(APP_DIR);
    const wgtBuf = createZipBuffer(entries);
    fs.writeFileSync(OUT_WGT, wgtBuf);
    const kb = (wgtBuf.length / 1024).toFixed(1);
    console.log(`Samsung Tizen WGT gerado com sucesso: ${OUT_WGT} (${kb} KB, ${entries.length} arquivos, v${version})`);
}

main();
