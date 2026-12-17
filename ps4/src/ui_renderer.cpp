#include "ui_renderer.hpp"
#include "http_client.hpp"

#include <algorithm>
#include <cmath>
#include <cstdio>
#include <cstring>

#include <SDL2/SDL.h>
#include <orbis/libkernel.h>

#define STB_IMAGE_IMPLEMENTATION
#define STBI_NO_STDIO
#define STBI_ONLY_JPEG
#define STBI_ONLY_PNG
#define STBI_ONLY_BMP
#define STBI_ONLY_GIF
#include "third_party/stb_image.h"

#define STB_TRUETYPE_IMPLEMENTATION
#include "third_party/stb_truetype.h"

namespace phui {

namespace {

inline uint32_t nextUtf8Codepoint(const std::string& s, size_t& i) {
    if (i >= s.size()) return 0;
    unsigned char c0 = static_cast<unsigned char>(s[i++]);
    if (c0 < 0x80) return c0;
    if ((c0 & 0xE0) == 0xC0 && i < s.size()) {
        unsigned char c1 = static_cast<unsigned char>(s[i++]);
        return ((c0 & 0x1Fu) << 6) | (c1 & 0x3Fu);
    }
    if ((c0 & 0xF0) == 0xE0 && i + 1 < s.size()) {
        unsigned char c1 = static_cast<unsigned char>(s[i++]);
        unsigned char c2 = static_cast<unsigned char>(s[i++]);
        return ((c0 & 0x0Fu) << 12) | ((c1 & 0x3Fu) << 6) | (c2 & 0x3Fu);
    }
    if ((c0 & 0xF8) == 0xF0 && i + 2 < s.size()) {
        unsigned char c1 = static_cast<unsigned char>(s[i++]);
        unsigned char c2 = static_cast<unsigned char>(s[i++]);
        unsigned char c3 = static_cast<unsigned char>(s[i++]);
        return ((c0 & 0x07u) << 18) | ((c1 & 0x3Fu) << 12) | ((c2 & 0x3Fu) << 6) | (c3 & 0x3Fu);
    }
    return '?';
}

bool readFileAll(const std::string& path, std::vector<uint8_t>& out) {
    out.clear();
    FILE* f = std::fopen(path.c_str(), "rb");
    if (!f) return false;
    std::fseek(f, 0, SEEK_END);
    long sz = std::ftell(f);
    if (sz <= 0 || sz > 16 * 1024 * 1024) {
        std::fclose(f);
        return false;
    }
    std::fseek(f, 0, SEEK_SET);
    out.resize(static_cast<size_t>(sz));
    size_t n = std::fread(out.data(), 1, static_cast<size_t>(sz), f);
    std::fclose(f);
    return n == static_cast<size_t>(sz);
}

inline bool insideRoundRect(int lx, int ly, int w, int h, int r) {
    if (r <= 0) return true;
    int rx = 0, ry = 0;
    if (lx < r) rx = r - lx;
    else if (lx >= w - r) rx = lx - (w - r - 1);
    if (ly < r) ry = r - ly;
    else if (ly >= h - r) ry = ly - (h - r - 1);
    if (rx == 0 || ry == 0) return true;
    return (rx * rx + ry * ry) <= (r * r);
}

} // namespace

struct UiRenderer::Glyph {
    int w = 0;
    int h = 0;
    int xoff = 0;
    int yoff = 0;
    int advance = 0;
    std::vector<uint8_t> alpha;
};

struct UiRenderer::FontBank {
    std::vector<uint8_t> ttfData;
    stbtt_fontinfo info{};
    bool valid = false;
    int ascent = 0;
    int descent = 0;
    int lineGap = 0;
    std::unordered_map<uint64_t, Glyph> cache;

    bool load(const std::string& path) {
        if (!readFileAll(path, ttfData)) return false;
        int offset = stbtt_GetFontOffsetForIndex(ttfData.data(), 0);
        if (offset < 0) return false;
        if (!stbtt_InitFont(&info, ttfData.data(), offset)) return false;
        stbtt_GetFontVMetrics(&info, &ascent, &descent, &lineGap);
        valid = true;
        return true;
    }

    const Glyph* get(int sizePx, uint32_t cp) {
        if (!valid) return nullptr;
        uint64_t key = (static_cast<uint64_t>(sizePx) << 32) | cp;
        auto it = cache.find(key);
        if (it != cache.end()) return &it->second;

        // Evita crescimento infinito de cache de glifos
        if (cache.size() > 4096) {
            cache.clear();
        }

        float scale = stbtt_ScaleForPixelHeight(&info, static_cast<float>(sizePx));
        int glyphIdx = stbtt_FindGlyphIndex(&info, static_cast<int>(cp));
        if (glyphIdx == 0 && cp != ' ') {
            glyphIdx = stbtt_FindGlyphIndex(&info, '?');
        }

        int adv = 0, lsb = 0;
        stbtt_GetGlyphHMetrics(&info, glyphIdx, &adv, &lsb);

        int x0 = 0, y0 = 0, x1 = 0, y1 = 0;
        stbtt_GetGlyphBitmapBox(&info, glyphIdx, scale, scale, &x0, &y0, &x1, &y1);

        Glyph g;
        g.w = std::max(0, x1 - x0);
        g.h = std::max(0, y1 - y0);
        g.xoff = x0;
        g.yoff = y0 + static_cast<int>(std::round(ascent * scale));
        g.advance = static_cast<int>(std::round(adv * scale));

        if (g.w > 0 && g.h > 0) {
            g.alpha.resize(static_cast<size_t>(g.w * g.h), 0);
            stbtt_MakeGlyphBitmap(&info, g.alpha.data(), g.w, g.h, g.w, scale, scale, glyphIdx);
        }

        auto res = cache.emplace(key, std::move(g));
        return &res.first->second;
    }
};

UiRenderer::UiRenderer() = default;

UiRenderer::~UiRenderer() {
    shutdown();
}

bool UiRenderer::init(const std::string& regularFontPath, const std::string& boldFontPath) {
    if (SDL_Init(SDL_INIT_VIDEO) != 0) {
        return false;
    }

    window_ = SDL_CreateWindow("PHPlayer", SDL_WINDOWPOS_UNDEFINED, SDL_WINDOWPOS_UNDEFINED, kScreenW, kScreenH, 0);
    if (!window_) {
        SDL_Quit();
        return false;
    }

    surface_ = SDL_GetWindowSurface(window_);
    if (!surface_) {
        SDL_DestroyWindow(window_);
        window_ = nullptr;
        SDL_Quit();
        return false;
    }

    pixels_ = static_cast<uint32_t*>(surface_->pixels);
    pitchPixels_ = surface_->pitch / 4;

    // Detecta exatamente o layout de canais da superfície SDL2 no PS4
    // (OpenOrbis SDL2 usa SDL_PIXELFORMAT_BGR888: Rshift=0, Gshift=8, Bshift=16)
    if (surface_->format) {
        rShift_ = surface_->format->Rshift;
        gShift_ = surface_->format->Gshift;
        bShift_ = surface_->format->Bshift;
        if (surface_->format->Amask != 0) {
            aOpaque_ = surface_->format->Amask;
        } else {
            uint32_t used = surface_->format->Rmask | surface_->format->Gmask | surface_->format->Bmask;
            aOpaque_ = ~used;
        }
    }

    regularFont_ = std::make_unique<FontBank>();
    regularFont_->load(regularFontPath);

    boldFont_ = std::make_unique<FontBank>();
    if (!boldFont_->load(boldFontPath)) {
        boldFont_->load(regularFontPath);
    }

    // Pré-renderiza o gradiente escuro neutro/PlayStation em cache (cópia instantânea a cada frame!)
    bgCache_.resize(static_cast<size_t>(kScreenW * kScreenH));
    for (int y = 0; y < kScreenH; ++y) {
        float yn = static_cast<float>(y) / static_cast<float>(kScreenH);
        for (int x = 0; x < kScreenW; ++x) {
            float xn = static_cast<float>(x) / static_cast<float>(kScreenW);
            float dx = (xn - 0.72f) * 1.4f;
            float dy = (yn - 0.18f) * 1.1f;
            float glow = std::max(0.0f, 1.0f - sqrtf(dx * dx + dy * dy));
            uint8_t r = static_cast<uint8_t>(std::min(255, static_cast<int>(5 + xn * 5 + glow * 10)));
            uint8_t g = static_cast<uint8_t>(std::min(255, static_cast<int>(10 + yn * 12 + glow * 34)));
            uint8_t b = static_cast<uint8_t>(std::min(255, static_cast<int>(24 + (1.0f - yn) * 26 + glow * 82)));
            bgCache_[static_cast<size_t>(y * kScreenW + x)] = packRgba(r, g, b);
        }
    }

    coverQuit_.store(false);
    coverThread_ = std::thread(&UiRenderer::coverWorkerLoop, this);
    return true;
}

void UiRenderer::shutdown() {
    coverQuit_.store(true);
    if (coverThread_.joinable()) {
        coverThread_.join();
    }
    regularFont_.reset();
    boldFont_.reset();
    if (window_) {
        SDL_DestroyWindow(window_);
        window_ = nullptr;
        surface_ = nullptr;
        pixels_ = nullptr;
        SDL_Quit();
    }
}

void UiRenderer::beginFrame() {
    if (!surface_) return;
    if (SDL_MUSTLOCK(surface_)) SDL_LockSurface(surface_);
    pixels_ = static_cast<uint32_t*>(surface_->pixels);
    pitchPixels_ = surface_->pitch / 4;
}

void UiRenderer::endFrame() {
    if (!surface_ || !window_) return;
    if (SDL_MUSTLOCK(surface_)) SDL_UnlockSurface(surface_);
    SDL_UpdateWindowSurface(window_);
}

void UiRenderer::clearGradientBg() {
    if (!pixels_ || bgCache_.empty()) return;
    if (pitchPixels_ == kScreenW) {
        std::memcpy(pixels_, bgCache_.data(), bgCache_.size() * sizeof(uint32_t));
    } else {
        for (int y = 0; y < kScreenH; ++y) {
            std::memcpy(pixels_ + y * pitchPixels_, bgCache_.data() + y * kScreenW, kScreenW * sizeof(uint32_t));
        }
    }
}

void UiRenderer::fillRect(int x, int y, int w, int h, Color c) {
    if (!pixels_ || w <= 0 || h <= 0 || c.a == 0) return;
    int x0 = std::max(0, x);
    int y0 = std::max(0, y);
    int x1 = std::min(kScreenW, x + w);
    int y1 = std::min(kScreenH, y + h);
    if (x0 >= x1 || y0 >= y1) return;

    if (c.a == 255) {
        uint32_t col = packRgba(c.r, c.g, c.b);
        for (int py = y0; py < y1; ++py) {
            uint32_t* row = pixels_ + py * pitchPixels_;
            for (int px = x0; px < x1; ++px) {
                row[px] = col;
            }
        }
    } else {
        for (int py = y0; py < y1; ++py) {
            uint32_t* row = pixels_ + py * pitchPixels_;
            for (int px = x0; px < x1; ++px) {
                row[px] = blendPixel(row[px], c.r, c.g, c.b, c.a);
            }
        }
    }
}

void UiRenderer::fillRoundRect(int x, int y, int w, int h, int radius, Color c) {
    if (!pixels_ || w <= 0 || h <= 0 || c.a == 0) return;
    int r = std::min(radius, std::min(w / 2, h / 2));
    if (r <= 1) {
        fillRect(x, y, w, h, c);
        return;
    }

    int x0 = std::max(0, x);
    int y0 = std::max(0, y);
    int x1 = std::min(kScreenW, x + w);
    int y1 = std::min(kScreenH, y + h);
    if (x0 >= x1 || y0 >= y1) return;

    uint32_t solid = packRgba(c.r, c.g, c.b);
    for (int py = y0; py < y1; ++py) {
        int ly = py - y;
        uint32_t* row = pixels_ + py * pitchPixels_;
        bool inCornerY = (ly < r || ly >= h - r);
        if (!inCornerY) {
            if (c.a == 255) {
                for (int px = x0; px < x1; ++px) row[px] = solid;
            } else {
                for (int px = x0; px < x1; ++px) row[px] = blendPixel(row[px], c.r, c.g, c.b, c.a);
            }
        } else {
            for (int px = x0; px < x1; ++px) {
                if (insideRoundRect(px - x, ly, w, h, r)) {
                    row[px] = (c.a == 255) ? solid : blendPixel(row[px], c.r, c.g, c.b, c.a);
                }
            }
        }
    }
}

void UiRenderer::drawRoundRectBorder(int x, int y, int w, int h, int radius, int thickness, Color c) {
    if (!pixels_ || w <= 0 || h <= 0 || thickness <= 0 || c.a == 0) return;
    int r = std::min(radius, std::min(w / 2, h / 2));
    int innerR = std::max(0, r - thickness);
    int x0 = std::max(0, x);
    int y0 = std::max(0, y);
    int x1 = std::min(kScreenW, x + w);
    int y1 = std::min(kScreenH, y + h);
    if (x0 >= x1 || y0 >= y1) return;

    for (int py = y0; py < y1; ++py) {
        int ly = py - y;
        uint32_t* row = pixels_ + py * pitchPixels_;
        bool topBottomBand = (ly < thickness || ly >= h - thickness);
        for (int px = x0; px < x1; ++px) {
            int lx = px - x;
            if (!topBottomBand && lx >= thickness && lx < w - thickness && ly >= r && ly < h - r) {
                px = std::min(x1, x + w - thickness) - 1;
                continue;
            }
            if (!insideRoundRect(lx, ly, w, h, r)) continue;
            bool insideInner = (lx >= thickness && lx < w - thickness &&
                                ly >= thickness && ly < h - thickness &&
                                insideRoundRect(lx - thickness, ly - thickness, w - 2 * thickness, h - 2 * thickness, innerR));
            if (!insideInner) {
                row[px] = blendPixel(row[px], c.r, c.g, c.b, c.a);
            }
        }
    }
}

void UiRenderer::fillCircle(int cx, int cy, int r, Color c) {
    if (!pixels_ || r <= 0 || c.a == 0) return;
    int x0 = std::max(0, cx - r);
    int y0 = std::max(0, cy - r);
    int x1 = std::min(kScreenW, cx + r + 1);
    int y1 = std::min(kScreenH, cy + r + 1);
    int r2 = r * r;
    for (int py = y0; py < y1; ++py) {
        int dy = py - cy;
        uint32_t* row = pixels_ + py * pitchPixels_;
        for (int px = x0; px < x1; ++px) {
            int dx = px - cx;
            if (dx * dx + dy * dy <= r2) {
                row[px] = blendPixel(row[px], c.r, c.g, c.b, c.a);
            }
        }
    }
}

void UiRenderer::drawPlayTriangle(int cx, int cy, int size, Color c) {
    if (!pixels_ || size <= 2) return;
    int halfH = size / 2;
    int leftX = cx - size / 3;
    int rightX = cx + (size * 2) / 3;
    int width = std::max(1, rightX - leftX);
    for (int dy = -halfH; dy <= halfH; ++dy) {
        float frac = 1.0f - (static_cast<float>(std::abs(dy)) / static_cast<float>(halfH + 1));
        int span = static_cast<int>(width * frac);
        fillRect(leftX, cy + dy, span, 1, c);
    }
}

void UiRenderer::drawPauseBars(int cx, int cy, int size, Color c) {
    int barW = std::max(4, size / 4);
    int gap = std::max(4, size / 4);
    int h = size;
    fillRoundRect(cx - gap / 2 - barW, cy - h / 2, barW, h, 2, c);
    fillRoundRect(cx + gap / 2, cy - h / 2, barW, h, 2, c);
}

const UiRenderer::Glyph* UiRenderer::getGlyph(bool bold, int sizePx, uint32_t cp) {
    FontBank* bank = bold ? boldFont_.get() : regularFont_.get();
    if (!bank || !bank->valid) bank = regularFont_.get();
    if (!bank || !bank->valid) return nullptr;
    return bank->get(sizePx, cp);
}

int UiRenderer::measureText(const std::string& utf8, int sizePx, bool bold) {
    int width = 0;
    size_t i = 0;
    while (i < utf8.size()) {
        uint32_t cp = nextUtf8Codepoint(utf8, i);
        if (cp == 0) break;
        const Glyph* g = getGlyph(bold, sizePx, cp);
        if (g) width += g->advance;
    }
    return width;
}

int UiRenderer::drawText(int x, int y, const std::string& utf8, int sizePx, bool bold, Color c, int maxWidth) {
    if (!pixels_ || utf8.empty() || c.a == 0) return 0;

    std::string toDraw = utf8;
    if (maxWidth > 0 && measureText(toDraw, sizePx, bold) > maxWidth) {
        int dotsW = measureText("...", sizePx, bold);
        int limit = std::max(0, maxWidth - dotsW);
        std::string cut;
        int curW = 0;
        size_t i = 0;
        while (i < utf8.size()) {
            size_t prev = i;
            uint32_t cp = nextUtf8Codepoint(utf8, i);
            const Glyph* g = getGlyph(bold, sizePx, cp);
            int adv = g ? g->advance : 0;
            if (curW + adv > limit) break;
            curW += adv;
            cut.append(utf8, prev, i - prev);
        }
        toDraw = cut + "...";
    }

    int penX = x;
    size_t i = 0;
    while (i < toDraw.size()) {
        uint32_t cp = nextUtf8Codepoint(toDraw, i);
        if (cp == 0) break;
        const Glyph* g = getGlyph(bold, sizePx, cp);
        if (!g) continue;

        if (g->w > 0 && g->h > 0 && !g->alpha.empty()) {
            int gx0 = penX + g->xoff;
            int gy0 = y + g->yoff;
            for (int sy = 0; sy < g->h; ++sy) {
                int py = gy0 + sy;
                if (py < 0 || py >= kScreenH) continue;
                uint32_t* row = pixels_ + py * pitchPixels_;
                const uint8_t* srcRow = g->alpha.data() + sy * g->w;
                for (int sx = 0; sx < g->w; ++sx) {
                    int px = gx0 + sx;
                    if (px < 0 || px >= kScreenW) continue;
                    uint8_t a = srcRow[sx];
                    if (a == 0) continue;
                    uint8_t effA = static_cast<uint8_t>((static_cast<uint32_t>(a) * c.a) / 255u);
                    row[px] = blendPixel(row[px], c.r, c.g, c.b, effA);
                }
            }
        }
        penX += g->advance;
    }
    return penX - x;
}

void UiRenderer::drawTextCentered(int cx, int y, const std::string& utf8, int sizePx, bool bold, Color c, int maxWidth) {
    int w = measureText(utf8, sizePx, bold);
    if (maxWidth > 0 && w > maxWidth) w = maxWidth;
    drawText(cx - w / 2, y, utf8, sizePx, bold, c, maxWidth);
}

void UiRenderer::drawWrappedText(int x, int y, int maxWidth, int maxHeight, const std::string& utf8, int sizePx, bool bold, Color c, int lineHeight) {
    int curY = y;
    size_t pos = 0;
    while (pos < utf8.size() && (curY + lineHeight) <= (y + maxHeight)) {
        size_t nl = utf8.find('\n', pos);
        std::string para = (nl == std::string::npos) ? utf8.substr(pos) : utf8.substr(pos, nl - pos);
        if (!para.empty() && para.back() == '\r') para.pop_back();

        if (para.empty()) {
            curY += lineHeight / 2;
        } else {
            size_t start = 0;
            while (start < para.size() && (curY + lineHeight) <= (y + maxHeight)) {
                std::string line;
                size_t scan = start;
                size_t lastSpace = std::string::npos;
                while (scan < para.size()) {
                    size_t nextSp = para.find(' ', scan);
                    size_t endWord = (nextSp == std::string::npos) ? para.size() : nextSp;
                    std::string cand = line.empty() ? para.substr(scan, endWord - scan) : (line + " " + para.substr(scan, endWord - scan));
                    if (measureText(cand, sizePx, bold) > maxWidth && !line.empty()) {
                        break;
                    }
                    line = cand;
                    lastSpace = endWord;
                    scan = (nextSp == std::string::npos) ? para.size() : (nextSp + 1);
                    if (nextSp == std::string::npos) break;
                }
                drawText(x, curY, line, sizePx, bold, c, maxWidth);
                curY += lineHeight;
                if (lastSpace == std::string::npos || lastSpace >= para.size()) break;
                start = lastSpace + 1;
            }
        }
        if (nl == std::string::npos) break;
        pos = nl + 1;
    }
}

void UiRenderer::requestCover(const std::string& url) {
    if (url.empty()) return;
    std::lock_guard<std::mutex> lock(coverMutex_);
    if (coverCache_.count(url) || coverFailed_.count(url) || coverQueuedSet_.count(url)) {
        return;
    }
    if (coverQueue_.size() >= 48) {
        std::string dropped = coverQueue_.front();
        coverQueue_.pop_front();
        coverQueuedSet_.erase(dropped);
    }
    coverQueue_.push_back(url);
    coverQueuedSet_.insert(url);
}

void UiRenderer::coverWorkerLoop() {
    while (!coverQuit_.load()) {
        std::string url;
        {
            std::lock_guard<std::mutex> lock(coverMutex_);
            if (!coverQueue_.empty()) {
                // LIFO: prioriza as capas atualmente visíveis na tela ao rolar listas/grades
                url = coverQueue_.back();
                coverQueue_.pop_back();
                coverQueuedSet_.erase(url);
            }
        }
        if (url.empty()) {
            sceKernelUsleep(30000);
            continue;
        }

        std::vector<uint8_t> rawBytes;
        auto res = phnet::HttpClient::getBytes(url, rawBytes, 8 * 1024 * 1024);
        if (!res.ok() || rawBytes.empty()) {
            std::lock_guard<std::mutex> lock(coverMutex_);
            coverFailed_.insert(url);
            continue;
        }

        int iw = 0, ih = 0, ic = 0;
        unsigned char* rgba = stbi_load_from_memory(rawBytes.data(), static_cast<int>(rawBytes.size()), &iw, &ih, &ic, 4);
        if (!rgba || iw <= 0 || ih <= 0) {
            if (rgba) stbi_image_free(rgba);
            std::lock_guard<std::mutex> lock(coverMutex_);
            coverFailed_.insert(url);
            continue;
        }

        // Redimensiona para 320x320 com interpolação bilinear preservando as cores RGB exatas do servidor
        constexpr int kTarget = 320;
        auto bmp = std::make_shared<CoverBitmap>();
        bmp->w = kTarget;
        bmp->h = kTarget;
        bmp->pixels.resize(static_cast<size_t>(kTarget * kTarget));

        // Centraliza crop quadrado (cover-fit) se a imagem não for quadrada, evitando distorção de rostos
        int cropSize = std::min(iw, ih);
        int cropX0 = (iw - cropSize) / 2;
        int cropY0 = (ih - cropSize) / 2;
        // Para fotos de artistas mais altas que largas, mantém o enquadramento próximo ao topo (rosto)
        if (ih > iw) {
            cropY0 = std::min(ih - cropSize, (ih - cropSize) / 5);
        }

        float scale = static_cast<float>(cropSize) / static_cast<float>(kTarget);
        for (int dy = 0; dy < kTarget; ++dy) {
            float fy = static_cast<float>(cropY0) + (static_cast<float>(dy) + 0.5f) * scale - 0.5f;
            int y0 = std::max(0, std::min(ih - 1, static_cast<int>(std::floor(fy))));
            int y1 = std::min(ih - 1, y0 + 1);
            float wy = std::max(0.0f, std::min(1.0f, fy - static_cast<float>(y0)));
            float wy0 = 1.0f - wy;

            for (int dx = 0; dx < kTarget; ++dx) {
                float fx = static_cast<float>(cropX0) + (static_cast<float>(dx) + 0.5f) * scale - 0.5f;
                int x0 = std::max(0, std::min(iw - 1, static_cast<int>(std::floor(fx))));
                int x1 = std::min(iw - 1, x0 + 1);
                float wx = std::max(0.0f, std::min(1.0f, fx - static_cast<float>(x0)));
                float wx0 = 1.0f - wx;

                const unsigned char* p00 = rgba + (y0 * iw + x0) * 4;
                const unsigned char* p10 = rgba + (y0 * iw + x1) * 4;
                const unsigned char* p01 = rgba + (y1 * iw + x0) * 4;
                const unsigned char* p11 = rgba + (y1 * iw + x1) * 4;

                float w00 = wx0 * wy0;
                float w10 = wx * wy0;
                float w01 = wx0 * wy;
                float w11 = wx * wy;

                float fr = p00[0] * w00 + p10[0] * w10 + p01[0] * w01 + p11[0] * w11;
                float fg = p00[1] * w00 + p10[1] * w10 + p01[1] * w01 + p11[1] * w11;
                float fb = p00[2] * w00 + p10[2] * w10 + p01[2] * w01 + p11[2] * w11;
                float fa = p00[3] * w00 + p10[3] * w10 + p01[3] * w01 + p11[3] * w11;

                // Se PNG possuir transparência, compõe sobre fundo neutro escuro
                if (fa < 254.5f) {
                    float a = fa / 255.0f;
                    float inv = 1.0f - a;
                    fr = fr * a + 16.0f * inv;
                    fg = fg * a + 20.0f * inv;
                    fb = fb * a + 30.0f * inv;
                }

                uint8_t r = static_cast<uint8_t>(std::max(0, std::min(255, static_cast<int>(fr + 0.5f))));
                uint8_t g = static_cast<uint8_t>(std::max(0, std::min(255, static_cast<int>(fg + 0.5f))));
                uint8_t b = static_cast<uint8_t>(std::max(0, std::min(255, static_cast<int>(fb + 0.5f))));
                bmp->pixels[static_cast<size_t>(dy * kTarget + dx)] = packRgba(r, g, b);
            }
        }
        stbi_image_free(rgba);

        std::lock_guard<std::mutex> lock(coverMutex_);
        if (coverLru_.size() >= 128) {
            std::string oldest = coverLru_.front();
            coverLru_.pop_front();
            coverCache_.erase(oldest);
        }
        coverCache_[url] = bmp;
        coverLru_.push_back(url);
    }
}

void UiRenderer::clearCoverCache() {
    std::lock_guard<std::mutex> lock(coverMutex_);
    coverCache_.clear();
    coverFailed_.clear();
    coverQueue_.clear();
    coverQueuedSet_.clear();
    coverLru_.clear();
}

void UiRenderer::drawCover(const std::string& url, int x, int y, int w, int h, int radius, const std::string& fallbackLabel) {
    if (!pixels_ || w <= 0 || h <= 0) return;

    std::shared_ptr<CoverBitmap> bmp;
    if (!url.empty()) {
        {
            std::lock_guard<std::mutex> lock(coverMutex_);
            auto it = coverCache_.find(url);
            if (it != coverCache_.end()) {
                bmp = it->second;
            }
        }
        if (!bmp) {
            requestCover(url);
        }
    }

    if (bmp && bmp->w > 0 && bmp->h > 0) {
        int r = std::min(radius, std::min(w / 2, h / 2));
        int x0 = std::max(0, x);
        int y0 = std::max(0, y);
        int x1 = std::min(kScreenW, x + w);
        int y1 = std::min(kScreenH, y + h);
        for (int py = y0; py < y1; ++py) {
            int ly = py - y;
            int sy = (ly * bmp->h) / h;
            uint32_t* row = pixels_ + py * pitchPixels_;
            const uint32_t* srcRow = bmp->pixels.data() + sy * bmp->w;
            for (int px = x0; px < x1; ++px) {
                int lx = px - x;
                if (r > 0 && !insideRoundRect(lx, ly, w, h, r)) continue;
                int sx = (lx * bmp->w) / w;
                row[px] = srcRow[sx];
            }
        }
        return;
    }

    // Placeholder PlayStation estilizado enquanto a capa carrega
    fillRoundRect(x, y, w, h, radius, Color{15, 36, 74, 255});
    drawRoundRectBorder(x, y, w, h, radius, 2, Color{38, 102, 185, 190});
    int discR = std::min(w, h) / 4;
    fillCircle(x + w / 2, y + h / 2, discR, Color{0, 112, 209, 175});
    std::string mono = fallbackLabel.empty() ? "PH" : fallbackLabel.substr(0, 1);
    if (mono[0] >= 'a' && mono[0] <= 'z') mono[0] = static_cast<char>(mono[0] - 'a' + 'A');
    int fontSz = std::max(18, std::min(w, h) / 3);
    drawTextCentered(x + w / 2, y + h / 2 - fontSz / 2, mono, fontSz, true, Color{235, 245, 255, 255});
}

void UiRenderer::drawVideoFrame(const uint32_t* bgraPixels, int vw, int vh) {
    if (!pixels_) return;

    uint32_t blackPx = packRgba(0, 0, 0);
    // Limpa fundo preto para barras letterbox/pillarbox
    for (int y = 0; y < kScreenH; ++y) {
        uint32_t* row = pixels_ + y * pitchPixels_;
        for (int x = 0; x < kScreenW; ++x) {
            row[x] = blackPx;
        }
    }

    if (!bgraPixels || vw <= 0 || vh <= 0) return;

    // Calcula área mantendo proporção exata dentro de 1920x1080
    double scaleX = static_cast<double>(kScreenW) / static_cast<double>(vw);
    double scaleY = static_cast<double>(kScreenH) / static_cast<double>(vh);
    double scale = (scaleX < scaleY) ? scaleX : scaleY;

    int dstW = std::min(kScreenW, std::max(1, static_cast<int>(vw * scale + 0.5)));
    int dstH = std::min(kScreenH, std::max(1, static_cast<int>(vh * scale + 0.5)));
    int dstX = (kScreenW - dstW) / 2;
    int dstY = (kScreenH - dstH) / 2;

    // plm_frame_to_bgra escreve [B, G, R, A] (0xAARRGGBB em little-endian).
    // Converte automaticamente para o formato real da superfície SDL2 do PS4 (BGR888: R=0, G=8, B=16).
    bool isDirectArgb = (rShift_ == 16 && gShift_ == 8 && bShift_ == 0);
    bool isSwapRb = (rShift_ == 0 && gShift_ == 8 && bShift_ == 16);
    auto convertPx = [&](uint32_t src) -> uint32_t {
        if (isDirectArgb) {
            return src | aOpaque_;
        }
        if (isSwapRb) {
            return aOpaque_ |
                   ((src & 0x00FF0000u) >> 16) |
                   (src & 0x0000FF00u) |
                   ((src & 0x000000FFu) << 16);
        }
        return packRgba(
            static_cast<uint8_t>((src >> 16) & 0xFFu),
            static_cast<uint8_t>((src >> 8) & 0xFFu),
            static_cast<uint8_t>(src & 0xFFu)
        );
    };

    // Caminho ultrarrápido 2x exato (ex.: 960x540 -> 1920x1080)
    if (dstW == vw * 2 && dstH == vh * 2 && dstX >= 0 && dstY >= 0) {
        for (int sy = 0; sy < vh; ++sy) {
            const uint32_t* srcRow = bgraPixels + sy * vw;
            uint32_t* dRow0 = pixels_ + (dstY + sy * 2) * pitchPixels_ + dstX;
            uint32_t* dRow1 = pixels_ + (dstY + sy * 2 + 1) * pitchPixels_ + dstX;
            for (int sx = 0; sx < vw; ++sx) {
                uint32_t px = convertPx(srcRow[sx]);
                int dx = sx * 2;
                dRow0[dx] = px;
                dRow0[dx + 1] = px;
                dRow1[dx] = px;
                dRow1[dx + 1] = px;
            }
        }
        return;
    }

    // Escala rápida genérica com tabela de índices X pré-calculada
    std::vector<int> xMap(static_cast<size_t>(dstW));
    for (int dx = 0; dx < dstW; ++dx) {
        xMap[static_cast<size_t>(dx)] = (dx * vw) / dstW;
    }
    for (int dy = 0; dy < dstH; ++dy) {
        int sy = (dy * vh) / dstH;
        const uint32_t* srcRow = bgraPixels + sy * vw;
        uint32_t* dRow = pixels_ + (dstY + dy) * pitchPixels_ + dstX;
        for (int dx = 0; dx < dstW; ++dx) {
            dRow[dx] = convertPx(srcRow[xMap[static_cast<size_t>(dx)]]);
        }
    }
}

} // namespace phui
