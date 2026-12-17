#pragma once

#include <atomic>
#include <cstdint>
#include <deque>
#include <memory>
#include <mutex>
#include <string>
#include <thread>
#include <unordered_map>
#include <unordered_set>
#include <vector>

struct SDL_Window;
struct SDL_Surface;

namespace phui {

struct Color {
    uint8_t r;
    uint8_t g;
    uint8_t b;
    uint8_t a = 255;
};

constexpr int kScreenW = 1920;
constexpr int kScreenH = 1080;

struct CoverBitmap {
    int w = 0;
    int h = 0;
    std::vector<uint32_t> pixels; // 0xAARRGGBB
};

class UiRenderer {
public:
    UiRenderer();
    ~UiRenderer();

    UiRenderer(const UiRenderer&) = delete;
    UiRenderer& operator=(const UiRenderer&) = delete;

    bool init(const std::string& regularFontPath, const std::string& boldFontPath);
    void shutdown();

    void beginFrame();
    void endFrame();

    void clearGradientBg();
    void fillRect(int x, int y, int w, int h, Color c);
    void fillRoundRect(int x, int y, int w, int h, int radius, Color c);
    void drawRoundRectBorder(int x, int y, int w, int h, int radius, int thickness, Color c);
    void fillCircle(int cx, int cy, int r, Color c);
    void drawPlayTriangle(int cx, int cy, int size, Color c);
    void drawPauseBars(int cx, int cy, int size, Color c);

    // Texto UTF-8 com acentos em português via stb_truetype (com truncamento automático "...")
    int drawText(int x, int y, const std::string& utf8, int sizePx, bool bold, Color c, int maxWidth = 0);
    int measureText(const std::string& utf8, int sizePx, bool bold);
    void drawTextCentered(int cx, int y, const std::string& utf8, int sizePx, bool bold, Color c, int maxWidth = 0);
    void drawWrappedText(int x, int y, int maxWidth, int maxHeight, const std::string& utf8, int sizePx, bool bold, Color c, int lineHeight);

    // Desenha capa real do álbum (carregada em segundo plano sem travar os 60fps) ou placeholder estiloso
    void drawCover(const std::string& url, int x, int y, int w, int h, int radius, const std::string& fallbackLabel);
    void clearCoverCache();

    // Desenha um quadro de vídeo BGRA/ARGB8888 em tela cheia (1920x1080) preservando proporção
    void drawVideoFrame(const uint32_t* bgraPixels, int vw, int vh);

private:
    struct FontBank;
    struct Glyph;

    const Glyph* getGlyph(bool bold, int sizePx, uint32_t cp);
    void coverWorkerLoop();
    void requestCover(const std::string& url);

    SDL_Window* window_ = nullptr;
    SDL_Surface* surface_ = nullptr;
    uint32_t* pixels_ = nullptr;
    int pitchPixels_ = kScreenW;
    std::vector<uint32_t> bgCache_;

    std::unique_ptr<FontBank> regularFont_;
    std::unique_ptr<FontBank> boldFont_;

    // Cache assíncrono de capas
    std::atomic<bool> coverQuit_{false};
    std::thread coverThread_;
    std::mutex coverMutex_;
    std::unordered_map<std::string, std::shared_ptr<CoverBitmap>> coverCache_;
    std::unordered_set<std::string> coverFailed_;
    std::unordered_set<std::string> coverQueuedSet_;
    std::deque<std::string> coverQueue_;
    std::deque<std::string> coverLru_;
};

} // namespace phui
