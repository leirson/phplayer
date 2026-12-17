// PHPlayer Nativo para PlayStation 4 (OpenOrbis PS4 Toolchain)
// Aplicativo 100% standalone (sem navegador):
//   - UI 1080p 60fps via SDL2 + stb_truetype + stb_image
//   - Áudio nativo via libSceAudioOut (48 kHz estéreo) + dr_mp3 / dr_flac / dr_wav
//   - Rede nativa via libSceHttp / libSceSsl / libSceNet
//   - Teclado nativo PS4 via libSceImeDialog e DualShock 4 via libScePad
// Title ID: PHPL00001 | Content ID: IV0000-PHPL00001_00-PHPLAYERPS400001

#include "audio_engine.hpp"
#include "http_client.hpp"
#include "json_mini.hpp"
#include "ui_renderer.hpp"
#include "video_engine.hpp"

#include <algorithm>
#include <atomic>
#include <cctype>
#include <cmath>
#include <cstdint>
#include <cstdio>
#include <cstdlib>
#include <cstring>
#include <ctime>
#include <map>
#include <mutex>
#include <set>
#include <string>
#include <sys/stat.h>
#include <thread>
#include <unordered_map>
#include <unordered_set>
#include <vector>

#include <orbis/CommonDialog.h>
#include <orbis/ImeDialog.h>
#include <orbis/Pad.h>
#include <orbis/Sysmodule.h>
#include <orbis/SystemService.h>
#include <orbis/UserService.h>
#include <orbis/libkernel.h>

#define PHPLAYER_PS4_VERSION "2.2.13"
#define PHPLAYER_DEFAULT_URL "http://192.168.8.100:8085"
#define PHPLAYER_DATA_DIR    "/data/phplayer"
#define PHPLAYER_CONFIG_PATH "/data/phplayer/server.url"
#define PHPLAYER_AUTH_PATH   "/data/phplayer/auth.cfg"
#define PHPLAYER_FAVS_PATH   "/data/phplayer/favorites.txt"
#define PHPLAYER_APP_URL     "/app0/assets/server.url"
#define PHPLAYER_FONT_REG    "/app0/assets/font.ttf"
#define PHPLAYER_FONT_BOLD   "/app0/assets/font_bold.ttf"
#define MAX_IME_LEN          384

namespace {

using phui::Color;

// Paleta PlayStation Midnight Blue
constexpr Color kColPanel      {11, 22, 44, 232};
constexpr Color kColPanelLight {18, 36, 70, 235};
constexpr Color kColCard       {15, 31, 61, 228};
constexpr Color kColCardFocus  {20, 62, 126, 250};
constexpr Color kColPsBlue     {0, 112, 209, 255};
constexpr Color kColPsCyan     {56, 189, 248, 255};
constexpr Color kColText       {240, 246, 255, 255};
constexpr Color kColMuted      {152, 174, 208, 255};
constexpr Color kColDim        {102, 126, 162, 255};
constexpr Color kColGreen      {34, 197, 94, 255};
constexpr Color kColAmber      {245, 158, 11, 255};
constexpr Color kColRed        {239, 68, 68, 255};
constexpr Color kColPink       {236, 72, 153, 255};

// ---------- Modelos de Dados ----------

struct Track {
    std::string id;
    std::string title;
    std::string artist;
    std::string album;
    std::string albumYear;
    std::string genre;
    std::string fileName;
    std::string coverUrl;
    std::string remoteUrl;
    double duration = 0.0;
    int trackNumber = 0;
    int playCount = 0;
    bool isPodcast = false;
};

struct ArtistGroup {
    std::string name;
    std::string coverUrl;
    std::vector<int> trackIndices;
    std::vector<int> albumIndices;
    int albumCount = 0;
};

struct AlbumGroup {
    std::string name;
    std::string artist;
    std::string year;
    std::string coverUrl;
    std::vector<int> trackIndices;
};

struct PlaylistItem {
    std::string id;
    std::string name;
    std::vector<std::string> trackIds;
};

struct RadioStation {
    std::string id;
    std::string name;
    std::string url;
    std::string resolvedUrl;
};

struct PodcastShow {
    std::string name;
    std::string artist;
    std::string coverUrl;
    std::vector<Track> episodes;
};

struct VideoItem {
    std::string title;
    std::string artist;
    std::string type; // "shows" ou "clips"
    std::string file;
    std::string ext;
    std::string posterUrl;
    std::string streamUrl;
    std::string infoUrl;
    std::string subtitleUrl;
    int chaptersCount = 0;
};

enum class Tab {
    Home = 0,
    Artists,
    Albums,
    Favorites,
    Playlists,
    Radios,
    Podcasts,
    Videos,
    NowPlaying,
    Settings,
    Count
};

enum class FocusArea {
    Sidebar,
    Content,
    NowPlayingControls,
    NowPlayingQueue
};

enum class RepeatMode {
    Off = 0,
    All = 1,
    One = 2
};

// ---------- Utilitários ----------

std::string trimStr(const std::string& in) {
    size_t s = 0;
    while (s < in.size() && (in[s] == ' ' || in[s] == '\t' || in[s] == '\r' || in[s] == '\n')) s++;
    size_t e = in.size();
    while (e > s && (in[e - 1] == ' ' || in[e - 1] == '\t' || in[e - 1] == '\r' || in[e - 1] == '\n')) e--;
    return in.substr(s, e - s);
}

std::string toLowerAscii(const std::string& in) {
    std::string out = in;
    for (char& c : out) {
        if (c >= 'A' && c <= 'Z') c = static_cast<char>(c - 'A' + 'a');
    }
    return out;
}

std::string normalizeServerUrl(const std::string& raw) {
    std::string u = trimStr(raw);
    while (!u.empty() && u.back() == '/') u.pop_back();
    if (u.empty()) return PHPLAYER_DEFAULT_URL;
    if (u.rfind("http://", 0) != 0 && u.rfind("https://", 0) != 0) {
        u = "http://" + u;
    }
    const char* suffixes[] = {"/ps4/web/index.html", "/ps4/web", "/index.php", "/api.php", "/mobile.php"};
    for (const char* suf : suffixes) {
        std::string s(suf);
        if (u.size() > s.size() && toLowerAscii(u.substr(u.size() - s.size())) == s) {
            u.resize(u.size() - s.size());
            while (!u.empty() && u.back() == '/') u.pop_back();
            break;
        }
    }
    return u;
}

std::string buildMediaUrl(const std::string& serverUrl, const std::string& raw) {
    std::string clean = trimStr(raw);
    if (clean.empty()) return "";
    std::string low = toLowerAscii(clean);
    if (low == "no_cover" || low == "no_photo" || low == "null" || low == "undefined") return "";
    if (low.rfind("http://", 0) == 0 || low.rfind("https://", 0) == 0) {
        std::string out;
        out.reserve(clean.size());
        for (char c : clean) out += (c == ' ') ? "%20" : std::string(1, c);
        return out;
    }
    while (!clean.empty() && clean.front() == '/') clean.erase(clean.begin());
    size_t qPos = clean.find('?');
    std::string pathPart = (qPos == std::string::npos) ? clean : clean.substr(0, qPos);
    std::string queryPart = (qPos == std::string::npos) ? "" : clean.substr(qPos);

    std::string encodedPath;
    size_t start = 0;
    while (start <= pathPart.size()) {
        size_t slash = pathPart.find('/', start);
        std::string seg = (slash == std::string::npos) ? pathPart.substr(start) : pathPart.substr(start, slash - start);
        if (!encodedPath.empty()) encodedPath.push_back('/');
        if (seg.find('%') != std::string::npos) {
            for (char c : seg) encodedPath += (c == ' ') ? "%20" : std::string(1, c);
        } else {
            encodedPath += phjson::urlEncode(seg);
        }
        if (slash == std::string::npos) break;
        start = slash + 1;
    }
    return serverUrl + "/" + encodedPath + queryPart;
}

std::string formatTime(double sec) {
    if (sec < 0.0 || !std::isfinite(sec)) sec = 0.0;
    int total = static_cast<int>(sec);
    int h = total / 3600;
    int m = (total % 3600) / 60;
    int s = total % 60;
    char buf[32];
    if (h > 0) std::snprintf(buf, sizeof(buf), "%d:%02d:%02d", h, m, s);
    else std::snprintf(buf, sizeof(buf), "%d:%02d", m, s);
    return buf;
}

bool readFileText(const char* path, std::string& out) {
    out.clear();
    FILE* f = std::fopen(path, "rb");
    if (!f) return false;
    char buf[1024];
    size_t n = 0;
    while ((n = std::fread(buf, 1, sizeof(buf), f)) > 0) {
        out.append(buf, n);
        if (out.size() > 64 * 1024) break;
    }
    std::fclose(f);
    return !out.empty();
}

bool writeFileText(const char* path, const std::string& text) {
    mkdir(PHPLAYER_DATA_DIR, 0777);
    FILE* f = std::fopen(path, "wb");
    if (!f) return false;
    std::fwrite(text.data(), 1, text.size(), f);
    std::fclose(f);
    return true;
}

// ---------- Teclado Nativo do PS4 (libSceImeDialog) ----------

void utf8ToUtf16(const std::string& src, uint16_t* dst, size_t maxUnits) {
    size_t out = 0;
    size_t i = 0;
    while (i < src.size() && out + 1 < maxUnits) {
        unsigned char c0 = static_cast<unsigned char>(src[i++]);
        uint32_t cp = c0;
        if ((c0 & 0xE0) == 0xC0 && i < src.size()) {
            unsigned char c1 = static_cast<unsigned char>(src[i++]);
            cp = ((c0 & 0x1Fu) << 6) | (c1 & 0x3Fu);
        } else if ((c0 & 0xF0) == 0xE0 && i + 1 < src.size()) {
            unsigned char c1 = static_cast<unsigned char>(src[i++]);
            unsigned char c2 = static_cast<unsigned char>(src[i++]);
            cp = ((c0 & 0x0Fu) << 12) | ((c1 & 0x3Fu) << 6) | (c2 & 0x3Fu);
        }
        if (cp <= 0xFFFF) dst[out++] = static_cast<uint16_t>(cp);
    }
    dst[out] = 0;
}

std::string utf16ToUtf8(const uint16_t* src) {
    std::string out;
    if (!src) return out;
    for (size_t i = 0; src[i] != 0 && i < MAX_IME_LEN; ++i) {
        uint32_t cp = src[i];
        if (cp <= 0x7F) {
            out.push_back(static_cast<char>(cp));
        } else if (cp <= 0x7FF) {
            out.push_back(static_cast<char>(0xC0 | ((cp >> 6) & 0x1F)));
            out.push_back(static_cast<char>(0x80 | (cp & 0x3F)));
        } else {
            out.push_back(static_cast<char>(0xE0 | ((cp >> 12) & 0x0F)));
            out.push_back(static_cast<char>(0x80 | ((cp >> 6) & 0x3F)));
            out.push_back(static_cast<char>(0x80 | (cp & 0x3F)));
        }
    }
    return out;
}

bool showPs4Keyboard(int32_t userId, const std::string& title, const std::string& placeholder, std::string& inOutText, bool isUrl) {
    static uint16_t utf16Input[MAX_IME_LEN];
    static uint16_t utf16Title[128];
    static uint16_t utf16Placeholder[128];

    std::memset(utf16Input, 0, sizeof(utf16Input));
    std::memset(utf16Title, 0, sizeof(utf16Title));
    std::memset(utf16Placeholder, 0, sizeof(utf16Placeholder));

    utf8ToUtf16(inOutText, utf16Input, MAX_IME_LEN);
    utf8ToUtf16(title, utf16Title, 128);
    utf8ToUtf16(placeholder, utf16Placeholder, 128);

    OrbisImeDialogSetting setting{};
    std::memset(&setting, 0, sizeof(setting));
    setting.userId = (userId == ORBIS_USER_SERVICE_USER_ID_INVALID) ? 0 : userId;
    setting.type = isUrl ? ORBIS_TYPE_TYPE_URL : ORBIS_TYPE_DEFAULT;
    setting.enterLabel = ORBIS_BUTTON_LABEL_GO;
    setting.maxTextLength = MAX_IME_LEN - 1;
    setting.inputTextBuffer = reinterpret_cast<decltype(setting.inputTextBuffer)>(utf16Input);
    setting.title = reinterpret_cast<decltype(setting.title)>(utf16Title);
    setting.placeholder = reinterpret_cast<decltype(setting.placeholder)>(utf16Placeholder);
    setting.posx = 960.0f;
    setting.posy = 540.0f;
    setting.horizontalAlignment = ORBIS_H_CENTER;
    setting.verticalAlignment = ORBIS_V_CENTER;

    if (sceImeDialogInit(&setting, nullptr) < 0) {
        return false;
    }

    while (true) {
        OrbisDialogStatus st = sceImeDialogGetStatus();
        if (st == ORBIS_DIALOG_STATUS_STOPPED) break;
        sceKernelUsleep(16000);
    }

    OrbisDialogResult res{};
    std::memset(&res, 0, sizeof(res));
    sceImeDialogGetResult(&res);
    sceImeDialogTerm();

    if (res.endstatus == ORBIS_DIALOG_OK) {
        inOutText = trimStr(utf16ToUtf8(utf16Input));
        return true;
    }
    return false;
}

// ---------- Estado Principal da Aplicação ----------

class PHPlayerPs4App {
public:
    PHPlayerPs4App() : video_(&audio_) {}

    bool init() {
        OrbisUserServiceInitializeParams userInit{};
        userInit.priority = ORBIS_KERNEL_PRIO_FIFO_LOWEST;
        sceUserServiceInitialize(&userInit);
        sceUserServiceGetInitialUser(&userId_);

        sceSysmoduleLoadModule(ORBIS_SYSMODULE_IME_DIALOG);
        sceCommonDialogInitialize();

        if (scePadInit() == 0 && userId_ != ORBIS_USER_SERVICE_USER_ID_INVALID) {
            padHandle_ = scePadOpen(userId_, 0, 0, nullptr);
        }

        phnet::HttpClient::init();

        if (!ui_.init(PHPLAYER_FONT_REG, PHPLAYER_FONT_BOLD)) {
            return false;
        }

        // Esconde o splash screen do PS4 assim que o framebuffer SDL2 estiver ativo
        sceSystemServiceHideSplashScreen();

        audioReady_ = audio_.init();

        loadLocalConfig();
        startLibrarySync();
        return true;
    }

    void run() {
        uint64_t frame = 0;
        while (running_) {
            pollInput();
            updateState();
            render(frame++);
            sceKernelUsleep(16000); // ~60fps suave sem sobrecarregar a CPU
        }

        stopSyncThread();
        stopLyricsThread();
        video_.stop();
        audio_.shutdown();
        ui_.shutdown();
        phnet::HttpClient::shutdown();
        if (padHandle_ >= 0) scePadClose(padHandle_);
    }

private:
    // --- Configuração e Persistência ---
    void loadLocalConfig() {
        std::string savedUrl;
        if (!readFileText(PHPLAYER_CONFIG_PATH, savedUrl)) {
            readFileText(PHPLAYER_APP_URL, savedUrl);
        }
        serverUrl_ = normalizeServerUrl(savedUrl);

        std::string authTxt;
        if (readFileText(PHPLAYER_AUTH_PATH, authTxt)) {
            size_t nl = authTxt.find('\n');
            if (nl != std::string::npos) {
                username_ = trimStr(authTxt.substr(0, nl));
                userRole_ = trimStr(authTxt.substr(nl + 1));
            } else {
                username_ = trimStr(authTxt);
                userRole_ = "ouvinte";
            }
        }

        std::string favTxt;
        if (readFileText(PHPLAYER_FAVS_PATH, favTxt)) {
            size_t pos = 0;
            while (pos < favTxt.size()) {
                size_t nl = favTxt.find('\n', pos);
                std::string id = trimStr(nl == std::string::npos ? favTxt.substr(pos) : favTxt.substr(pos, nl - pos));
                if (!id.empty()) favoriteIds_.insert(id);
                if (nl == std::string::npos) break;
                pos = nl + 1;
            }
        }
    }

    void saveLocalFavorites() {
        std::string out;
        for (const auto& id : favoriteIds_) {
            out += id + "\n";
        }
        writeFileText(PHPLAYER_FAVS_PATH, out);
    }

    void setToast(const std::string& msg, Color col = kColPsCyan, int frames = 180) {
        std::lock_guard<std::mutex> lock(toastMutex_);
        toastMsg_ = msg;
        toastCol_ = col;
        toastFrames_ = frames;
    }

    std::string apiUrl(const std::string& route, const std::string& extraQuery = "") const {
        std::string u = serverUrl_ + "/api.php?route=" + phjson::urlEncode(route);
        if (!extraQuery.empty()) u += "&" + extraQuery;
        if (!username_.empty()) u += "&admin_username=" + phjson::urlEncode(username_);
        return u;
    }

    // --- Sincronização da Biblioteca em Segundo Plano ---
    void stopSyncThread() {
        syncGen_.fetch_add(1);
        if (syncThread_.joinable()) syncThread_.join();
    }

    void startLibrarySync() {
        stopSyncThread();
        uint64_t gen = syncGen_.fetch_add(1) + 1;
        isSyncing_.store(true);
        std::string srv = serverUrl_;
        std::string user = username_;

        syncThread_ = std::thread([this, gen, srv, user]() {
            auto alive = [&]() { return running_ && syncGen_.load() == gen; };

            std::string pingUrl = srv + "/api.php?route=android_ping&_t=" + std::to_string(std::time(nullptr));
            auto pingRes = phnet::HttpClient::get(pingUrl, 512 * 1024);
            if (!alive()) return;

            bool online = false;
            std::string srvVersion;
            std::string errText;

            if (pingRes.ok()) {
                phjson::Value pj;
                if (phjson::parse(pingRes.body, pj) && (pj.getBool("success") || pj.getString("status") == "online")) {
                    online = true;
                    srvVersion = pj.getString("version");
                } else {
                    errText = "Servidor respondeu, mas nao e uma API PHPlayer valida.";
                }
            } else {
                errText = pingRes.error.empty() ? ("Erro HTTP " + std::to_string(pingRes.statusCode)) : pingRes.error;
            }

            if (!online) {
                std::lock_guard<std::mutex> lock(dataMutex_);
                serverOnline_ = false;
                serverError_ = errText;
                isSyncing_.store(false);
                setToast("Servidor offline: verifique o IP em Servidor & Conta", kColRed, 240);
                return;
            }

            std::vector<Track> newTracks;
            std::vector<PlaylistItem> newPlaylists;
            std::vector<RadioStation> newRadios;
            std::vector<PodcastShow> newPodcasts;
            std::vector<VideoItem> newVideos;
            std::unordered_set<std::string> serverFavs;
            bool gotServerFavs = false;

            // 1) Músicas
            {
                std::string u = srv + "/api.php?route=tracks";
                if (!user.empty()) u += "&admin_username=" + phjson::urlEncode(user);
                auto r = phnet::HttpClient::get(u, 32 * 1024 * 1024);
                if (!alive()) return;
                phjson::Value arr;
                if (r.ok() && phjson::parse(r.body, arr) && arr.isArray()) {
                    newTracks.reserve(arr.aval.size());
                    for (const auto& o : arr.aval) {
                        if (!o.isObject()) continue;
                        std::string id = trimStr(o.getString("id"));
                        if (id.empty() || id == "0") continue;
                        Track t;
                        t.id = id;
                        t.title = trimStr(o.getString("title"));
                        if (t.title.empty()) t.title = "Sem Titulo";
                        t.artist = trimStr(o.getString("artist"));
                        if (t.artist.empty()) t.artist = "Artista Desconhecido";
                        t.album = trimStr(o.getString("album"));
                        if (t.album.empty()) t.album = "Single";
                        t.albumYear = trimStr(o.getString("album_year"));
                        t.genre = trimStr(o.getString("genre"));
                        t.fileName = o.getString("file_name", o.getString("fileName"));
                        t.duration = o.getNumber("duration", 0.0);
                        t.trackNumber = o.getInt("track_number", 0);
                        t.playCount = o.getInt("play_count", 0);
                        std::string coverRaw = o.getString("cover_url", o.getString("coverUrl"));
                        t.coverUrl = buildMediaUrl(srv, coverRaw);
                        t.isPodcast = (toLowerAscii(t.genre) == "podcast");
                        newTracks.push_back(std::move(t));
                    }
                }
            }

            // 2) Rádios
            {
                std::string u = srv + "/api.php?route=radios";
                if (!user.empty()) u += "&admin_username=" + phjson::urlEncode(user);
                auto r = phnet::HttpClient::get(u, 4 * 1024 * 1024);
                if (!alive()) return;
                phjson::Value arr;
                if (r.ok() && phjson::parse(r.body, arr) && arr.isArray()) {
                    int idx = 0;
                    for (const auto& o : arr.aval) {
                        if (!o.isObject()) continue;
                        RadioStation rs;
                        rs.id = o.getString("id", "radio-" + std::to_string(idx++));
                        rs.name = trimStr(o.getString("name", "Radio"));
                        rs.url = trimStr(o.getString("url"));
                        rs.resolvedUrl = trimStr(o.getString("resolved_url"));
                        if (!rs.url.empty() || !rs.resolvedUrl.empty()) {
                            newRadios.push_back(std::move(rs));
                        }
                    }
                }
            }

            // 3) Playlists
            {
                std::string u = srv + "/api.php?route=playlists";
                if (!user.empty()) {
                    u += "&username=" + phjson::urlEncode(user) + "&admin_username=" + phjson::urlEncode(user);
                }
                auto r = phnet::HttpClient::get(u, 4 * 1024 * 1024);
                if (!alive()) return;
                phjson::Value arr;
                if (r.ok() && phjson::parse(r.body, arr) && arr.isArray()) {
                    int idx = 0;
                    for (const auto& o : arr.aval) {
                        if (!o.isObject()) continue;
                        PlaylistItem pl;
                        pl.id = o.getString("id", std::to_string(idx++));
                        pl.name = trimStr(o.getString("name", "Playlist"));
                        if (const auto* idsVal = o.get("trackIds"); idsVal && idsVal->isArray()) {
                            for (const auto& tid : idsVal->aval) {
                                std::string s = trimStr(tid.asString());
                                if (!s.empty()) pl.trackIds.push_back(s);
                            }
                        }
                        newPlaylists.push_back(std::move(pl));
                    }
                }
            }

            // 4) Podcasts
            {
                std::string u = srv + "/api.php?route=podcasts";
                if (!user.empty()) u += "&admin_username=" + phjson::urlEncode(user);
                auto r = phnet::HttpClient::get(u, 8 * 1024 * 1024);
                if (!alive()) return;
                phjson::Value arr;
                if (r.ok() && phjson::parse(r.body, arr) && arr.isArray()) {
                    for (const auto& o : arr.aval) {
                        if (!o.isObject()) continue;
                        PodcastShow show;
                        show.name = trimStr(o.getString("name", "Podcast"));
                        show.artist = trimStr(o.getString("artist", show.name));
                        show.coverUrl = buildMediaUrl(srv, o.getString("coverUrl", o.getString("cover_url")));
                        if (const auto* eps = o.get("episodes"); eps && eps->isArray()) {
                            int epIdx = 1;
                            for (const auto& eo : eps->aval) {
                                if (!eo.isObject()) continue;
                                std::string eid = trimStr(eo.getString("id"));
                                if (eid.empty() || eid == "0") continue;
                                Track ep;
                                ep.id = eid;
                                ep.title = trimStr(eo.getString("title", "Episodio " + std::to_string(epIdx)));
                                ep.artist = trimStr(eo.getString("artist", show.artist));
                                ep.album = trimStr(eo.getString("album", show.name));
                                ep.genre = "Podcast";
                                ep.fileName = eo.getString("fileName", eo.getString("file_name"));
                                ep.duration = eo.getNumber("duration", 0.0);
                                ep.trackNumber = epIdx++;
                                ep.coverUrl = buildMediaUrl(srv, eo.getString("coverUrl", eo.getString("cover_url")));
                                if (ep.coverUrl.empty()) ep.coverUrl = show.coverUrl;
                                ep.remoteUrl = trimStr(eo.getString("remoteUrl", eo.getString("remote_url")));
                                ep.isPodcast = true;
                                show.episodes.push_back(std::move(ep));
                            }
                        }
                        if (!show.episodes.empty()) {
                            if (show.coverUrl.empty()) show.coverUrl = show.episodes.front().coverUrl;
                            newPodcasts.push_back(std::move(show));
                        }
                    }
                }
            }

            // 5) Favoritas do servidor (se logado)
            if (!user.empty()) {
                std::string u = srv + "/api.php?route=favorites&username=" + phjson::urlEncode(user) +
                                "&admin_username=" + phjson::urlEncode(user);
                auto r = phnet::HttpClient::get(u, 2 * 1024 * 1024);
                if (!alive()) return;
                phjson::Value arr;
                if (r.ok() && phjson::parse(r.body, arr) && arr.isArray()) {
                    gotServerFavs = true;
                    for (const auto& fid : arr.aval) {
                        std::string s = trimStr(fid.asString());
                        if (!s.empty()) serverFavs.insert(s);
                    }
                }
            }

            // 6) Vídeos do Servidor (Shows + Clipes)
            const char* videoTypes[2] = {"shows", "clips"};
            for (const char* vType : videoTypes) {
                std::string u = srv + "/api.php?route=videos_list&type=" + std::string(vType);
                if (!user.empty()) u += "&admin_username=" + phjson::urlEncode(user);
                auto r = phnet::HttpClient::get(u, 8 * 1024 * 1024);
                if (!alive()) return;
                phjson::Value root;
                if (r.ok() && phjson::parse(r.body, root) && root.isObject()) {
                    if (const auto* vids = root.get("videos"); vids && vids->isArray()) {
                        for (const auto& vo : vids->aval) {
                            if (!vo.isObject()) continue;
                            std::string relFile = trimStr(vo.getString("file"));
                            if (relFile.empty()) continue;
                            VideoItem vi;
                            vi.title = trimStr(vo.getString("title", vo.getString("file_name", "Video")));
                            vi.artist = trimStr(vo.getString("artist", "Videos"));
                            vi.type = vType;
                            vi.file = relFile;
                            vi.ext = trimStr(vo.getString("ext", "MP4"));
                            vi.chaptersCount = vo.getInt("chapters_count", 0);

                            std::string pRaw = trimStr(vo.getString("poster"));
                            if (pRaw.empty()) pRaw = trimStr(vo.getString("fallback_poster"));
                            vi.posterUrl = buildMediaUrl(srv, pRaw);

                            std::string sRaw = trimStr(vo.getString("stream_url"));
                            if (sRaw.empty()) {
                                sRaw = "api.php?route=video_stream&type=" + std::string(vType) + "&file=" + phjson::urlEncode(relFile);
                            }
                            vi.streamUrl = buildMediaUrl(srv, sRaw);
                            if (!user.empty()) vi.streamUrl += "&admin_username=" + phjson::urlEncode(user);

                            vi.infoUrl = srv + "/api.php?route=video_info&type=" + std::string(vType) +
                                         "&file=" + phjson::urlEncode(relFile);
                            if (!user.empty()) vi.infoUrl += "&admin_username=" + phjson::urlEncode(user);

                            std::string subRaw = trimStr(vo.getString("subtitle"));
                            if (!subRaw.empty()) {
                                vi.subtitleUrl = buildMediaUrl(srv, subRaw);
                                if (!user.empty()) vi.subtitleUrl += "&admin_username=" + phjson::urlEncode(user);
                            }
                            newVideos.push_back(std::move(vi));
                        }
                    }
                }
            }

            // 4b) Fotos reais dos artistas salvas no servidor (artist_metadata)
            std::unordered_map<std::string, std::string> artistPhotoMap;
            {
                auto rPhotos = phnet::HttpClient::get(srv + "/api.php?route=artist_photos", 4 * 1024 * 1024);
                phjson::Value photosRoot;
                if (rPhotos.ok() && phjson::parse(rPhotos.body, photosRoot) && photosRoot.isObject()) {
                    const phjson::Value* pObj = photosRoot.get("photos");
                    if (pObj && pObj->isObject()) {
                        for (const auto& kv : pObj->oval) {
                            std::string k = toLowerAscii(trimStr(kv.first));
                            std::string v = trimStr(kv.second.asString());
                            if (!k.empty() && !v.empty() && v != "no_photo" && v != "no_cover") {
                                artistPhotoMap[k] = buildMediaUrl(srv, v);
                            }
                        }
                    }
                }
            }

            // Agrupa Artistas e Álbuns
            std::map<std::string, ArtistGroup> artistMap;
            std::map<std::string, AlbumGroup> albumMap;

            for (int i = 0; i < static_cast<int>(newTracks.size()); ++i) {
                const Track& t = newTracks[i];
                if (t.isPodcast) continue;

                std::string aKey = toLowerAscii(trimStr(t.artist));
                auto& ag = artistMap[aKey];
                if (ag.name.empty()) {
                    ag.name = t.artist;
                    auto pit = artistPhotoMap.find(aKey);
                    if (pit != artistPhotoMap.end() && !pit->second.empty()) {
                        ag.coverUrl = pit->second;
                    }
                }
                if (ag.coverUrl.empty() && !t.coverUrl.empty()) ag.coverUrl = t.coverUrl;
                ag.trackIndices.push_back(i);

                std::string albKey = toLowerAscii(t.album) + "|" + aKey;
                auto& al = albumMap[albKey];
                if (al.name.empty()) {
                    al.name = t.album;
                    al.artist = t.artist;
                    al.year = t.albumYear;
                } else if (al.year.empty() && !t.albumYear.empty()) {
                    al.year = t.albumYear;
                }
                if (al.coverUrl.empty() && !t.coverUrl.empty()) al.coverUrl = t.coverUrl;
                al.trackIndices.push_back(i);
            }

            std::vector<AlbumGroup> newAlbums;
            newAlbums.reserve(albumMap.size());
            for (auto& kv : albumMap) {
                std::sort(kv.second.trackIndices.begin(), kv.second.trackIndices.end(), [&](int ia, int ib) {
                    const Track& ta = newTracks[ia];
                    const Track& tb = newTracks[ib];
                    if (ta.trackNumber != tb.trackNumber) return ta.trackNumber < tb.trackNumber;
                    return toLowerAscii(ta.title) < toLowerAscii(tb.title);
                });
                newAlbums.push_back(std::move(kv.second));
            }
            std::sort(newAlbums.begin(), newAlbums.end(), [](const AlbumGroup& a, const AlbumGroup& b) {
                return toLowerAscii(a.name) < toLowerAscii(b.name);
            });

            // Vincula os índices de álbuns a cada artista
            for (int ai = 0; ai < static_cast<int>(newAlbums.size()); ++ai) {
                std::string aKey = toLowerAscii(newAlbums[ai].artist);
                auto it = artistMap.find(aKey);
                if (it != artistMap.end()) {
                    it->second.albumIndices.push_back(ai);
                }
            }

            std::vector<ArtistGroup> newArtists;
            newArtists.reserve(artistMap.size());
            for (auto& kv : artistMap) {
                kv.second.albumCount = static_cast<int>(kv.second.albumIndices.size());
                newArtists.push_back(std::move(kv.second));
            }
            std::sort(newArtists.begin(), newArtists.end(), [](const ArtistGroup& a, const ArtistGroup& b) {
                return toLowerAscii(a.name) < toLowerAscii(b.name);
            });

            {
                std::lock_guard<std::mutex> lock(dataMutex_);
                serverOnline_ = true;
                serverVersion_ = srvVersion;
                serverError_.clear();
                tracks_ = std::move(newTracks);
                artists_ = std::move(newArtists);
                albums_ = std::move(newAlbums);
                playlists_ = std::move(newPlaylists);
                radios_ = std::move(newRadios);
                podcasts_ = std::move(newPodcasts);
                videos_ = std::move(newVideos);
                if (gotServerFavs) {
                    favoriteIds_ = std::move(serverFavs);
                }
                trackIdToIndex_.clear();
                for (int i = 0; i < static_cast<int>(tracks_.size()); ++i) {
                    trackIdToIndex_[tracks_[i].id] = i;
                }
            }

            isSyncing_.store(false);
            setToast("Biblioteca pronta: " + std::to_string(artists_.size()) + " artistas, " +
                     std::to_string(albums_.size()) + " albuns, " + std::to_string(videos_.size()) + " videos",
                     kColGreen, 200);
        });
    }

    // --- Reprodução e Fila ---
    void playTrackList(const std::vector<Track>& list, int startIndex, bool shuffleStart = false) {
        if (list.empty()) return;
        queue_ = list;
        if (shuffleStart) {
            for (size_t i = queue_.size(); i > 1; --i) {
                size_t j = static_cast<size_t>(std::rand()) % i;
                std::swap(queue_[i - 1], queue_[j]);
            }
            if (queue_.size() > 20) queue_.resize(20);
            queueIndex_ = 0;
        } else {
            queueIndex_ = std::clamp(startIndex, 0, static_cast<int>(queue_.size()) - 1);
        }
        playingRadio_ = false;
        currentRadioName_.clear();
        startCurrentQueueTrack();
    }

    void playShuffle20(const std::vector<Track>& source) {
        if (source.empty()) {
            setToast("Nenhuma musica disponivel para reproduzir", kColAmber);
            return;
        }
        playTrackList(source, 0, true);
        setToast("Tocando aleatorio (" + std::to_string(queue_.size()) + " musicas)", kColPsCyan);
    }

    void startCurrentQueueTrack() {
        if (queueIndex_ < 0 || queueIndex_ >= static_cast<int>(queue_.size())) return;
        const Track& t = queue_[queueIndex_];
        playingRadio_ = false;
        currentTrack_ = t;
        lastHandledEndGen_ = 0;

        std::string primary = apiUrl("stream", "id=" + phjson::urlEncode(t.id));
        std::string fallback;
        if (!t.remoteUrl.empty()) {
            fallback = apiUrl("proxy_radio", "url=" + phjson::urlEncode(t.remoteUrl) + "&name=" + phjson::urlEncode(t.title));
        }

        audio_.playTrack(primary, fallback, t.fileName, t.duration);

        // Log play assíncrono se estiver logado
        if (!username_.empty()) {
            std::string logU = apiUrl("log_play");
            std::string body = "{\"username\":\"" + phjson::escapeString(username_) + "\",\"song_id\":" + t.id + "}";
            std::thread([logU, body]() {
                phnet::HttpClient::postJson(logU, body);
            }).detach();
        }

        // Se a aba de letra estiver aberta, carrega letra da faixa nova
        if (showLyricsPanel_) {
            fetchLyricsForCurrent();
        } else {
            std::lock_guard<std::mutex> lock(lyricsMutex_);
            lyricsTrackId_.clear();
            lyricsText_.clear();
        }
    }

    void playRadioStation(const RadioStation& st) {
        if (inVideoPlayer_) {
            video_.stop();
            inVideoPlayer_ = false;
        }
        playingRadio_ = true;
        currentRadioName_ = st.name;
        currentTrack_ = Track{};
        currentTrack_.id = st.id;
        currentTrack_.title = st.name;
        currentTrack_.artist = "Radio Ao Vivo";
        currentTrack_.album = "Transmissao Streaming";

        std::string target = !st.resolvedUrl.empty() ? st.resolvedUrl : st.url;
        std::string encUrl = phjson::urlEncode(target);
        std::string encName = phjson::urlEncode(st.name);
        // Prioridade 1: proxy_radio com format=pcm (FFmpeg -> WAV/PCM 48kHz nativo, funciona em 100% dos FFmpeg e qualquer codec AAC/HLS/OGG/MP3)
        // Prioridade 2: proxy_radio com format=mp3 (FFmpeg -> MP3 192k 48kHz)
        // Prioridade 3: proxy_radio direto (resolve .m3u/.pls/HTTPS/ICY no servidor)
        // Prioridade 4: URL direta da rádio
        std::string proxyPcm = apiUrl("proxy_radio", "format=pcm&url=" + encUrl + "&name=" + encName);
        std::string proxyMp3 = apiUrl("proxy_radio", "format=mp3&url=" + encUrl + "&name=" + encName);
        std::string proxyRaw = apiUrl("proxy_radio", "url=" + encUrl + "&name=" + encName);
        audio_.playRadioCandidates({proxyPcm, proxyMp3, proxyRaw, target});
        setToast("Conectando radio: " + st.name, kColPsCyan, 200);
    }

    void startVideoItem(const VideoItem& vi) {
        audio_.stop();
        playingRadio_ = false;
        currentVideo_ = vi;
        inVideoPlayer_ = true;
        videoOsdFrames_ = 280;
        lastVideoErrGen_ = 0;
        video_.startVideo(vi.streamUrl, vi.infoUrl, vi.subtitleUrl, 0.0);
        setToast("Carregando video: " + vi.title, kColPsCyan, 160);
    }

    void exitVideoPlayer() {
        video_.stop();
        inVideoPlayer_ = false;
        videoFrameBuf_.clear();
        videoFrameW_ = 0;
        videoFrameH_ = 0;
    }

    void playNextTrack(bool fromAutoAdvance = false) {
        if (playingRadio_ || queue_.empty()) return;
        if (fromAutoAdvance && repeatMode_ == RepeatMode::One) {
            startCurrentQueueTrack();
            return;
        }
        if (shuffleEnabled_ && queue_.size() > 1) {
            int nextIdx = queueIndex_;
            for (int tries = 0; tries < 5 && nextIdx == queueIndex_; ++tries) {
                nextIdx = std::rand() % static_cast<int>(queue_.size());
            }
            queueIndex_ = nextIdx;
            startCurrentQueueTrack();
            return;
        }
        if (queueIndex_ + 1 < static_cast<int>(queue_.size())) {
            queueIndex_++;
            startCurrentQueueTrack();
        } else if (repeatMode_ == RepeatMode::All || !fromAutoAdvance) {
            queueIndex_ = 0;
            startCurrentQueueTrack();
        }
    }

    void playPrevTrack() {
        if (playingRadio_ || queue_.empty()) return;
        auto snap = audio_.getSnapshot();
        if (snap.positionSec > 4.0) {
            audio_.seekRelative(-snap.positionSec);
            return;
        }
        if (queueIndex_ > 0) {
            queueIndex_--;
        } else {
            queueIndex_ = static_cast<int>(queue_.size()) - 1;
        }
        startCurrentQueueTrack();
    }

    void toggleFavoriteTrack(const std::string& trackId, const std::string& trackTitle) {
        if (trackId.empty()) return;
        bool added = false;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            if (favoriteIds_.count(trackId)) {
                favoriteIds_.erase(trackId);
                added = false;
            } else {
                favoriteIds_.insert(trackId);
                added = true;
            }
            saveLocalFavorites();
        }
        setToast(added ? ("Favoritada: " + trackTitle) : ("Removida das favoritas: " + trackTitle),
                 added ? kColPink : kColMuted);

        if (!username_.empty()) {
            std::string u = apiUrl("favorites_toggle");
            std::string body = "{\"username\":\"" + phjson::escapeString(username_) + "\",\"trackId\":" + trackId + "}";
            std::thread([u, body]() {
                phnet::HttpClient::postJson(u, body);
            }).detach();
        }
    }

    // --- Busca de Letra Assíncrona ---
    void stopLyricsThread() {
        lyricsGen_.fetch_add(1);
        if (lyricsThread_.joinable()) lyricsThread_.join();
    }

    void fetchLyricsForCurrent() {
        if (playingRadio_ || currentTrack_.title.empty()) return;
        {
            std::lock_guard<std::mutex> lock(lyricsMutex_);
            if (lyricsTrackId_ == currentTrack_.id && !lyricsText_.empty()) return;
            lyricsTrackId_ = currentTrack_.id;
            lyricsText_ = "Carregando letra...";
        }
        stopLyricsThread();
        uint64_t gen = lyricsGen_.fetch_add(1) + 1;
        std::string u = apiUrl("lyrics", "artist=" + phjson::urlEncode(currentTrack_.artist) +
                                             "&title=" + phjson::urlEncode(currentTrack_.title));
        std::string tid = currentTrack_.id;
        lyricsThread_ = std::thread([this, gen, u, tid]() {
            auto r = phnet::HttpClient::get(u, 512 * 1024);
            if (lyricsGen_.load() != gen) return;
            std::string text = "Letra nao encontrada para esta faixa.";
            phjson::Value j;
            if (r.ok() && phjson::parse(r.body, j)) {
                std::string l = trimStr(j.getString("lyrics"));
                if (!l.empty()) text = l;
            }
            std::lock_guard<std::mutex> lock(lyricsMutex_);
            if (lyricsTrackId_ == tid) {
                lyricsText_ = text;
            }
        });
    }

    // --- Construção da Lista Visível Atual ---
    std::vector<Track> buildVisibleTracksLocked() const {
        std::vector<Track> out;
        if (inDrillDown_) {
            return drillTracks_;
        }
        if (activeTab_ == Tab::Favorites) {
            for (const auto& t : tracks_) {
                if (!t.isPodcast && favoriteIds_.count(t.id)) out.push_back(t);
            }
            return out;
        }
        if (activeTab_ == Tab::Home) {
            int count = 0;
            for (int i = static_cast<int>(tracks_.size()) - 1; i >= 0 && count < 30; --i) {
                if (!tracks_[i].isPodcast) {
                    out.push_back(tracks_[i]);
                    count++;
                }
            }
            return out;
        }
        std::string q = toLowerAscii(searchQuery_);
        for (const auto& t : tracks_) {
            if (t.isPodcast) continue;
            if (!q.empty()) {
                if (toLowerAscii(t.title).find(q) == std::string::npos &&
                    toLowerAscii(t.artist).find(q) == std::string::npos &&
                    toLowerAscii(t.album).find(q) == std::string::npos) {
                    continue;
                }
            }
            out.push_back(t);
        }
        return out;
    }

    // --- Controle DualShock 4 com Auto-Repeat ---
    void pollInput() {
        uint32_t cur = 0;
        if (padHandle_ >= 0) {
            OrbisPadData pd{};
            if (scePadReadState(padHandle_, &pd) == 0) {
                cur = pd.buttons;
                // Analógico esquerdo espelha D-Pad
                if (pd.leftStick.y < 60) cur |= ORBIS_PAD_BUTTON_UP;
                if (pd.leftStick.y > 195) cur |= ORBIS_PAD_BUTTON_DOWN;
                if (pd.leftStick.x < 60) cur |= ORBIS_PAD_BUTTON_LEFT;
                if (pd.leftStick.x > 195) cur |= ORBIS_PAD_BUTTON_RIGHT;
            }
        }

        uint32_t pressed = cur & ~prevButtons_;
        prevButtons_ = cur;

        // Auto-repeat para direcionais segurados
        constexpr uint32_t kNavMask = ORBIS_PAD_BUTTON_UP | ORBIS_PAD_BUTTON_DOWN | ORBIS_PAD_BUTTON_LEFT | ORBIS_PAD_BUTTON_RIGHT;
        uint32_t navHeld = cur & kNavMask;
        if (navHeld != 0 && navHeld == lastNavDir_) {
            navHoldFrames_++;
            if (navHoldFrames_ > 16 && (navHoldFrames_ % 4) == 0) {
                pressed |= navHeld;
            }
        } else {
            lastNavDir_ = navHeld;
            navHoldFrames_ = 0;
        }

        if (pressed == 0) return;

        // Modo Player de Vídeo em Tela Cheia
        if (inVideoPlayer_) {
            handleVideoPlayerInput(pressed);
            return;
        }

        // Atalhos globais de mídia (funcionam em qualquer menu!)
        if (pressed & ORBIS_PAD_BUTTON_R1) {
            playNextTrack(false);
            return;
        }
        if (pressed & ORBIS_PAD_BUTTON_L1) {
            playPrevTrack();
            return;
        }
        if (pressed & ORBIS_PAD_BUTTON_R2) {
            audio_.seekRelative(10.0);
            setToast("+10 segundos", kColPsCyan, 75);
            return;
        }
        if (pressed & ORBIS_PAD_BUTTON_L2) {
            audio_.seekRelative(-10.0);
            setToast("-10 segundos", kColPsCyan, 75);
            return;
        }
        if (pressed & ORBIS_PAD_BUTTON_R3) {
            audio_.togglePause();
            return;
        }
        if (pressed & ORBIS_PAD_BUTTON_OPTIONS) {
            if (activeTab_ == Tab::NowPlaying) {
                activeTab_ = prevNonPlayerTab_;
                focusArea_ = FocusArea::Content;
            } else {
                prevNonPlayerTab_ = activeTab_;
                activeTab_ = Tab::NowPlaying;
                focusArea_ = FocusArea::NowPlayingControls;
                npControlIndex_ = 2; // Play/Pause
            }
            return;
        }

        // Busca rápida por teclado PS4 (Quadrado) nas telas de biblioteca
        if ((pressed & ORBIS_PAD_BUTTON_SQUARE) && activeTab_ != Tab::NowPlaying && activeTab_ != Tab::Settings) {
            std::string q = searchQuery_;
            if (showPs4Keyboard(userId_, "PHPlayer - Buscar Musica, Artista ou Album", "Digite parte do nome (vazio limpa busca)", q, false)) {
                searchQuery_ = q;
                if (q.empty()) {
                    inDrillDown_ = false;
                    drillTracks_.clear();
                    drillTitle_.clear();
                    setToast("Busca limpa", kColPsCyan);
                } else {
                    std::string ql = toLowerAscii(q);
                    std::vector<Track> found;
                    {
                        std::lock_guard<std::mutex> lock(dataMutex_);
                        for (const auto& t : tracks_) {
                            if (t.isPodcast) continue;
                            if (toLowerAscii(t.title).find(ql) != std::string::npos ||
                                toLowerAscii(t.artist).find(ql) != std::string::npos ||
                                toLowerAscii(t.album).find(ql) != std::string::npos) {
                                found.push_back(t);
                            }
                        }
                    }
                    inArtistDetail_ = false;
                    savedParentIndex_ = contentIndex_;
                    savedParentScroll_ = scrollOffset_;
                    drillTracks_ = std::move(found);
                    drillTitle_ = "Busca: \"" + q + "\"";
                    inDrillDown_ = true;
                    focusArea_ = FocusArea::Content;
                    contentIndex_ = 0;
                    scrollOffset_ = 0;
                    setToast("Encontradas " + std::to_string(drillTracks_.size()) + " faixas", kColPsCyan);
                }
            }
            return;
        }

        // Favoritar faixa (Triângulo)
        if (pressed & ORBIS_PAD_BUTTON_TRIANGLE) {
            if (activeTab_ == Tab::NowPlaying) {
                if (!playingRadio_ && !currentTrack_.id.empty()) {
                    toggleFavoriteTrack(currentTrack_.id, currentTrack_.title);
                }
            } else if (focusArea_ == FocusArea::Content &&
                       (activeTab_ == Tab::Favorites || activeTab_ == Tab::Home || inDrillDown_)) {
                std::string tid;
                std::string ttitle;
                {
                    std::lock_guard<std::mutex> lock(dataMutex_);
                    auto list = buildVisibleTracksLocked();
                    int idx = contentIndex_;
                    if (activeTab_ == Tab::Home && !inDrillDown_) idx -= 4;
                    if (inDrillDown_) idx -= 1;
                    if (idx >= 0 && idx < static_cast<int>(list.size())) {
                        tid = list[idx].id;
                        ttitle = list[idx].title;
                    }
                }
                if (!tid.empty()) {
                    toggleFavoriteTrack(tid, ttitle);
                }
            }
            return;
        }

        // Roteamento por área de foco
        if (focusArea_ == FocusArea::Sidebar) {
            handleSidebarInput(pressed);
        } else if (activeTab_ == Tab::NowPlaying) {
            handleNowPlayingInput(pressed);
        } else {
            handleContentInput(pressed);
        }
    }

    void handleVideoPlayerInput(uint32_t pressed) {
        if (pressed & ORBIS_PAD_BUTTON_CIRCLE) {
            exitVideoPlayer();
            return;
        }
        if (pressed & ORBIS_PAD_BUTTON_TRIANGLE) {
            videoOsdFrames_ = (videoOsdFrames_ > 0) ? 0 : 280;
            return;
        }
        videoOsdFrames_ = 280;

        if (pressed & (ORBIS_PAD_BUTTON_CROSS | ORBIS_PAD_BUTTON_R3)) {
            video_.togglePause();
        } else if (pressed & ORBIS_PAD_BUTTON_R2) {
            video_.seekRelative(15.0);
            setToast("+15 segundos", kColPsCyan, 80);
        } else if (pressed & ORBIS_PAD_BUTTON_L2) {
            video_.seekRelative(-15.0);
            setToast("-15 segundos", kColPsCyan, 80);
        } else if (pressed & ORBIS_PAD_BUTTON_R1) {
            video_.seekRelative(60.0);
            setToast("+1 minuto", kColPsCyan, 80);
        } else if (pressed & ORBIS_PAD_BUTTON_L1) {
            video_.seekRelative(-60.0);
            setToast("-1 minuto", kColPsCyan, 80);
        } else if (pressed & ORBIS_PAD_BUTTON_RIGHT) {
            video_.seekRelative(15.0);
            setToast("+15 segundos", kColPsCyan, 80);
        } else if (pressed & ORBIS_PAD_BUTTON_LEFT) {
            video_.seekRelative(-15.0);
            setToast("-15 segundos", kColPsCyan, 80);
        } else if (pressed & ORBIS_PAD_BUTTON_UP) {
            float v = std::min(1.0f, audio_.getVolume() + 0.1f);
            audio_.setVolume(v);
            setToast("Volume: " + std::to_string(static_cast<int>(std::round(v * 100))) + "%", kColPsCyan, 80);
        } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
            float v = std::max(0.0f, audio_.getVolume() - 0.1f);
            audio_.setVolume(v);
            setToast("Volume: " + std::to_string(static_cast<int>(std::round(v * 100))) + "%", kColPsCyan, 80);
        } else if (pressed & ORBIS_PAD_BUTTON_SQUARE) {
            bool next = !video_.getSubtitlesEnabled();
            video_.setSubtitlesEnabled(next);
            setToast(next ? "Legendas ativadas" : "Legendas desativadas", kColPsCyan, 100);
        }
    }

    void handleSidebarInput(uint32_t pressed) {
        int tabCount = static_cast<int>(Tab::Count);
        if (pressed & ORBIS_PAD_BUTTON_UP) {
            sidebarIndex_ = (sidebarIndex_ - 1 + tabCount) % tabCount;
            selectTab(static_cast<Tab>(sidebarIndex_));
        } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
            sidebarIndex_ = (sidebarIndex_ + 1) % tabCount;
            selectTab(static_cast<Tab>(sidebarIndex_));
        } else if (pressed & (ORBIS_PAD_BUTTON_RIGHT | ORBIS_PAD_BUTTON_CROSS)) {
            selectTab(static_cast<Tab>(sidebarIndex_));
            if (activeTab_ == Tab::NowPlaying) {
                focusArea_ = FocusArea::NowPlayingControls;
                npControlIndex_ = 2;
            } else {
                focusArea_ = FocusArea::Content;
            }
        }
    }

    void selectTab(Tab t) {
        if (t != Tab::NowPlaying) prevNonPlayerTab_ = t;
        activeTab_ = t;
        inDrillDown_ = false;
        inArtistDetail_ = false;
        selectedArtistIndex_ = -1;
        drillTracks_.clear();
        drillTitle_.clear();
        contentIndex_ = 0;
        scrollOffset_ = 0;
    }

    void handleNowPlayingInput(uint32_t pressed) {
        if (pressed & ORBIS_PAD_BUTTON_CIRCLE) {
            activeTab_ = prevNonPlayerTab_;
            focusArea_ = FocusArea::Sidebar;
            sidebarIndex_ = static_cast<int>(activeTab_);
            return;
        }
        if (pressed & ORBIS_PAD_BUTTON_SQUARE) {
            audio_.togglePause();
            return;
        }

        if (focusArea_ == FocusArea::NowPlayingControls) {
            // 11 botões em 2 linhas:
            // Linha 0 (0..4): -10s, Anterior, Play/Pause, Próxima, +10s
            // Linha 1 (5..10): Aleatório, Repetir, Favoritar, Letra/Fila, Vol-, Vol+
            if (pressed & ORBIS_PAD_BUTTON_LEFT) {
                if (npControlIndex_ == 0 || npControlIndex_ == 5) {
                    focusArea_ = FocusArea::Sidebar;
                    sidebarIndex_ = static_cast<int>(Tab::NowPlaying);
                } else {
                    npControlIndex_--;
                }
            } else if (pressed & ORBIS_PAD_BUTTON_RIGHT) {
                if (npControlIndex_ == 4 || npControlIndex_ == 10) {
                    if (!showLyricsPanel_ && !queue_.empty()) {
                        focusArea_ = FocusArea::NowPlayingQueue;
                        npQueueCursor_ = std::max(0, queueIndex_);
                    }
                } else {
                    npControlIndex_++;
                }
            } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
                if (npControlIndex_ <= 4) npControlIndex_ = std::min(10, npControlIndex_ + 5);
            } else if (pressed & ORBIS_PAD_BUTTON_UP) {
                if (npControlIndex_ >= 5) npControlIndex_ = std::min(4, npControlIndex_ - 5);
            } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
                switch (npControlIndex_) {
                    case 0: audio_.seekRelative(-10.0); break;
                    case 1: playPrevTrack(); break;
                    case 2: audio_.togglePause(); break;
                    case 3: playNextTrack(false); break;
                    case 4: audio_.seekRelative(10.0); break;
                    case 5:
                        shuffleEnabled_ = !shuffleEnabled_;
                        setToast(shuffleEnabled_ ? "Modo Aleatorio ativado" : "Modo Aleatorio desativado", kColPsCyan);
                        break;
                    case 6: {
                        int next = (static_cast<int>(repeatMode_) + 1) % 3;
                        repeatMode_ = static_cast<RepeatMode>(next);
                        const char* lbl = (repeatMode_ == RepeatMode::Off) ? "Repetir: Desligado" :
                                          (repeatMode_ == RepeatMode::All) ? "Repetir: Toda a fila" : "Repetir: Musica atual";
                        setToast(lbl, kColPsCyan);
                        break;
                    }
                    case 7:
                        if (!playingRadio_ && !currentTrack_.id.empty()) {
                            toggleFavoriteTrack(currentTrack_.id, currentTrack_.title);
                        }
                        break;
                    case 8:
                        showLyricsPanel_ = !showLyricsPanel_;
                        if (showLyricsPanel_) fetchLyricsForCurrent();
                        break;
                    case 9: {
                        float v = std::max(0.0f, audio_.getVolume() - 0.1f);
                        audio_.setVolume(v);
                        setToast("Volume: " + std::to_string(static_cast<int>(std::round(v * 100))) + "%", kColPsCyan, 80);
                        break;
                    }
                    case 10: {
                        float v = std::min(1.0f, audio_.getVolume() + 0.1f);
                        audio_.setVolume(v);
                        setToast("Volume: " + std::to_string(static_cast<int>(std::round(v * 100))) + "%", kColPsCyan, 80);
                        break;
                    }
                }
            }
        } else if (focusArea_ == FocusArea::NowPlayingQueue) {
            int qSize = static_cast<int>(queue_.size());
            if (pressed & ORBIS_PAD_BUTTON_LEFT) {
                focusArea_ = FocusArea::NowPlayingControls;
            } else if (pressed & ORBIS_PAD_BUTTON_UP) {
                if (npQueueCursor_ > 0) npQueueCursor_--;
            } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
                if (npQueueCursor_ + 1 < qSize) npQueueCursor_++;
            } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
                if (npQueueCursor_ >= 0 && npQueueCursor_ < qSize) {
                    queueIndex_ = npQueueCursor_;
                    startCurrentQueueTrack();
                }
            }
        }
    }

    std::vector<VideoItem> buildFilteredVideosLocked() const {
        std::vector<VideoItem> out;
        for (const auto& v : videos_) {
            if (videoFilter_ == 1 && v.type != "shows") continue;
            if (videoFilter_ == 2 && v.type != "clips") continue;
            out.push_back(v);
        }
        return out;
    }

    void handleContentInput(uint32_t pressed) {
        if (pressed & ORBIS_PAD_BUTTON_CIRCLE) {
            if (inDrillDown_) {
                inDrillDown_ = false;
                drillTracks_.clear();
                drillTitle_.clear();
                if (inArtistDetail_) {
                    contentIndex_ = savedArtistDetailIndex_;
                    scrollOffset_ = savedArtistDetailScroll_;
                } else {
                    contentIndex_ = savedParentIndex_;
                    scrollOffset_ = savedParentScroll_;
                }
            } else if (inArtistDetail_) {
                inArtistDetail_ = false;
                selectedArtistIndex_ = -1;
                contentIndex_ = savedParentIndex_;
                scrollOffset_ = savedParentScroll_;
            } else {
                focusArea_ = FocusArea::Sidebar;
                sidebarIndex_ = static_cast<int>(activeTab_);
            }
            return;
        }

        // Página de Detalhes do Artista: 3 botões de ação (0=Top 10, 1=Álbum Aleatório, 2=Todos) + Grade 4 colunas de Álbuns do Artista
        if (activeTab_ == Tab::Artists && inArtistDetail_ && !inDrillDown_) {
            int albCount = 0;
            {
                std::lock_guard<std::mutex> lock(dataMutex_);
                if (selectedArtistIndex_ >= 0 && selectedArtistIndex_ < static_cast<int>(artists_.size())) {
                    albCount = static_cast<int>(artists_[selectedArtistIndex_].albumIndices.size());
                }
            }
            constexpr int kCols = 4;
            if (contentIndex_ < 3) {
                if (pressed & ORBIS_PAD_BUTTON_LEFT) {
                    if (contentIndex_ == 0) {
                        focusArea_ = FocusArea::Sidebar;
                        sidebarIndex_ = static_cast<int>(activeTab_);
                    } else {
                        contentIndex_--;
                    }
                } else if (pressed & ORBIS_PAD_BUTTON_RIGHT) {
                    if (contentIndex_ < 2) contentIndex_++;
                } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
                    if (albCount > 0) contentIndex_ = 3;
                } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
                    std::vector<Track> toPlay;
                    std::string toastLabel;
                    {
                        std::lock_guard<std::mutex> lock(dataMutex_);
                        if (selectedArtistIndex_ >= 0 && selectedArtistIndex_ < static_cast<int>(artists_.size())) {
                            const auto& ag = artists_[selectedArtistIndex_];
                            if (contentIndex_ == 0) {
                                // Top 10 do artista (ordenado por playCount DESC)
                                std::vector<Track> allArtistTracks;
                                for (int ti : ag.trackIndices) {
                                    if (ti >= 0 && ti < static_cast<int>(tracks_.size())) allArtistTracks.push_back(tracks_[ti]);
                                }
                                std::stable_sort(allArtistTracks.begin(), allArtistTracks.end(), [](const Track& a, const Track& b) {
                                    if (a.playCount != b.playCount) return a.playCount > b.playCount;
                                    if (a.album != b.album) return toLowerAscii(a.album) < toLowerAscii(b.album);
                                    return a.trackNumber < b.trackNumber;
                                });
                                if (allArtistTracks.size() > 10) allArtistTracks.resize(10);
                                toPlay = std::move(allArtistTracks);
                                toastLabel = "Tocando Top 10 de " + ag.name;
                            } else if (contentIndex_ == 1) {
                                // Álbum Aleatório do artista
                                if (!ag.albumIndices.empty()) {
                                    int pick = ag.albumIndices[std::rand() % ag.albumIndices.size()];
                                    if (pick >= 0 && pick < static_cast<int>(albums_.size())) {
                                        const auto& al = albums_[pick];
                                        for (int ti : al.trackIndices) {
                                            if (ti >= 0 && ti < static_cast<int>(tracks_.size())) toPlay.push_back(tracks_[ti]);
                                        }
                                        toastLabel = "Album aleatorio: " + al.name + " (" + std::to_string(toPlay.size()) + " faixas)";
                                    }
                                }
                            } else if (contentIndex_ == 2) {
                                // Tocar Todos os álbuns/faixas do artista (ordenados por álbum e número da faixa)
                                for (int ai : ag.albumIndices) {
                                    if (ai >= 0 && ai < static_cast<int>(albums_.size())) {
                                        for (int ti : albums_[ai].trackIndices) {
                                            if (ti >= 0 && ti < static_cast<int>(tracks_.size())) toPlay.push_back(tracks_[ti]);
                                        }
                                    }
                                }
                                if (toPlay.empty()) {
                                    for (int ti : ag.trackIndices) {
                                        if (ti >= 0 && ti < static_cast<int>(tracks_.size())) toPlay.push_back(tracks_[ti]);
                                    }
                                }
                                toastLabel = "Tocando todas de " + ag.name + " (" + std::to_string(toPlay.size()) + " faixas)";
                            }
                        }
                    }
                    if (!toPlay.empty()) {
                        playTrackList(toPlay, 0, false);
                        setToast(toastLabel, kColPsCyan, 200);
                    } else {
                        setToast("Nenhuma musica disponivel para este artista", kColAmber);
                    }
                }
            } else {
                int gridIdx = contentIndex_ - 3;
                if (pressed & ORBIS_PAD_BUTTON_LEFT) {
                    if (gridIdx % kCols == 0) {
                        focusArea_ = FocusArea::Sidebar;
                        sidebarIndex_ = static_cast<int>(activeTab_);
                    } else {
                        contentIndex_--;
                    }
                } else if (pressed & ORBIS_PAD_BUTTON_RIGHT) {
                    if (gridIdx + 1 < albCount) contentIndex_++;
                } else if (pressed & ORBIS_PAD_BUTTON_UP) {
                    if (gridIdx < kCols) {
                        contentIndex_ = std::min(2, gridIdx);
                    } else {
                        contentIndex_ -= kCols;
                    }
                } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
                    if (gridIdx + kCols < albCount) contentIndex_ += kCols;
                    else if (albCount > 0) contentIndex_ = 3 + albCount - 1;
                } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
                    std::lock_guard<std::mutex> lock(dataMutex_);
                    if (selectedArtistIndex_ >= 0 && selectedArtistIndex_ < static_cast<int>(artists_.size())) {
                        const auto& ag = artists_[selectedArtistIndex_];
                        if (gridIdx >= 0 && gridIdx < static_cast<int>(ag.albumIndices.size())) {
                            int ai = ag.albumIndices[gridIdx];
                            if (ai >= 0 && ai < static_cast<int>(albums_.size())) {
                                const auto& alb = albums_[ai];
                                drillTracks_.clear();
                                for (int ti : alb.trackIndices) {
                                    if (ti >= 0 && ti < static_cast<int>(tracks_.size())) drillTracks_.push_back(tracks_[ti]);
                                }
                                drillTitle_ = "Album: " + alb.name + " - " + alb.artist;
                                savedArtistDetailIndex_ = contentIndex_;
                                savedArtistDetailScroll_ = scrollOffset_;
                                inDrillDown_ = true;
                                contentIndex_ = 0;
                                scrollOffset_ = 0;
                            }
                        }
                    }
                }
            }
            return;
        }

        // Tela de Vídeos: 3 filtros (0=Todos, 1=Shows, 2=Clipes) + Grade 4 colunas
        if (activeTab_ == Tab::Videos && !inDrillDown_) {
            int vCount = 0;
            {
                std::lock_guard<std::mutex> lock(dataMutex_);
                vCount = static_cast<int>(buildFilteredVideosLocked().size());
            }
            constexpr int kCols = 4;
            if (contentIndex_ < 3) {
                if (pressed & ORBIS_PAD_BUTTON_LEFT) {
                    if (contentIndex_ == 0) {
                        focusArea_ = FocusArea::Sidebar;
                        sidebarIndex_ = static_cast<int>(activeTab_);
                    } else {
                        contentIndex_--;
                    }
                } else if (pressed & ORBIS_PAD_BUTTON_RIGHT) {
                    if (contentIndex_ < 2) contentIndex_++;
                } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
                    if (vCount > 0) contentIndex_ = 3;
                } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
                    videoFilter_ = contentIndex_;
                    scrollOffset_ = 0;
                }
            } else {
                int gridIdx = contentIndex_ - 3;
                if (pressed & ORBIS_PAD_BUTTON_LEFT) {
                    if (gridIdx % kCols == 0) {
                        focusArea_ = FocusArea::Sidebar;
                        sidebarIndex_ = static_cast<int>(activeTab_);
                    } else {
                        contentIndex_--;
                    }
                } else if (pressed & ORBIS_PAD_BUTTON_RIGHT) {
                    if (gridIdx + 1 < vCount) contentIndex_++;
                } else if (pressed & ORBIS_PAD_BUTTON_UP) {
                    if (gridIdx < kCols) {
                        contentIndex_ = std::min(2, gridIdx);
                    } else {
                        contentIndex_ -= kCols;
                    }
                } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
                    if (gridIdx + kCols < vCount) contentIndex_ += kCols;
                    else if (vCount > 0) contentIndex_ = 3 + vCount - 1;
                } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
                    VideoItem chosen;
                    bool ok = false;
                    {
                        std::lock_guard<std::mutex> lock(dataMutex_);
                        auto list = buildFilteredVideosLocked();
                        if (gridIdx >= 0 && gridIdx < static_cast<int>(list.size())) {
                            chosen = list[gridIdx];
                            ok = true;
                        }
                    }
                    if (ok) startVideoItem(chosen);
                }
            }
            return;
        }

        // Grade 4 colunas para Artistas (capa grande do artista, 4 por linha)
        if (activeTab_ == Tab::Artists && !inArtistDetail_ && !inDrillDown_) {
            int count = 0;
            {
                std::lock_guard<std::mutex> lock(dataMutex_);
                count = static_cast<int>(artists_.size());
            }
            constexpr int kCols = 4;
            if (pressed & ORBIS_PAD_BUTTON_LEFT) {
                if (contentIndex_ % kCols == 0) {
                    focusArea_ = FocusArea::Sidebar;
                    sidebarIndex_ = static_cast<int>(activeTab_);
                } else {
                    contentIndex_--;
                }
            } else if (pressed & ORBIS_PAD_BUTTON_RIGHT) {
                if (contentIndex_ + 1 < count) contentIndex_++;
            } else if (pressed & ORBIS_PAD_BUTTON_UP) {
                if (contentIndex_ >= kCols) contentIndex_ -= kCols;
            } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
                if (contentIndex_ + kCols < count) contentIndex_ += kCols;
                else if (count > 0) contentIndex_ = count - 1;
            } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
                std::lock_guard<std::mutex> lock(dataMutex_);
                if (contentIndex_ >= 0 && contentIndex_ < static_cast<int>(artists_.size())) {
                    savedParentIndex_ = contentIndex_;
                    savedParentScroll_ = scrollOffset_;
                    selectedArtistIndex_ = contentIndex_;
                    inArtistDetail_ = true;
                    inDrillDown_ = false;
                    contentIndex_ = 0;
                    scrollOffset_ = 0;
                }
            }
            return;
        }

        // Grade 4 colunas para Álbuns
        if (activeTab_ == Tab::Albums && !inDrillDown_) {
            int count = 0;
            {
                std::lock_guard<std::mutex> lock(dataMutex_);
                count = static_cast<int>(albums_.size());
            }
            constexpr int kCols = 4;
            if (pressed & ORBIS_PAD_BUTTON_LEFT) {
                if (contentIndex_ % kCols == 0) {
                    focusArea_ = FocusArea::Sidebar;
                    sidebarIndex_ = static_cast<int>(activeTab_);
                } else {
                    contentIndex_--;
                }
            } else if (pressed & ORBIS_PAD_BUTTON_RIGHT) {
                if (contentIndex_ + 1 < count) contentIndex_++;
            } else if (pressed & ORBIS_PAD_BUTTON_UP) {
                if (contentIndex_ >= kCols) contentIndex_ -= kCols;
            } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
                if (contentIndex_ + kCols < count) contentIndex_ += kCols;
                else if (count > 0) contentIndex_ = count - 1;
            } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
                std::lock_guard<std::mutex> lock(dataMutex_);
                if (contentIndex_ >= 0 && contentIndex_ < static_cast<int>(albums_.size())) {
                    const auto& alb = albums_[contentIndex_];
                    drillTracks_.clear();
                    for (int ti : alb.trackIndices) {
                        if (ti >= 0 && ti < static_cast<int>(tracks_.size())) drillTracks_.push_back(tracks_[ti]);
                    }
                    drillTitle_ = "Album: " + alb.name + " - " + alb.artist;
                    savedParentIndex_ = contentIndex_;
                    savedParentScroll_ = scrollOffset_;
                    inDrillDown_ = true;
                    contentIndex_ = 0;
                    scrollOffset_ = 0;
                }
            }
            return;
        }

        // Tela Início: índices 0..3 são botões rápidos em linha, >=4 são faixas recentes
        if (activeTab_ == Tab::Home && !inDrillDown_) {
            int recentCount = 0;
            {
                std::lock_guard<std::mutex> lock(dataMutex_);
                recentCount = static_cast<int>(buildVisibleTracksLocked().size());
            }
            int totalItems = 4 + recentCount;
            if (contentIndex_ < 4) {
                if (pressed & ORBIS_PAD_BUTTON_LEFT) {
                    if (contentIndex_ == 0) {
                        focusArea_ = FocusArea::Sidebar;
                        sidebarIndex_ = static_cast<int>(activeTab_);
                    } else {
                        contentIndex_--;
                    }
                } else if (pressed & ORBIS_PAD_BUTTON_RIGHT) {
                    if (contentIndex_ < 3) contentIndex_++;
                } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
                    if (recentCount > 0) contentIndex_ = 4;
                } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
                    if (contentIndex_ == 0) {
                        std::vector<Track> allMusic;
                        {
                            std::lock_guard<std::mutex> lock(dataMutex_);
                            for (const auto& t : tracks_) if (!t.isPodcast) allMusic.push_back(t);
                        }
                        playShuffle20(allMusic);
                    } else if (contentIndex_ == 1) {
                        selectTab(Tab::Artists);
                        sidebarIndex_ = static_cast<int>(Tab::Artists);
                    } else if (contentIndex_ == 2) {
                        selectTab(Tab::Radios);
                        sidebarIndex_ = static_cast<int>(Tab::Radios);
                    } else if (contentIndex_ == 3) {
                        selectTab(Tab::Videos);
                        sidebarIndex_ = static_cast<int>(Tab::Videos);
                    }
                }
            } else {
                if (pressed & ORBIS_PAD_BUTTON_LEFT) {
                    focusArea_ = FocusArea::Sidebar;
                    sidebarIndex_ = static_cast<int>(activeTab_);
                } else if (pressed & ORBIS_PAD_BUTTON_UP) {
                    contentIndex_ = (contentIndex_ == 4) ? 0 : (contentIndex_ - 1);
                } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
                    if (contentIndex_ + 1 < totalItems) contentIndex_++;
                } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
                    std::vector<Track> recents;
                    {
                        std::lock_guard<std::mutex> lock(dataMutex_);
                        recents = buildVisibleTracksLocked();
                    }
                    int idx = contentIndex_ - 4;
                    if (idx >= 0 && idx < static_cast<int>(recents.size())) {
                        playTrackList(recents, idx, false);
                    }
                }
            }
            return;
        }

        // Navegação em lista padrão (Artistas, Favoritas, Playlists, Rádios, Podcasts, Settings, Drill-down)
        if (pressed & ORBIS_PAD_BUTTON_LEFT) {
            focusArea_ = FocusArea::Sidebar;
            sidebarIndex_ = static_cast<int>(activeTab_);
            return;
        }

        int totalCount = getCurrentListCount();
        if (pressed & ORBIS_PAD_BUTTON_UP) {
            if (contentIndex_ > 0) contentIndex_--;
        } else if (pressed & ORBIS_PAD_BUTTON_DOWN) {
            if (contentIndex_ + 1 < totalCount) contentIndex_++;
        } else if (pressed & ORBIS_PAD_BUTTON_CROSS) {
            activateCurrentListItem();
        }
    }

    int getCurrentListCount() {
        if (activeTab_ == Tab::Settings) return 5;
        std::lock_guard<std::mutex> lock(dataMutex_);
        if (inDrillDown_) return 1 + static_cast<int>(drillTracks_.size());
        switch (activeTab_) {
            case Tab::Favorites:
                return static_cast<int>(buildVisibleTracksLocked().size());
            case Tab::Artists:
                return static_cast<int>(artists_.size());
            case Tab::Playlists:
                return static_cast<int>(playlists_.size());
            case Tab::Radios:
                return static_cast<int>(radios_.size());
            case Tab::Podcasts:
                return static_cast<int>(podcasts_.size());
            default:
                return 0;
        }
    }

    void activateCurrentListItem() {
        if (activeTab_ == Tab::Settings) {
            if (contentIndex_ == 0) {
                openServerUrlKeyboard();
            } else if (contentIndex_ == 1) {
                openLoginFlow();
            } else if (contentIndex_ == 2) {
                username_.clear();
                userRole_.clear();
                writeFileText(PHPLAYER_AUTH_PATH, "");
                setToast("Sessao encerrada (Modo Visitante)", kColAmber);
                startLibrarySync();
            } else if (contentIndex_ == 3) {
                startLibrarySync();
                setToast("Recarregando biblioteca...", kColPsCyan);
            } else if (contentIndex_ == 4) {
                ui_.clearCoverCache();
                setToast("Cache de capas limpo", kColGreen);
            }
            return;
        }

        if (inDrillDown_) {
            if (contentIndex_ == 0) {
                playShuffle20(drillTracks_);
            } else {
                int idx = contentIndex_ - 1;
                if (idx >= 0 && idx < static_cast<int>(drillTracks_.size())) {
                    playTrackList(drillTracks_, idx, false);
                }
            }
            return;
        }

        if (activeTab_ == Tab::Favorites) {
            std::vector<Track> list;
            {
                std::lock_guard<std::mutex> lock(dataMutex_);
                list = buildVisibleTracksLocked();
            }
            if (contentIndex_ >= 0 && contentIndex_ < static_cast<int>(list.size())) {
                playTrackList(list, contentIndex_, false);
            }
        } else if (activeTab_ == Tab::Artists) {
            std::lock_guard<std::mutex> lock(dataMutex_);
            if (contentIndex_ >= 0 && contentIndex_ < static_cast<int>(artists_.size())) {
                selectedArtistIndex_ = contentIndex_;
                savedParentIndex_ = contentIndex_;
                savedParentScroll_ = scrollOffset_;
                inArtistDetail_ = true;
                contentIndex_ = 0;
                scrollOffset_ = 0;
            }
        } else if (activeTab_ == Tab::Playlists) {
            std::lock_guard<std::mutex> lock(dataMutex_);
            if (contentIndex_ >= 0 && contentIndex_ < static_cast<int>(playlists_.size())) {
                const auto& pl = playlists_[contentIndex_];
                drillTracks_.clear();
                for (const auto& tid : pl.trackIds) {
                    auto it = trackIdToIndex_.find(tid);
                    if (it != trackIdToIndex_.end()) {
                        drillTracks_.push_back(tracks_[it->second]);
                    }
                }
                drillTitle_ = "Playlist: " + pl.name;
                savedParentIndex_ = contentIndex_;
                savedParentScroll_ = scrollOffset_;
                inDrillDown_ = true;
                contentIndex_ = 0;
                scrollOffset_ = 0;
            }
        } else if (activeTab_ == Tab::Radios) {
            RadioStation chosen;
            bool ok = false;
            {
                std::lock_guard<std::mutex> lock(dataMutex_);
                if (contentIndex_ >= 0 && contentIndex_ < static_cast<int>(radios_.size())) {
                    chosen = radios_[contentIndex_];
                    ok = true;
                }
            }
            if (ok) playRadioStation(chosen);
        } else if (activeTab_ == Tab::Podcasts) {
            std::lock_guard<std::mutex> lock(dataMutex_);
            if (contentIndex_ >= 0 && contentIndex_ < static_cast<int>(podcasts_.size())) {
                const auto& pod = podcasts_[contentIndex_];
                drillTracks_ = pod.episodes;
                drillTitle_ = "Podcast: " + pod.name;
                savedParentIndex_ = contentIndex_;
                savedParentScroll_ = scrollOffset_;
                inDrillDown_ = true;
                contentIndex_ = 0;
                scrollOffset_ = 0;
            }
        }
    }

    void openServerUrlKeyboard() {
        std::string url = serverUrl_;
        if (showPs4Keyboard(userId_, "PHPlayer PS4 - Endereco do Servidor PHP", "http://192.168.8.100:8085", url, true)) {
            serverUrl_ = normalizeServerUrl(url);
            writeFileText(PHPLAYER_CONFIG_PATH, serverUrl_);
            ui_.clearCoverCache();
            setToast("Servidor salvo: " + serverUrl_, kColGreen);
            startLibrarySync();
        }
    }

    void openLoginFlow() {
        std::string u = username_;
        if (!showPs4Keyboard(userId_, "PHPlayer - Nome de Usuario", "usuario", u, false) || u.empty()) {
            return;
        }
        std::string p;
        if (!showPs4Keyboard(userId_, "PHPlayer - Senha de " + u, "senha", p, false) || p.empty()) {
            return;
        }
        setToast("Autenticando " + u + "...", kColPsCyan, 120);
        std::string loginUrl = serverUrl_ + "/api.php?route=login";
        std::string body = "{\"username\":\"" + phjson::escapeString(u) + "\",\"password\":\"" + phjson::escapeString(p) + "\"}";
        auto res = phnet::HttpClient::postJson(loginUrl, body);
        phjson::Value j;
        if (res.ok() && phjson::parse(res.body, j) && j.getBool("success")) {
            username_ = j.getString("username", u);
            userRole_ = j.getString("role", "ouvinte");
            writeFileText(PHPLAYER_AUTH_PATH, username_ + "\n" + userRole_);
            setToast("Conectado como " + username_ + "!", kColGreen, 180);
            startLibrarySync();
        } else {
            std::string err = (phjson::parse(res.body, j) && !j.getString("error").empty()) ? j.getString("error") : "Usuario ou senha incorretos";
            setToast(err, kColRed, 220);
        }
    }

    void updateState() {
        if (inVideoPlayer_) {
            auto vs = video_.getSnapshot();
            if (!vs.errorMessage.empty() && vs.generation != lastVideoErrGen_) {
                lastVideoErrGen_ = vs.generation;
                videoOsdFrames_ = 360;
                setToast("Video: " + vs.errorMessage, kColRed, 300);
            }
            if (vs.videoEnded && videoOsdFrames_ == 0) {
                videoOsdFrames_ = 240;
                setToast("Fim do video — pressione (O) para voltar", kColPsCyan, 200);
            }
            if (videoOsdFrames_ > 0 && !vs.isPaused && !vs.isBuffering) {
                videoOsdFrames_--;
            }
        } else {
            auto snap = audio_.getSnapshot();
            if (snap.trackEnded && snap.generation != lastHandledEndGen_ && !playingRadio_) {
                lastHandledEndGen_ = snap.generation;
                playNextTrack(true);
            }
            if (!snap.errorMessage.empty() && snap.generation != lastErrorGen_) {
                lastErrorGen_ = snap.generation;
                setToast("Audio: " + snap.errorMessage, kColRed, 260);
            }
        }
        {
            std::lock_guard<std::mutex> lock(toastMutex_);
            if (toastFrames_ > 0) toastFrames_--;
        }
    }

    // ---------- Renderização 1080p ----------
    void render(uint64_t frame) {
        ui_.beginFrame();

        if (inVideoPlayer_) {
            drawVideoPlayerScreen(frame);
            drawToastOverlay();
            ui_.endFrame();
            return;
        }

        ui_.clearGradientBg();

        auto snap = audio_.getSnapshot();

        drawSidebar(snap, frame);

        if (activeTab_ == Tab::NowPlaying) {
            drawNowPlayingView(snap, frame);
        } else {
            drawMainPanel(snap, frame);
            drawMiniPlayerBar(snap);
        }

        drawDs4LegendBar();
        drawToastOverlay();

        ui_.endFrame();
    }

    void drawSidebar(const phaudio::PlaybackSnapshot& snap, uint64_t frame) {
        ui_.fillRect(0, 0, 326, 1034, Color{7, 15, 32, 240});
        ui_.fillRect(326, 0, 2, 1034, Color{28, 62, 118, 170});

        // Logo PHPlayer
        ui_.fillCircle(58, 58, 28, kColPsBlue);
        ui_.drawPlayTriangle(60, 58, 26, kColText);
        ui_.drawText(100, 34, "PHPlayer", 32, true, kColText);
        ui_.drawText(100, 70, std::string("PlayStation 4  v") + PHPLAYER_PS4_VERSION, 17, false, kColPsCyan);

        // Status do servidor
        bool online = false;
        int nArtists = 0, nAlbums = 0, nFavs = 0, nPl = 0, nRad = 0, nPod = 0, nVid = 0;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            online = serverOnline_;
            nArtists = static_cast<int>(artists_.size());
            nAlbums = static_cast<int>(albums_.size());
            nFavs = static_cast<int>(favoriteIds_.size());
            nPl = static_cast<int>(playlists_.size());
            nRad = static_cast<int>(radios_.size());
            nPod = static_cast<int>(podcasts_.size());
            nVid = static_cast<int>(videos_.size());
        }

        ui_.fillRoundRect(20, 108, 286, 56, 12, Color{14, 28, 56, 235});
        Color dotCol = isSyncing_.load() ? kColAmber : (online ? kColGreen : kColRed);
        ui_.fillCircle(40, 136, 7, dotCol);
        std::string statusLbl = isSyncing_.load() ? "Sincronizando..." : (online ? "Servidor Online" : "Offline");
        ui_.drawText(58, 118, statusLbl, 19, true, kColText, 236);
        std::string subLbl = username_.empty() ? serverUrl_ : ("Conta: " + username_);
        ui_.drawText(58, 141, subLbl, 15, false, kColMuted, 236);

        // Itens de menu (sem aba Músicas, com aba Vídeos)
        struct NavDef { Tab tab; const char* label; int badge; };
        NavDef items[] = {
            {Tab::Home,       "Inicio",           -1},
            {Tab::Artists,    "Artistas",         nArtists},
            {Tab::Albums,     "Albuns",           nAlbums},
            {Tab::Favorites,  "Favoritas",        nFavs},
            {Tab::Playlists,  "Playlists",        nPl},
            {Tab::Radios,     "Radios Ao Vivo",   nRad},
            {Tab::Podcasts,   "Podcasts",         nPod},
            {Tab::Videos,     "Videos",           nVid},
            {Tab::NowPlaying, "Tocando Agora",    -1},
            {Tab::Settings,   "Servidor & Conta", -1}
        };

        int y = 184;
        for (int i = 0; i < static_cast<int>(Tab::Count); ++i) {
            bool isActive = (activeTab_ == items[i].tab);
            bool isFocused = (focusArea_ == FocusArea::Sidebar && sidebarIndex_ == i);

            Color bg = isFocused ? kColPsBlue : (isActive ? Color{18, 48, 96, 235} : Color{0, 0, 0, 0});
            if (bg.a > 0) {
                ui_.fillRoundRect(18, y, 290, 58, 12, bg);
            }
            if (isFocused) {
                ui_.drawRoundRectBorder(18, y, 290, 58, 12, 3, kColPsCyan);
            } else if (isActive) {
                ui_.fillRoundRect(18, y + 12, 5, 34, 2, kColPsCyan);
            }

            Color txtCol = (isFocused || isActive) ? kColText : kColMuted;
            ui_.drawText(38, y + 17, items[i].label, 23, isFocused || isActive, txtCol, 196);

            if (items[i].tab == Tab::NowPlaying && snap.isActive) {
                for (int b = 0; b < 3; ++b) {
                    float lvl = snap.isPlaying ? (0.3f + 0.7f * std::fabs(std::sin(frame * 0.16f + b * 1.3f)) * std::max(0.35f, snap.vuLeft)) : 0.25f;
                    int bh = std::max(5, static_cast<int>(lvl * 22));
                    ui_.fillRect(268 + b * 9, y + 40 - bh, 6, bh, kColPsCyan);
                }
            } else if (items[i].badge >= 0) {
                std::string bs = std::to_string(items[i].badge);
                int bw = ui_.measureText(bs, 17, true);
                ui_.fillRoundRect(294 - bw - 18, y + 17, bw + 18, 26, 10,
                                  isFocused ? Color{6, 56, 118, 255} : Color{22, 44, 82, 220});
                ui_.drawText(294 - bw - 9, y + 21, bs, 17, true, isFocused ? kColText : kColMuted);
            }
            y += 66;
        }
    }

    void drawMainPanel(const phaudio::PlaybackSnapshot& snap, uint64_t frame) {
        constexpr int px = 356;
        constexpr int pw = 1532;

        if (activeTab_ == Tab::Home && !inDrillDown_) {
            drawHomeView(px, pw, snap, frame);
        } else if (activeTab_ == Tab::Artists && inArtistDetail_ && !inDrillDown_) {
            drawArtistDetailView(px, pw);
        } else if (activeTab_ == Tab::Videos && !inDrillDown_) {
            drawVideosView(px, pw);
        } else if (activeTab_ == Tab::Albums && !inDrillDown_) {
            drawAlbumsGrid(px, pw);
        } else if (activeTab_ == Tab::Settings) {
            drawSettingsView(px, pw);
        } else if (activeTab_ == Tab::Artists && !inDrillDown_) {
            drawArtistsList(px, pw);
        } else if (activeTab_ == Tab::Playlists && !inDrillDown_) {
            drawPlaylistsList(px, pw);
        } else if (activeTab_ == Tab::Radios && !inDrillDown_) {
            drawRadiosList(px, pw, snap);
        } else if (activeTab_ == Tab::Podcasts && !inDrillDown_) {
            drawPodcastsList(px, pw);
        } else {
            drawTracksList(px, pw, snap, frame);
        }
    }

    void drawHomeView(int px, int pw, const phaudio::PlaybackSnapshot& snap, uint64_t frame) {
        ui_.drawText(px, 34, "Inicio", 40, true, kColText);
        ui_.drawText(px, 84, "Aplicativo Nativo PlayStation 4 — Audio, Radios e Videos direto no PS4", 21, false, kColMuted);

        int nArtists = 0, nAlbums = 0, nRadios = 0, nVideos = 0;
        std::vector<Track> recents;
        std::string srvErr;
        bool online = false;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            online = serverOnline_;
            srvErr = serverError_;
            nArtists = static_cast<int>(artists_.size());
            nAlbums = static_cast<int>(albums_.size());
            nRadios = static_cast<int>(radios_.size());
            nVideos = static_cast<int>(videos_.size());
            recents = buildVisibleTracksLocked();
        }

        // Cartões de resumo
        struct StatCard { const char* title; int value; Color accent; };
        StatCard stats[4] = {
            {"Artistas", nArtists, kColPsCyan},
            {"Albuns", nAlbums, Color{99, 102, 241, 255}},
            {"Radios", nRadios, kColPink},
            {"Videos", nVideos, Color{16, 185, 129, 255}}
        };
        int cardW = (pw - 60) / 4;
        for (int i = 0; i < 4; ++i) {
            int cx = px + i * (cardW + 20);
            ui_.fillRoundRect(cx, 128, cardW, 110, 16, kColCard);
            ui_.fillRoundRect(cx, 128, 6, 110, 3, stats[i].accent);
            ui_.drawText(cx + 24, 144, stats[i].title, 20, false, kColMuted);
            ui_.drawText(cx + 24, 174, std::to_string(stats[i].value), 42, true, kColText);
        }

        // 4 Botões de Ação Rápida
        const char* actionLabels[4] = {
            "Tocar Aleatorio (20)",
            "Explorar Artistas",
            "Ouvir Radios Ao Vivo",
            "Videos do Servidor"
        };
        for (int i = 0; i < 4; ++i) {
            int bx = px + i * (cardW + 20);
            bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == i);
            ui_.fillRoundRect(bx, 258, cardW, 68, 14, focused ? kColPsBlue : kColPanelLight);
            if (focused) ui_.drawRoundRectBorder(bx, 258, cardW, 68, 14, 3, kColPsCyan);
            ui_.drawTextCentered(bx + cardW / 2, 280, actionLabels[i], 22, true, kColText, cardW - 24);
        }

        if (!online && !isSyncing_.load()) {
            ui_.fillRoundRect(px, 354, pw, 160, 16, Color{64, 18, 28, 220});
            ui_.drawRoundRectBorder(px, 354, pw, 160, 16, 2, kColRed);
            ui_.drawText(px + 28, 378, "Nao foi possivel conectar ao servidor PHPlayer", 28, true, kColText);
            ui_.drawText(px + 28, 420, "Endereco atual: " + serverUrl_, 21, false, kColMuted);
            ui_.drawText(px + 28, 454, "Detalhe: " + srvErr + "  —  Selecione 'Configurar Servidor' acima.", 20, false, Color{255, 185, 185, 255}, pw - 56);
            return;
        }

        ui_.drawText(px, 350, "Adicionadas Recentemente", 26, true, kColText);

        int listTop = 394;
        int rowH = 74;
        int visibleRows = 6;
        int selRow = std::max(0, contentIndex_ - 4);
        int start = 0;
        if (selRow >= visibleRows) start = selRow - visibleRows + 1;

        for (int r = 0; r < visibleRows && (start + r) < static_cast<int>(recents.size()); ++r) {
            int idx = start + r;
            const Track& t = recents[idx];
            int ry = listTop + r * (rowH + 8);
            bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == (4 + idx));
            bool isCur = (!playingRadio_ && snap.isActive && currentTrack_.id == t.id);
            drawTrackRow(px, ry, pw, rowH, t, focused, isCur, snap.isPlaying, frame);
        }
    }

    void drawTrackRow(int x, int y, int w, int h, const Track& t, bool focused, bool isCurrent, bool isPlaying, uint64_t frame) {
        Color bg = focused ? kColCardFocus : (isCurrent ? Color{14, 42, 86, 225} : kColCard);
        ui_.fillRoundRect(x, y, w, h, 12, bg);
        if (focused) {
            ui_.drawRoundRectBorder(x, y, w, h, 12, 3, kColPsCyan);
        }

        ui_.drawCover(t.coverUrl, x + 12, y + 9, h - 18, h - 18, 8, t.artist);

        int textX = x + h + 12;
        int titleMaxW = w - h - 220;
        ui_.drawText(textX, y + 12, t.title, 23, focused || isCurrent, isCurrent ? kColPsCyan : kColText, titleMaxW);
        ui_.drawText(textX, y + 42, t.artist + "  •  " + t.album, 18, false, kColMuted, titleMaxW);

        // Favorito
        bool fav = false;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            fav = favoriteIds_.count(t.id) > 0;
        }
        if (fav) {
            ui_.drawText(x + w - 165, y + 23, "FAV", 17, true, kColPink);
        }

        // Indicador tocando
        if (isCurrent) {
            for (int b = 0; b < 3; ++b) {
                float lvl = isPlaying ? (0.3f + 0.7f * std::fabs(std::sin(frame * 0.18f + b * 1.4f))) : 0.25f;
                int bh = std::max(4, static_cast<int>(lvl * 24));
                ui_.fillRect(x + w - 110 + b * 8, y + h / 2 + 12 - bh, 5, bh, kColPsCyan);
            }
        }

        // Duração
        if (t.duration > 0.5) {
            std::string dur = formatTime(t.duration);
            int dw = ui_.measureText(dur, 20, false);
            ui_.drawText(x + w - dw - 22, y + 25, dur, 20, false, kColMuted);
        }
    }

    void drawTracksList(int px, int pw, const phaudio::PlaybackSnapshot& snap, uint64_t frame) {
        std::vector<Track> list;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            list = buildVisibleTracksLocked();
        }

        std::string heading;
        if (inDrillDown_) heading = drillTitle_;
        else if (activeTab_ == Tab::Favorites) heading = "Musicas Favoritas";
        else if (!searchQuery_.empty()) heading = "Busca: \"" + searchQuery_ + "\"";
        else heading = "Todas as Musicas";

        ui_.drawText(px, 34, heading, 36, true, kColText, pw - 240);
        std::string countStr = std::to_string(list.size()) + " faixas";
        int cw = ui_.measureText(countStr, 22, true);
        ui_.drawText(px + pw - cw, 44, countStr, 22, true, kColPsCyan);

        int totalRows = static_cast<int>(list.size()) + (inDrillDown_ ? 1 : 0);
        if (totalRows == 0) {
            ui_.fillRoundRect(px, 120, pw, 120, 16, kColCard);
            ui_.drawText(px + 28, 162, isSyncing_.load() ? "Carregando biblioteca do servidor..." : "Nenhuma musica encontrada.", 24, false, kColMuted);
            return;
        }

        if (contentIndex_ >= totalRows) contentIndex_ = totalRows - 1;
        if (contentIndex_ < 0) contentIndex_ = 0;

        constexpr int kVisible = 9;
        constexpr int kRowH = 76;
        constexpr int kGap = 8;
        if (contentIndex_ < scrollOffset_) scrollOffset_ = contentIndex_;
        if (contentIndex_ >= scrollOffset_ + kVisible) scrollOffset_ = contentIndex_ - kVisible + 1;

        int listTop = 104;
        for (int r = 0; r < kVisible && (scrollOffset_ + r) < totalRows; ++r) {
            int rowIdx = scrollOffset_ + r;
            int ry = listTop + r * (kRowH + kGap);
            bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == rowIdx);

            if (inDrillDown_ && rowIdx == 0) {
                ui_.fillRoundRect(px, ry, pw, kRowH, 12, focused ? kColPsBlue : Color{18, 48, 92, 230});
                if (focused) ui_.drawRoundRectBorder(px, ry, pw, kRowH, 12, 3, kColPsCyan);
                ui_.drawPlayTriangle(px + 38, ry + kRowH / 2, 24, kColText);
                ui_.drawText(px + 72, ry + 24, "Tocar Aleatorio desta lista (ate 20 musicas)", 24, true, kColText);
            } else {
                int ti = inDrillDown_ ? (rowIdx - 1) : rowIdx;
                const Track& t = list[ti];
                bool isCur = (!playingRadio_ && snap.isActive && currentTrack_.id == t.id);
                drawTrackRow(px, ry, pw, kRowH, t, focused, isCur, snap.isPlaying, frame);
            }
        }
    }

    void drawArtistsList(int px, int pw) {
        std::vector<ArtistGroup> list;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            list = artists_;
        }

        ui_.drawText(px, 34, "Artistas", 36, true, kColText);
        std::string cnt = std::to_string(list.size()) + " artistas";
        ui_.drawText(px + pw - ui_.measureText(cnt, 22, true), 44, cnt, 22, true, kColPsCyan);

        int total = static_cast<int>(list.size());
        if (total == 0) {
            ui_.drawText(px, 130, "Nenhum artista encontrado.", 24, false, kColMuted);
            return;
        }
        if (contentIndex_ >= total) contentIndex_ = total - 1;
        if (contentIndex_ < 0) contentIndex_ = 0;

        constexpr int kCols = 4;
        constexpr int kRowsVisible = 2;
        int curRow = contentIndex_ / kCols;
        int scrollRow = scrollOffset_;
        if (curRow < scrollRow) scrollRow = curRow;
        if (curRow >= scrollRow + kRowsVisible) scrollRow = curRow - kRowsVisible + 1;
        scrollOffset_ = scrollRow;

        int gap = 24;
        int cardW = (pw - gap * (kCols - 1)) / kCols;
        int cardH = 392;
        int covSize = std::min(cardW - 28, 294);

        for (int r = 0; r < kRowsVisible; ++r) {
            for (int c = 0; c < kCols; ++c) {
                int idx = (scrollRow + r) * kCols + c;
                if (idx >= total) break;
                const auto& ag = list[idx];
                int cx = px + c * (cardW + gap);
                int cy = 104 + r * (cardH + gap);
                bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == idx);

                ui_.fillRoundRect(cx, cy, cardW, cardH, 16, focused ? kColCardFocus : kColCard);
                if (focused) ui_.drawRoundRectBorder(cx, cy, cardW, cardH, 16, 4, kColPsCyan);

                // Capa grande do artista mantendo as cores originais do servidor
                int covX = cx + (cardW - covSize) / 2;
                int covY = cy + 14;
                ui_.drawCover(ag.coverUrl, covX, covY, covSize, covSize, 14, ag.name);
                if (focused) {
                    ui_.drawRoundRectBorder(covX, covY, covSize, covSize, 14, 2, Color{56, 189, 248, 175});
                }

                ui_.drawText(cx + 16, cy + covSize + 24, ag.name, 23, true, kColText, cardW - 32);
                std::string sub = std::to_string(ag.albumCount) + " albuns  •  " + std::to_string(ag.trackIndices.size()) + " musicas";
                ui_.drawText(cx + 16, cy + covSize + 56, sub, 17, false, focused ? kColPsCyan : kColMuted, cardW - 32);
            }
        }
    }

    void drawArtistDetailView(int px, int pw) {
        ArtistGroup ag;
        std::vector<AlbumGroup> artistAlbums;
        bool valid = false;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            if (selectedArtistIndex_ >= 0 && selectedArtistIndex_ < static_cast<int>(artists_.size())) {
                ag = artists_[selectedArtistIndex_];
                for (int ai : ag.albumIndices) {
                    if (ai >= 0 && ai < static_cast<int>(albums_.size())) {
                        artistAlbums.push_back(albums_[ai]);
                    }
                }
                valid = true;
            }
        }
        if (!valid) {
            inArtistDetail_ = false;
            return;
        }

        // Cabeçalho do Artista
        ui_.drawCover(ag.coverUrl, px, 28, 86, 86, 43, ag.name);
        ui_.drawRoundRectBorder(px, 28, 86, 86, 43, 2, Color{56, 189, 248, 140});
        ui_.drawText(px + 108, 34, ag.name, 38, true, kColText, pw - 260);
        std::string meta = std::to_string(artistAlbums.size()) + " albuns  •  " +
                           std::to_string(ag.trackIndices.size()) + " musicas  •  Pressione (O) para voltar";
        ui_.drawText(px + 108, 82, meta, 20, false, kColMuted, pw - 140);

        // 3 Botões de Reprodução do Artista: Top 10, Álbum Aleatório, Tocar Todos
        const char* actLabels[3] = {
            "Tocar Top 10",
            "Album Aleatorio",
            "Tocar Todos"
        };
        const char* actSubs[3] = {
            "As 10 faixas mais ouvidas",
            "Escolhe um album ao acaso",
            "Discografia completa"
        };
        int btnGap = 20;
        int btnW = (pw - btnGap * 2) / 3;
        int btnY = 132;
        for (int i = 0; i < 3; ++i) {
            int bx = px + i * (btnW + btnGap);
            bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == i);
            Color bg = focused ? kColPsBlue : Color{18, 42, 82, 235};
            ui_.fillRoundRect(bx, btnY, btnW, 74, 14, bg);
            if (focused) ui_.drawRoundRectBorder(bx, btnY, btnW, 74, 14, 3, kColPsCyan);
            ui_.drawPlayTriangle(bx + 30, btnY + 37, 22, focused ? kColText : kColPsCyan);
            ui_.drawText(bx + 62, btnY + 14, actLabels[i], 23, true, kColText, btnW - 76);
            ui_.drawText(bx + 62, btnY + 44, actSubs[i], 16, false, focused ? kColText : kColMuted, btnW - 76);
        }

        ui_.drawText(px, 226, "Albuns de " + ag.name, 26, true, kColPsCyan, pw - 40);

        int total = static_cast<int>(artistAlbums.size());
        if (total == 0) {
            ui_.drawText(px, 280, "Nenhum album agrupado para este artista.", 22, false, kColMuted);
            return;
        }

        constexpr int kCols = 4;
        constexpr int kRowsVisible = 2;
        int gridSel = std::max(0, contentIndex_ - 3);
        int curRow = gridSel / kCols;
        int scrollRow = scrollOffset_;
        if (contentIndex_ < 3) {
            scrollRow = 0;
        } else {
            if (curRow < scrollRow) scrollRow = curRow;
            if (curRow >= scrollRow + kRowsVisible) scrollRow = curRow - kRowsVisible + 1;
        }
        scrollOffset_ = scrollRow;

        int gap = 22;
        int cardW = (pw - gap * (kCols - 1)) / kCols;
        int cardH = 310;
        int covSize = std::min(cardW - 36, 206);

        for (int r = 0; r < kRowsVisible; ++r) {
            for (int c = 0; c < kCols; ++c) {
                int idx = (scrollRow + r) * kCols + c;
                if (idx >= total) break;
                const auto& al = artistAlbums[idx];
                int cx = px + c * (cardW + gap);
                int cy = 266 + r * (cardH + gap);
                bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == (3 + idx));

                ui_.fillRoundRect(cx, cy, cardW, cardH, 16, focused ? kColCardFocus : kColCard);
                if (focused) ui_.drawRoundRectBorder(cx, cy, cardW, cardH, 16, 4, kColPsCyan);

                ui_.drawCover(al.coverUrl, cx + (cardW - covSize) / 2, cy + 14, covSize, covSize, 12, al.name);
                ui_.drawText(cx + 16, cy + covSize + 24, al.name, 21, true, kColText, cardW - 32);
                std::string info = std::to_string(al.trackIndices.size()) + " faixas";
                if (!al.year.empty()) info = al.year + "  •  " + info;
                ui_.drawText(cx + 16, cy + covSize + 54, info, 17, false, kColPsCyan, cardW - 32);
            }
        }
    }

    void drawVideosView(int px, int pw) {
        std::vector<VideoItem> list;
        int totalAll = 0, totalShows = 0, totalClips = 0;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            totalAll = static_cast<int>(videos_.size());
            for (const auto& v : videos_) {
                if (v.type == "shows") totalShows++;
                else if (v.type == "clips") totalClips++;
            }
            list = buildFilteredVideosLocked();
        }

        ui_.drawText(px, 34, "Videos do Servidor", 36, true, kColText);
        std::string cnt = std::to_string(list.size()) + " videos";
        ui_.drawText(px + pw - ui_.measureText(cnt, 22, true), 44, cnt, 22, true, kColPsCyan);

        // 3 Botões de filtro: Todos, Shows, Clipes
        std::string fLabels[3] = {
            "Todos (" + std::to_string(totalAll) + ")",
            "Shows / Videos (" + std::to_string(totalShows) + ")",
            "Clipes (" + std::to_string(totalClips) + ")"
        };
        int fW = 280;
        int fGap = 16;
        for (int i = 0; i < 3; ++i) {
            int bx = px + i * (fW + fGap);
            bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == i);
            bool active = (videoFilter_ == i);
            Color bg = focused ? kColPsBlue : (active ? Color{20, 62, 118, 240} : kColCard);
            ui_.fillRoundRect(bx, 96, fW, 54, 12, bg);
            if (focused) ui_.drawRoundRectBorder(bx, 96, fW, 54, 12, 3, kColPsCyan);
            ui_.drawTextCentered(bx + fW / 2, 112, fLabels[i], 20, true, kColText, fW - 20);
        }

        int total = static_cast<int>(list.size());
        if (total == 0) {
            ui_.fillRoundRect(px, 174, pw, 140, 16, kColCard);
            ui_.drawText(px + 28, 208, "Nenhum video encontrado no servidor PHPlayer.", 25, true, kColText);
            ui_.drawText(px + 28, 248, "Habilite Shows ou Clipes nas configuracoes do servidor PHP e verifique o FFmpeg.", 20, false, kColMuted);
            return;
        }

        constexpr int kCols = 4;
        constexpr int kRowsVisible = 2;
        int gridSel = std::max(0, contentIndex_ - 3);
        int curRow = gridSel / kCols;
        int scrollRow = scrollOffset_;
        if (contentIndex_ < 3) {
            scrollRow = 0;
        } else {
            if (curRow < scrollRow) scrollRow = curRow;
            if (curRow >= scrollRow + kRowsVisible) scrollRow = curRow - kRowsVisible + 1;
        }
        scrollOffset_ = scrollRow;

        int gap = 22;
        int cardW = (pw - gap * (kCols - 1)) / kCols;
        int cardH = 344;
        int thumbW = cardW - 24;
        int thumbH = 216;

        for (int r = 0; r < kRowsVisible; ++r) {
            for (int c = 0; c < kCols; ++c) {
                int idx = (scrollRow + r) * kCols + c;
                if (idx >= total) break;
                const auto& v = list[idx];
                int cx = px + c * (cardW + gap);
                int cy = 172 + r * (cardH + gap);
                bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == (3 + idx));

                ui_.fillRoundRect(cx, cy, cardW, cardH, 16, focused ? kColCardFocus : kColCard);
                if (focused) ui_.drawRoundRectBorder(cx, cy, cardW, cardH, 16, 4, kColPsCyan);

                ui_.drawCover(v.posterUrl, cx + 12, cy + 12, thumbW, thumbH, 12, v.title);

                // Badge SHOW / CLIPE sobre a miniatura
                bool isClip = (v.type == "clips");
                ui_.fillRoundRect(cx + 22, cy + 22, 82, 28, 8, isClip ? kColPink : kColPsBlue);
                ui_.drawTextCentered(cx + 63, cy + 27, isClip ? "CLIPE" : "SHOW", 15, true, kColText);

                if (!v.ext.empty()) {
                    ui_.fillRoundRect(cx + cardW - 76, cy + 22, 54, 28, 8, Color{8, 18, 36, 220});
                    ui_.drawTextCentered(cx + cardW - 49, cy + 27, v.ext, 14, true, kColPsCyan);
                }

                ui_.drawText(cx + 16, cy + thumbH + 24, v.title, 21, true, kColText, cardW - 32);
                ui_.drawText(cx + 16, cy + thumbH + 54, v.artist, 18, false, kColMuted, cardW - 32);
                ui_.drawText(cx + 16, cy + thumbH + 82, "(X) Assistir em tela cheia", 16, true, focused ? kColPsCyan : kColDim);
            }
        }
    }

    void drawVideoPlayerScreen(uint64_t frame) {
        auto vs = video_.getSnapshot();

        if (video_.copyLatestFrame(videoFrameBuf_, videoFrameW_, videoFrameH_)) {
            ui_.drawVideoFrame(videoFrameBuf_.data(), videoFrameW_, videoFrameH_);
        } else {
            ui_.drawVideoFrame(nullptr, 0, 0);
        }

        // Indicador central enquanto carrega ou em erro
        if (vs.isBuffering || !vs.errorMessage.empty()) {
            int bw = 820;
            int bh = 160;
            int bx = (phui::kScreenW - bw) / 2;
            int by = (phui::kScreenH - bh) / 2;
            ui_.fillRoundRect(bx, by, bw, bh, 18, Color{8, 18, 38, 232});
            ui_.drawRoundRectBorder(bx, by, bw, bh, 18, 2, vs.errorMessage.empty() ? kColPsCyan : kColRed);
            if (!vs.errorMessage.empty()) {
                ui_.drawTextCentered(phui::kScreenW / 2, by + 34, "Erro na reproducao do video", 28, true, kColRed);
                ui_.drawTextCentered(phui::kScreenW / 2, by + 80, vs.errorMessage, 21, false, kColText, bw - 48);
                ui_.drawTextCentered(phui::kScreenW / 2, by + 116, "Pressione (O) para voltar", 19, true, kColMuted);
            } else {
                std::string dots(static_cast<size_t>((frame / 18) % 4), '.');
                ui_.drawTextCentered(phui::kScreenW / 2, by + 40, "Carregando video" + dots, 30, true, kColText);
                ui_.drawTextCentered(phui::kScreenW / 2, by + 90, currentVideo_.title, 22, false, kColPsCyan, bw - 48);
            }
        }

        // Legenda WebVTT centralizada na base (quando disponível e ativada)
        if (!vs.activeSubtitle.empty()) {
            int subY = (videoOsdFrames_ > 0) ? 790 : 940;
            int subW = 1400;
            int subX = (phui::kScreenW - subW) / 2;
            ui_.fillRoundRect(subX, subY - 12, subW, 92, 12, Color{0, 0, 0, 188});
            ui_.drawWrappedText(subX + 24, subY, subW - 48, 76, vs.activeSubtitle, 28, true, kColText, 36);
        }

        // OSD estilo PlayStation (auto-oculta após alguns segundos)
        if (videoOsdFrames_ > 0 || vs.isPaused || vs.isBuffering || !vs.errorMessage.empty()) {
            // Faixa superior
            ui_.fillRect(0, 0, phui::kScreenW, 118, Color{4, 10, 24, 212});
            ui_.drawText(48, 26, currentVideo_.title, 34, true, kColText, 1480);
            std::string sub = currentVideo_.artist + "  •  " + (currentVideo_.type == "clips" ? "Clipe" : "Show / Video");
            if (vs.videoWidth > 0 && vs.videoHeight > 0) {
                sub += "  •  " + std::to_string(vs.videoWidth) + "x" + std::to_string(vs.videoHeight);
            }
            ui_.drawText(48, 72, sub, 21, false, kColPsCyan, 1480);

            std::string stBadge = vs.isPaused ? "PAUSADO" : (vs.isBuffering ? "CARREGANDO" : "REPRODUZINDO");
            ui_.fillRoundRect(phui::kScreenW - 240, 36, 196, 44, 10, vs.isPaused ? kColAmber : kColPsBlue);
            ui_.drawTextCentered(phui::kScreenW - 142, 47, stBadge, 19, true, kColText);

            // Faixa inferior com barra de progresso e atalhos DualShock 4
            ui_.fillRect(0, 916, phui::kScreenW, 164, Color{4, 10, 24, 224});
            int barX = 48;
            int barY = 944;
            int barW = phui::kScreenW - 96;
            ui_.fillRoundRect(barX, barY, barW, 14, 7, Color{30, 52, 92, 235});
            double ratio = (vs.durationSec > 1.0) ? std::clamp(vs.positionSec / vs.durationSec, 0.0, 1.0) : 0.0;
            if (ratio > 0.0) {
                ui_.fillRoundRect(barX, barY, static_cast<int>(barW * ratio), 14, 7, kColPsCyan);
            }

            std::string tLeft = formatTime(vs.positionSec);
            std::string tRight = (vs.durationSec > 1.0) ? formatTime(vs.durationSec) : "--:--";
            ui_.drawText(barX, 972, tLeft, 24, true, kColText);
            ui_.drawText(barX + barW - ui_.measureText(tRight, 24, true), 972, tRight, 24, true, kColMuted);

            int volPct = static_cast<int>(std::round(audio_.getVolume() * 100.0f));
            std::string legend = "(X) Play/Pause   •   [L2/R2] -15s/+15s   •   [L1/R1] -1m/+1m   •   [Cima/Baixo] Vol " +
                                 std::to_string(volPct) + "%   •   ([]) Legendas   •   (/\\) OSD   •   (O) Sair";
            ui_.drawTextCentered(phui::kScreenW / 2, 1022, legend, 20, false, kColMuted, barW);
        }
    }

    void drawAlbumsGrid(int px, int pw) {
        std::vector<AlbumGroup> list;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            list = albums_;
        }

        ui_.drawText(px, 34, "Albuns", 36, true, kColText);
        std::string cnt = std::to_string(list.size()) + " albuns";
        ui_.drawText(px + pw - ui_.measureText(cnt, 22, true), 44, cnt, 22, true, kColPsCyan);

        int total = static_cast<int>(list.size());
        if (total == 0) {
            ui_.drawText(px, 130, "Nenhum album encontrado.", 24, false, kColMuted);
            return;
        }
        if (contentIndex_ >= total) contentIndex_ = total - 1;

        constexpr int kCols = 4;
        constexpr int kRowsVisible = 2;
        int curRow = contentIndex_ / kCols;
        int scrollRow = scrollOffset_;
        if (curRow < scrollRow) scrollRow = curRow;
        if (curRow >= scrollRow + kRowsVisible) scrollRow = curRow - kRowsVisible + 1;
        scrollOffset_ = scrollRow;

        int gap = 24;
        int cardW = (pw - gap * (kCols - 1)) / kCols;
        int cardH = 382;
        int coverSize = cardW - 32;

        for (int r = 0; r < kRowsVisible; ++r) {
            for (int c = 0; c < kCols; ++c) {
                int idx = (scrollRow + r) * kCols + c;
                if (idx >= total) break;
                const auto& al = list[idx];
                int cx = px + c * (cardW + gap);
                int cy = 104 + r * (cardH + gap);
                bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == idx);

                ui_.fillRoundRect(cx, cy, cardW, cardH, 16, focused ? kColCardFocus : kColCard);
                if (focused) ui_.drawRoundRectBorder(cx, cy, cardW, cardH, 16, 4, kColPsCyan);

                int covH = std::min(coverSize, 268);
                ui_.drawCover(al.coverUrl, cx + (cardW - covH) / 2, cy + 16, covH, covH, 12, al.name);
                ui_.drawText(cx + 18, cy + covH + 28, al.name, 22, true, kColText, cardW - 36);
                ui_.drawText(cx + 18, cy + covH + 58, al.artist, 18, false, kColMuted, cardW - 36);
                ui_.drawText(cx + 18, cy + covH + 84, std::to_string(al.trackIndices.size()) + " faixas", 16, false, kColPsCyan);
            }
        }
    }

    void drawPlaylistsList(int px, int pw) {
        std::vector<PlaylistItem> list;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            list = playlists_;
        }

        ui_.drawText(px, 34, "Playlists", 36, true, kColText);
        int total = static_cast<int>(list.size());
        if (total == 0) {
            ui_.drawText(px, 130, "Nenhuma playlist encontrada no servidor.", 24, false, kColMuted);
            return;
        }
        if (contentIndex_ >= total) contentIndex_ = total - 1;

        constexpr int kVisible = 9;
        constexpr int kRowH = 76;
        if (contentIndex_ < scrollOffset_) scrollOffset_ = contentIndex_;
        if (contentIndex_ >= scrollOffset_ + kVisible) scrollOffset_ = contentIndex_ - kVisible + 1;

        for (int r = 0; r < kVisible && (scrollOffset_ + r) < total; ++r) {
            int idx = scrollOffset_ + r;
            const auto& pl = list[idx];
            int ry = 104 + r * (kRowH + 8);
            bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == idx);

            ui_.fillRoundRect(px, ry, pw, kRowH, 12, focused ? kColCardFocus : kColCard);
            if (focused) ui_.drawRoundRectBorder(px, ry, pw, kRowH, 12, 3, kColPsCyan);

            ui_.fillRoundRect(px + 14, ry + 12, 52, 52, 10, kColPsBlue);
            ui_.drawTextCentered(px + 40, ry + 24, "PL", 22, true, kColText);
            ui_.drawText(px + 84, ry + 14, pl.name, 24, focused, kColText, pw - 260);
            ui_.drawText(px + 84, ry + 44, std::to_string(pl.trackIds.size()) + " musicas", 18, false, kColMuted);
        }
    }

    void drawRadiosList(int px, int pw, const phaudio::PlaybackSnapshot& snap) {
        std::vector<RadioStation> list;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            list = radios_;
        }

        ui_.drawText(px, 34, "Radios Ao Vivo", 36, true, kColText);
        ui_.drawText(px, 80, "Streaming MP3 nativo direto pelo audio do PlayStation 4", 19, false, kColMuted);

        int total = static_cast<int>(list.size());
        if (total == 0) {
            ui_.drawText(px, 140, "Nenhuma radio cadastrada no PHPlayer.", 24, false, kColMuted);
            return;
        }
        if (contentIndex_ >= total) contentIndex_ = total - 1;

        constexpr int kVisible = 9;
        constexpr int kRowH = 74;
        if (contentIndex_ < scrollOffset_) scrollOffset_ = contentIndex_;
        if (contentIndex_ >= scrollOffset_ + kVisible) scrollOffset_ = contentIndex_ - kVisible + 1;

        for (int r = 0; r < kVisible && (scrollOffset_ + r) < total; ++r) {
            int idx = scrollOffset_ + r;
            const auto& rs = list[idx];
            int ry = 116 + r * (kRowH + 8);
            bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == idx);
            bool isCur = (playingRadio_ && snap.isActive && currentTrack_.id == rs.id);

            ui_.fillRoundRect(px, ry, pw, kRowH, 12, focused ? kColCardFocus : (isCur ? Color{34, 24, 68, 235} : kColCard));
            if (focused) ui_.drawRoundRectBorder(px, ry, pw, kRowH, 12, 3, kColPsCyan);

            ui_.fillRoundRect(px + 14, ry + 15, 76, 44, 10, isCur ? kColRed : Color{112, 26, 62, 220});
            ui_.drawTextCentered(px + 52, ry + 26, "LIVE", 18, true, kColText);

            ui_.drawText(px + 108, ry + 14, rs.name, 24, focused || isCur, isCur ? kColPsCyan : kColText, pw - 220);
            ui_.drawText(px + 108, ry + 44, rs.url, 16, false, kColDim, pw - 220);
        }
    }

    void drawPodcastsList(int px, int pw) {
        std::vector<PodcastShow> list;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            list = podcasts_;
        }

        ui_.drawText(px, 34, "Podcasts", 36, true, kColText);
        int total = static_cast<int>(list.size());
        if (total == 0) {
            ui_.drawText(px, 130, "Nenhum podcast encontrado no servidor.", 24, false, kColMuted);
            return;
        }
        if (contentIndex_ >= total) contentIndex_ = total - 1;

        constexpr int kVisible = 9;
        constexpr int kRowH = 76;
        if (contentIndex_ < scrollOffset_) scrollOffset_ = contentIndex_;
        if (contentIndex_ >= scrollOffset_ + kVisible) scrollOffset_ = contentIndex_ - kVisible + 1;

        for (int r = 0; r < kVisible && (scrollOffset_ + r) < total; ++r) {
            int idx = scrollOffset_ + r;
            const auto& pod = list[idx];
            int ry = 104 + r * (kRowH + 8);
            bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == idx);

            ui_.fillRoundRect(px, ry, pw, kRowH, 12, focused ? kColCardFocus : kColCard);
            if (focused) ui_.drawRoundRectBorder(px, ry, pw, kRowH, 12, 3, kColPsCyan);

            ui_.drawCover(pod.coverUrl, px + 12, ry + 9, 58, 58, 10, pod.name);
            ui_.drawText(px + 86, ry + 14, pod.name, 24, focused, kColText, pw - 260);
            ui_.drawText(px + 86, ry + 44, pod.artist + "  •  " + std::to_string(pod.episodes.size()) + " episodios", 18, false, kColMuted);
        }
    }

    void drawSettingsView(int px, int pw) {
        ui_.drawText(px, 34, "Servidor & Conta", 38, true, kColText);
        ui_.drawText(px, 84, "Configure o endereco do seu servidor PHP PHPlayer e sua conta", 20, false, kColMuted);

        struct Opt { std::string title; std::string sub; };
        Opt opts[5] = {
            {"Alterar Endereco do Servidor PHP", "Atual: " + serverUrl_ + "  (abre teclado nativo do PS4)"},
            {"Fazer Login na Conta PHPlayer", username_.empty() ? "Modo Visitante — entre para sincronizar favoritas e playlists" : ("Logado como: " + username_ + " (" + userRole_ + ")")},
            {"Sair da Conta (Voltar para Visitante)", "Remove o usuario salvo em /data/phplayer/auth.cfg"},
            {"Recarregar Biblioteca do Servidor", "Atualiza musicas, artistas, albuns, playlists, radios e podcasts"},
            {"Limpar Cache de Capas em Memoria", "Forca o download atualizado das capas dos albuns"}
        };

        for (int i = 0; i < 5; ++i) {
            int ry = 136 + i * 108;
            bool focused = (focusArea_ == FocusArea::Content && contentIndex_ == i);
            ui_.fillRoundRect(px, ry, pw, 92, 14, focused ? kColCardFocus : kColCard);
            if (focused) ui_.drawRoundRectBorder(px, ry, pw, 92, 14, 3, kColPsCyan);
            ui_.drawText(px + 28, ry + 18, opts[i].title, 25, true, kColText);
            ui_.drawText(px + 28, ry + 52, opts[i].sub, 19, false, focused ? kColPsCyan : kColMuted, pw - 56);
        }

        std::string info = std::string("PHPlayer PS4 Nativo v") + PHPLAYER_PS4_VERSION +
                           "  •  Audio: " + (audioReady_ ? "libSceAudioOut 48kHz Estereo (OK)" : "Erro") +
                           "  •  Codecs: MP3 / FLAC / WAV + Video MPEG-PS";
        ui_.drawText(px, 706, info, 19, false, kColDim);
    }

    void drawNowPlayingView(const phaudio::PlaybackSnapshot& snap, uint64_t frame) {
        constexpr int px = 368;

        ui_.drawText(px, 34, "Tocando Agora", 38, true, kColText);

        if (!snap.isActive && currentTrack_.title.empty()) {
            ui_.fillRoundRect(px, 120, 1500, 180, 18, kColCard);
            ui_.drawText(px + 34, 178, "Nenhuma musica em reproducao no momento.", 28, true, kColText);
            ui_.drawText(px + 34, 224, "Va em Inicio, Artistas, Albuns ou Radios para iniciar a reproducao nativa no PS4.", 21, false, kColMuted);
            return;
        }

        // Capa grande 360x360
        ui_.drawCover(currentTrack_.coverUrl, px, 108, 360, 360, 20, currentTrack_.artist);
        ui_.drawRoundRectBorder(px, 108, 360, 360, 20, 3, Color{56, 189, 248, 120});

        // Medidor VU estéreo ao vivo abaixo da capa
        int vuY = 484;
        ui_.fillRoundRect(px, vuY, 360, 10, 5, Color{20, 38, 70, 220});
        ui_.fillRoundRect(px, vuY, static_cast<int>(360 * std::clamp(snap.vuLeft, 0.0f, 1.0f)), 10, 5, kColPsCyan);
        ui_.fillRoundRect(px, vuY + 16, 360, 10, 5, Color{20, 38, 70, 220});
        ui_.fillRoundRect(px, vuY + 16, static_cast<int>(360 * std::clamp(snap.vuRight, 0.0f, 1.0f)), 10, 5, kColPsBlue);

        // Metadados da faixa
        int infoX = px + 394;
        int infoW = 360;
        if (snap.isBuffering) {
            ui_.fillRoundRect(infoX, 112, 200, 34, 10, kColAmber);
            ui_.drawTextCentered(infoX + 100, 119, "CARREGANDO...", 18, true, Color{10, 15, 25, 255});
        } else if (snap.isLive) {
            ui_.fillRoundRect(infoX, 112, 160, 34, 10, kColRed);
            ui_.drawTextCentered(infoX + 80, 119, "AO VIVO", 18, true, kColText);
        } else if (!snap.codecName.empty()) {
            std::string badge = snap.codecName + " • " + std::to_string(snap.sampleRate / 1000) + " kHz";
            ui_.fillRoundRect(infoX, 112, 220, 34, 10, Color{18, 52, 98, 240});
            ui_.drawTextCentered(infoX + 110, 119, badge, 17, true, kColPsCyan);
        }

        ui_.drawText(infoX, 168, currentTrack_.title, 34, true, kColText, infoW + 30);
        ui_.drawText(infoX, 222, currentTrack_.artist, 25, false, kColPsCyan, infoW + 30);
        ui_.drawText(infoX, 264, currentTrack_.album, 21, false, kColMuted, infoW + 30);

        if (!snap.errorMessage.empty()) {
            ui_.drawText(infoX, 314, snap.errorMessage, 19, true, kColRed, infoW + 30);
        }

        // Barra de progresso
        int progX = px;
        int progY = 550;
        int progW = 760;
        ui_.fillRoundRect(progX, progY, progW, 14, 7, Color{24, 46, 84, 240});
        double ratio = (!snap.isLive && snap.durationSec > 0.5) ? std::clamp(snap.positionSec / snap.durationSec, 0.0, 1.0) : (snap.isLive ? 1.0 : 0.0);
        int fillW = static_cast<int>(progW * ratio);
        if (fillW > 0) {
            ui_.fillRoundRect(progX, progY, fillW, 14, 7, snap.isLive ? kColRed : kColPsCyan);
        }
        ui_.drawText(progX, progY + 24, formatTime(snap.positionSec), 20, true, kColText);
        std::string rightTime = snap.isLive ? "AO VIVO" : formatTime(snap.durationSec);
        ui_.drawText(progX + progW - ui_.measureText(rightTime, 20, true), progY + 24, rightTime, 20, true, kColMuted);

        // Linha 0: Controles principais de transporte (0..4)
        const char* row0Labels[5] = {"-10s", "Anterior", snap.isPaused ? "Tocar" : "Pausar", "Proxima", "+10s"};
        int btnW = 140;
        int btnGap = 15;
        int row0Y = 636;
        for (int i = 0; i < 5; ++i) {
            int bx = px + i * (btnW + btnGap);
            bool focused = (focusArea_ == FocusArea::NowPlayingControls && npControlIndex_ == i);
            Color bg = focused ? kColPsBlue : (i == 2 ? Color{18, 66, 134, 240} : kColCard);
            ui_.fillRoundRect(bx, row0Y, btnW, 66, 14, bg);
            if (focused) ui_.drawRoundRectBorder(bx, row0Y, btnW, 66, 14, 3, kColPsCyan);
            ui_.drawTextCentered(bx + btnW / 2, row0Y + 21, row0Labels[i], 21, true, kColText);
        }

        // Linha 1: Ações secundárias (5..10)
        bool isFav = false;
        {
            std::lock_guard<std::mutex> lock(dataMutex_);
            isFav = favoriteIds_.count(currentTrack_.id) > 0;
        }
        std::string repLbl = (repeatMode_ == RepeatMode::Off) ? "Rep: Off" : (repeatMode_ == RepeatMode::All ? "Rep: Fila" : "Rep: 1");
        std::string row1Labels[6] = {
            shuffleEnabled_ ? "Aleat: ON" : "Aleat: OFF",
            repLbl,
            isFav ? "Fav: SIM" : "Favoritar",
            showLyricsPanel_ ? "Ver Fila" : "Ver Letra",
            "Vol -",
            "Vol +"
        };
        int sBtnW = 118;
        int sGap = 10;
        int row1Y = 724;
        for (int i = 0; i < 6; ++i) {
            int idx = 5 + i;
            int bx = px + i * (sBtnW + sGap);
            bool focused = (focusArea_ == FocusArea::NowPlayingControls && npControlIndex_ == idx);
            bool activeFlag = (i == 0 && shuffleEnabled_) || (i == 1 && repeatMode_ != RepeatMode::Off) || (i == 2 && isFav);
            Color bg = focused ? kColPsBlue : (activeFlag ? Color{20, 62, 118, 240} : kColCard);
            ui_.fillRoundRect(bx, row1Y, sBtnW, 56, 12, bg);
            if (focused) ui_.drawRoundRectBorder(bx, row1Y, sBtnW, 56, 12, 3, kColPsCyan);
            ui_.drawTextCentered(bx + sBtnW / 2, row1Y + 18, row1Labels[i], 18, true, kColText, sBtnW - 10);
        }

        // Volume atual
        int volPct = static_cast<int>(std::round(audio_.getVolume() * 100.0f));
        ui_.drawText(px, 804, "Volume do Aplicativo: " + std::to_string(volPct) + "%", 19, false, kColMuted);

        // Painel direito: Fila de Reprodução OU Letra
        int rpx = 1164;
        int rpw = 720;
        ui_.fillRoundRect(rpx, 94, rpw, 900, 18, kColPanel);
        ui_.drawRoundRectBorder(rpx, 94, rpw, 900, 18, 2,
                                focusArea_ == FocusArea::NowPlayingQueue ? kColPsCyan : Color{32, 62, 112, 160});

        if (showLyricsPanel_) {
            ui_.drawText(rpx + 26, 116, "Letra da Musica", 26, true, kColPsCyan);
            std::string ltxt;
            {
                std::lock_guard<std::mutex> lock(lyricsMutex_);
                ltxt = lyricsText_;
            }
            if (ltxt.empty()) ltxt = "Pressione 'Ver Letra' para carregar.";
            ui_.drawWrappedText(rpx + 26, 166, rpw - 52, 800, ltxt, 21, false, kColText, 30);
        } else {
            ui_.drawText(rpx + 26, 116, "Fila de Reproducao (" + std::to_string(queue_.size()) + ")", 26, true, kColPsCyan);
            int qSize = static_cast<int>(queue_.size());
            if (qSize == 0) {
                ui_.drawText(rpx + 26, 174, playingRadio_ ? "Reproduzindo radio ao vivo." : "Fila vazia.", 21, false, kColMuted);
            } else {
                constexpr int kQVis = 11;
                int start = 0;
                int anchor = (focusArea_ == FocusArea::NowPlayingQueue) ? npQueueCursor_ : std::max(0, queueIndex_);
                if (anchor >= kQVis) start = anchor - kQVis + 1;
                for (int r = 0; r < kQVis && (start + r) < qSize; ++r) {
                    int qi = start + r;
                    int qy = 166 + r * 72;
                    bool qFocused = (focusArea_ == FocusArea::NowPlayingQueue && npQueueCursor_ == qi);
                    bool qCur = (!playingRadio_ && qi == queueIndex_);
                    ui_.fillRoundRect(rpx + 18, qy, rpw - 36, 64, 10,
                                      qFocused ? kColCardFocus : (qCur ? Color{18, 54, 104, 240} : Color{14, 28, 54, 200}));
                    if (qFocused) ui_.drawRoundRectBorder(rpx + 18, qy, rpw - 36, 64, 10, 2, kColPsCyan);
                    ui_.drawText(rpx + 34, qy + 10, queue_[qi].title, 20, qCur || qFocused, qCur ? kColPsCyan : kColText, rpw - 140);
                    ui_.drawText(rpx + 34, qy + 36, queue_[qi].artist, 16, false, kColMuted, rpw - 140);
                    if (qCur && snap.isPlaying) {
                        for (int b = 0; b < 3; ++b) {
                            int bh = 6 + static_cast<int>(16 * std::fabs(std::sin(frame * 0.18f + b)));
                            ui_.fillRect(rpx + rpw - 56 + b * 8, qy + 44 - bh, 5, bh, kColPsCyan);
                        }
                    }
                }
            }
        }
    }

    void drawMiniPlayerBar(const phaudio::PlaybackSnapshot& snap) {
        constexpr int bx = 328;
        constexpr int by = 928;
        constexpr int bw = 1592;
        constexpr int bh = 106;

        ui_.fillRect(bx, by, bw, bh, Color{8, 18, 38, 246});
        ui_.fillRect(bx, by, bw, 2, Color{34, 80, 150, 180});

        if (!snap.isActive && currentTrack_.title.empty()) {
            ui_.drawText(bx + 28, by + 40, "Selecione uma musica ou radio e pressione (X) para ouvir nativamente no PS4", 21, false, kColDim);
            return;
        }

        // Progresso no topo da barra
        double ratio = (!snap.isLive && snap.durationSec > 0.5) ? std::clamp(snap.positionSec / snap.durationSec, 0.0, 1.0) : (snap.isLive ? 1.0 : 0.0);
        ui_.fillRect(bx, by, static_cast<int>(bw * ratio), 4, snap.isLive ? kColRed : kColPsCyan);

        ui_.drawCover(currentTrack_.coverUrl, bx + 24, by + 18, 70, 70, 10, currentTrack_.artist);
        ui_.drawText(bx + 112, by + 22, currentTrack_.title, 24, true, kColText, 760);
        ui_.drawText(bx + 112, by + 56, currentTrack_.artist + (snap.isBuffering ? "  •  Carregando audio..." : ""), 19, false, kColPsCyan, 760);

        // Ícone Play/Pause
        ui_.fillCircle(bx + 960, by + 54, 26, kColPsBlue);
        if (snap.isPaused) ui_.drawPlayTriangle(bx + 962, by + 54, 22, kColText);
        else ui_.drawPauseBars(bx + 960, by + 54, 22, kColText);

        std::string timeStr = snap.isLive ? "AO VIVO" : (formatTime(snap.positionSec) + " / " + formatTime(snap.durationSec));
        ui_.drawText(bx + 1010, by + 42, timeStr, 21, true, kColText);

        ui_.fillRoundRect(bx + bw - 310, by + 32, 282, 42, 10, Color{18, 44, 84, 230});
        ui_.drawTextCentered(bx + bw - 169, by + 42, "[OPTIONS] Tocando Agora", 18, true, kColPsCyan);
    }

    void drawDs4LegendBar() {
        ui_.fillRect(0, 1034, phui::kScreenW, 46, Color{4, 9, 20, 252});
        ui_.fillRect(0, 1034, phui::kScreenW, 1, Color{30, 62, 116, 170});

        int x = 28;
        auto drawBtn = [&](const char* glyph, Color col, const char* label) {
            ui_.fillCircle(x + 14, 1057, 13, col);
            ui_.drawTextCentered(x + 14, 1047, glyph, 17, true, kColText);
            int lw = ui_.drawText(x + 34, 1046, label, 18, false, kColMuted);
            x += 58 + lw;
        };

        drawBtn("X", Color{46, 125, 245, 255}, "Selecionar / Tocar");
        drawBtn("O", Color{239, 68, 68, 255}, "Voltar");
        drawBtn("[]", Color{236, 72, 153, 255}, "Buscar");
        drawBtn("/\\", Color{34, 197, 94, 255}, "Favoritar");

        ui_.drawText(x + 10, 1046, "[L1 / R1] Anterior / Proxima   •   [L2 / R2] -10s / +10s   •   [R3] Play/Pause   •   [OPTIONS] Player", 18, false, kColDim);
    }

    void drawToastOverlay() {
        std::string msg;
        Color col = kColPsCyan;
        int frames = 0;
        {
            std::lock_guard<std::mutex> lock(toastMutex_);
            msg = toastMsg_;
            col = toastCol_;
            frames = toastFrames_;
        }
        if (frames <= 0 || msg.empty()) return;

        int tw = ui_.measureText(msg, 22, true);
        int boxW = std::min(1200, tw + 64);
        int boxX = (phui::kScreenW - boxW) / 2;
        ui_.fillRoundRect(boxX, 24, boxW, 56, 14, Color{8, 20, 44, 242});
        ui_.drawRoundRectBorder(boxX, 24, boxW, 56, 14, 2, col);
        ui_.drawTextCentered(phui::kScreenW / 2, 40, msg, 22, true, kColText, boxW - 36);
    }

    // --- Campos ---
    int32_t userId_ = ORBIS_USER_SERVICE_USER_ID_INVALID;
    int32_t padHandle_ = -1;
    bool running_ = true;
    bool audioReady_ = false;

    phui::UiRenderer ui_;
    phaudio::AudioEngine audio_;
    phvideo::VideoEngine video_;

    std::string serverUrl_ = PHPLAYER_DEFAULT_URL;
    std::string username_;
    std::string userRole_;

    std::mutex dataMutex_;
    bool serverOnline_ = false;
    std::string serverVersion_;
    std::string serverError_;
    std::vector<Track> tracks_;
    std::unordered_map<std::string, int> trackIdToIndex_;
    std::vector<ArtistGroup> artists_;
    std::vector<AlbumGroup> albums_;
    std::vector<PlaylistItem> playlists_;
    std::vector<RadioStation> radios_;
    std::vector<PodcastShow> podcasts_;
    std::vector<VideoItem> videos_;
    std::unordered_set<std::string> favoriteIds_;

    std::atomic<bool> isSyncing_{false};
    std::atomic<uint64_t> syncGen_{0};
    std::thread syncThread_;

    // Estado de navegação
    Tab activeTab_ = Tab::Home;
    Tab prevNonPlayerTab_ = Tab::Home;
    FocusArea focusArea_ = FocusArea::Sidebar;
    int sidebarIndex_ = 0;
    int contentIndex_ = 0;
    int scrollOffset_ = 0;
    std::string searchQuery_;
    int videoFilter_ = 0; // 0=Todos, 1=Shows, 2=Clipes

    // Página de Detalhes do Artista (Álbuns + Top 10 / Álbum Aleatório / Todos)
    bool inArtistDetail_ = false;
    int selectedArtistIndex_ = -1;
    int savedArtistDetailIndex_ = 0;
    int savedArtistDetailScroll_ = 0;

    // Drill-down (Álbum / Playlist / Podcast / Busca)
    bool inDrillDown_ = false;
    std::string drillTitle_;
    std::vector<Track> drillTracks_;
    int savedParentIndex_ = 0;
    int savedParentScroll_ = 0;

    // Player de Vídeo em Tela Cheia
    bool inVideoPlayer_ = false;
    VideoItem currentVideo_;
    int videoOsdFrames_ = 0;
    uint64_t lastVideoErrGen_ = 0;
    std::vector<uint32_t> videoFrameBuf_;
    int videoFrameW_ = 0;
    int videoFrameH_ = 0;

    // Estado do player
    std::vector<Track> queue_;
    int queueIndex_ = -1;
    Track currentTrack_;
    bool playingRadio_ = false;
    std::string currentRadioName_;
    bool shuffleEnabled_ = false;
    RepeatMode repeatMode_ = RepeatMode::All;
    uint64_t lastHandledEndGen_ = 0;
    uint64_t lastErrorGen_ = 0;

    int npControlIndex_ = 2;
    int npQueueCursor_ = 0;
    bool showLyricsPanel_ = false;

    std::mutex lyricsMutex_;
    std::string lyricsTrackId_;
    std::string lyricsText_;
    std::atomic<uint64_t> lyricsGen_{0};
    std::thread lyricsThread_;

    // Input
    uint32_t prevButtons_ = 0;
    uint32_t lastNavDir_ = 0;
    int navHoldFrames_ = 0;

    // Toast
    std::mutex toastMutex_;
    std::string toastMsg_;
    Color toastCol_ = kColPsCyan;
    int toastFrames_ = 0;
};

} // namespace

int main() {
    std::srand(static_cast<unsigned int>(std::time(nullptr)));
    PHPlayerPs4App app;
    if (!app.init()) {
        return 1;
    }
    app.run();
    return 0;
}
