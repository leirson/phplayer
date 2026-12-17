#include "video_engine.hpp"
#include "audio_engine.hpp"
#include "http_client.hpp"
#include "json_mini.hpp"

#include <algorithm>
#include <cmath>
#include <condition_variable>
#include <cstdio>
#include <cstring>
#include <memory>

#include <orbis/libkernel.h>

#define PL_MPEG_IMPLEMENTATION
#include "third_party/pl_mpeg.h"

namespace phvideo {

namespace {

constexpr size_t kVideoNetBufCap = 4 * 1024 * 1024;
constexpr size_t kVideoPrebuffer = 64 * 1024;
constexpr size_t kAudioPcmCapFrames = 48000 * 2; // 2 segundos de buffer PCM estéreo 48kHz

inline int16_t floatToS16(float s) {
    float v = s * 32767.0f;
    if (v > 32767.0f) return 32767;
    if (v < -32768.0f) return -32768;
    return static_cast<int16_t>(v);
}

// Buffer circular de bytes HTTP para o stream MPEG-PS
struct ByteRing {
    std::mutex mu;
    std::condition_variable cvRead;
    std::condition_variable cvWrite;
    std::vector<uint8_t> data;
    size_t head = 0;
    size_t tail = 0;
    size_t count = 0;
    bool finished = false;
    bool failed = false;
    bool aborted = false;
    std::string error;

    ByteRing() : data(kVideoNetBufCap) {}

    bool push(const uint8_t* src, size_t n) {
        size_t off = 0;
        while (off < n) {
            std::unique_lock<std::mutex> lock(mu);
            cvWrite.wait(lock, [&]() { return aborted || count < kVideoNetBufCap; });
            if (aborted) return false;
            size_t avail = kVideoNetBufCap - count;
            size_t chunk = std::min(n - off, avail);
            size_t first = std::min(chunk, kVideoNetBufCap - tail);
            std::memcpy(data.data() + tail, src + off, first);
            if (chunk > first) {
                std::memcpy(data.data(), src + off + first, chunk - first);
            }
            tail = (tail + chunk) % kVideoNetBufCap;
            count += chunk;
            off += chunk;
            cvRead.notify_all();
        }
        return true;
    }

    size_t pop(uint8_t* dst, size_t maxLen) {
        std::unique_lock<std::mutex> lock(mu);
        cvRead.wait(lock, [&]() { return aborted || finished || count > 0; });
        if (aborted || count == 0) return 0;
        size_t chunk = std::min(maxLen, count);
        size_t first = std::min(chunk, kVideoNetBufCap - head);
        std::memcpy(dst, data.data() + head, first);
        if (chunk > first) {
            std::memcpy(dst + first, data.data(), chunk - first);
        }
        head = (head + chunk) % kVideoNetBufCap;
        count -= chunk;
        cvWrite.notify_all();
        return chunk;
    }

    size_t peek(uint8_t* dst, size_t maxLen) {
        std::lock_guard<std::mutex> lock(mu);
        size_t chunk = std::min(maxLen, count);
        size_t first = std::min(chunk, kVideoNetBufCap - head);
        if (first > 0) {
            std::memcpy(dst, data.data() + head, first);
        }
        if (chunk > first) {
            std::memcpy(dst + first, data.data(), chunk - first);
        }
        return chunk;
    }

    void markFinished() {
        std::lock_guard<std::mutex> lock(mu);
        finished = true;
        cvRead.notify_all();
        cvWrite.notify_all();
    }

    void markFailed(const std::string& err) {
        std::lock_guard<std::mutex> lock(mu);
        failed = true;
        finished = true;
        error = err;
        cvRead.notify_all();
        cvWrite.notify_all();
    }

    void markAborted() {
        std::lock_guard<std::mutex> lock(mu);
        aborted = true;
        finished = true;
        cvRead.notify_all();
        cvWrite.notify_all();
    }
};

// Fila circular de áudio PCM 48kHz estéreo S16 (evita travar decodificador de vídeo)
struct PcmAudioRing {
    std::mutex mu;
    std::condition_variable cv;
    std::vector<int16_t> samples; // pares L/R
    size_t head = 0; // em frames
    size_t tail = 0; // em frames
    size_t count = 0; // em frames
    bool aborted = false;
    bool finished = false;

    PcmAudioRing() : samples(kAudioPcmCapFrames * 2) {}

    void pushFrames(const int16_t* stereoS16, size_t frames) {
        std::lock_guard<std::mutex> lock(mu);
        if (aborted || frames == 0) return;
        // Se estiver quase cheio, descarta excesso antigo para manter sincronia
        if (count + frames > kAudioPcmCapFrames) {
            size_t drop = (count + frames) - kAudioPcmCapFrames;
            if (drop >= count) {
                head = tail;
                count = 0;
            } else {
                head = (head + drop) % kAudioPcmCapFrames;
                count -= drop;
            }
        }
        size_t toWrite = std::min(frames, kAudioPcmCapFrames - count);
        size_t first = std::min(toWrite, kAudioPcmCapFrames - tail);
        std::memcpy(samples.data() + tail * 2, stereoS16, first * 2 * sizeof(int16_t));
        if (toWrite > first) {
            std::memcpy(samples.data(), stereoS16 + first * 2, (toWrite - first) * 2 * sizeof(int16_t));
        }
        tail = (tail + toWrite) % kAudioPcmCapFrames;
        count += toWrite;
        cv.notify_all();
    }

    size_t popFrames(int16_t* outStereoS16, size_t maxFrames) {
        std::unique_lock<std::mutex> lock(mu);
        cv.wait(lock, [&]() { return aborted || finished || count > 0; });
        if (aborted || count == 0) return 0;
        size_t chunk = std::min(maxFrames, count);
        size_t first = std::min(chunk, kAudioPcmCapFrames - head);
        std::memcpy(outStereoS16, samples.data() + head * 2, first * 2 * sizeof(int16_t));
        if (chunk > first) {
            std::memcpy(outStereoS16 + first * 2, samples.data(), (chunk - first) * 2 * sizeof(int16_t));
        }
        head = (head + chunk) % kAudioPcmCapFrames;
        count -= chunk;
        return chunk;
    }

    void clear() {
        std::lock_guard<std::mutex> lock(mu);
        head = 0;
        tail = 0;
        count = 0;
    }

    void stop(bool abortFlag) {
        std::lock_guard<std::mutex> lock(mu);
        if (abortFlag) aborted = true;
        finished = true;
        cv.notify_all();
    }
};

// Parser leve de WebVTT para legendas
double parseVttTimestamp(const std::string& ts) {
    int h = 0, m = 0, s = 0, ms = 0;
    std::string clean = ts;
    for (char& c : clean) {
        if (c == ',') c = '.';
    }
    if (std::sscanf(clean.c_str(), "%d:%d:%d.%d", &h, &m, &s, &ms) == 4) {
        return h * 3600.0 + m * 60.0 + s + ms / 1000.0;
    }
    if (std::sscanf(clean.c_str(), "%d:%d.%d", &m, &s, &ms) == 3) {
        return m * 60.0 + s + ms / 1000.0;
    }
    return -1.0;
}

std::string stripHtmlTags(const std::string& in) {
    std::string out;
    out.reserve(in.size());
    bool inTag = false;
    for (char c : in) {
        if (c == '<') { inTag = true; continue; }
        if (c == '>') { inTag = false; continue; }
        if (!inTag) out.push_back(c);
    }
    return out;
}

std::vector<SubtitleCue> parseWebVtt(const std::string& raw) {
    std::vector<SubtitleCue> cues;
    size_t pos = 0;
    auto nextLine = [&](std::string& line) -> bool {
        if (pos >= raw.size()) return false;
        size_t nl = raw.find('\n', pos);
        if (nl == std::string::npos) {
            line = raw.substr(pos);
            pos = raw.size();
        } else {
            line = raw.substr(pos, nl - pos);
            pos = nl + 1;
        }
        while (!line.empty() && (line.back() == '\r' || line.back() == ' ' || line.back() == '\t')) {
            line.pop_back();
        }
        return true;
    };

    std::string line;
    while (nextLine(line)) {
        size_t arrow = line.find("-->");
        if (arrow == std::string::npos) continue;
        std::string left = line.substr(0, arrow);
        std::string right = line.substr(arrow + 3);
        while (!left.empty() && left.front() == ' ') left.erase(left.begin());
        while (!left.empty() && left.back() == ' ') left.pop_back();
        while (!right.empty() && right.front() == ' ') right.erase(right.begin());
        size_t sp = right.find(' ');
        if (sp != std::string::npos) right = right.substr(0, sp);

        double t0 = parseVttTimestamp(left);
        double t1 = parseVttTimestamp(right);
        if (t0 < 0.0 || t1 <= t0) continue;

        std::string text;
        std::string tl;
        while (nextLine(tl)) {
            if (tl.empty()) break;
            if (!text.empty()) text.push_back('\n');
            text += stripHtmlTags(tl);
        }
        if (!text.empty()) {
            cues.push_back(SubtitleCue{t0, t1, std::move(text)});
        }
    }
    return cues;
}

} // namespace

VideoEngine::VideoEngine(phaudio::AudioEngine* audioEngine)
    : audioEngine_(audioEngine) {
    workerThread_ = std::thread(&VideoEngine::workerLoop, this);
}

VideoEngine::~VideoEngine() {
    quit_.store(true);
    generation_.fetch_add(1);
    if (workerThread_.joinable()) {
        workerThread_.join();
    }
}

void VideoEngine::startVideo(const std::string& baseStreamUrl,
                             const std::string& infoUrl,
                             const std::string& subtitleUrl,
                             double startSec) {
    uint64_t nextGen = generation_.fetch_add(1) + 1;
    if (startSec < 0.0) startSec = 0.0;

    isActive_.store(true);
    isPlaying_.store(false);
    isPaused_.store(false);
    isBuffering_.store(true);
    videoEnded_.store(false);
    positionSec_.store(startSec);
    durationSec_.store(0.0);

    {
        std::lock_guard<std::mutex> lock(stateMutex_);
        baseStreamUrl_ = baseStreamUrl;
        infoUrl_ = infoUrl;
        subtitleUrl_ = subtitleUrl;
        errorMessage_.clear();
        subtitles_.clear();
    }
    {
        std::lock_guard<std::mutex> lock(frameMutex_);
        framePixels_.clear();
        frameW_ = 0;
        frameH_ = 0;
    }
    {
        std::lock_guard<std::mutex> lock(jobMutex_);
        pendingJob_ = PlayJob{nextGen, baseStreamUrl, infoUrl, subtitleUrl, startSec, true};
        hasPendingJob_ = true;
    }
}

void VideoEngine::stop() {
    generation_.fetch_add(1);
    isActive_.store(false);
    isPlaying_.store(false);
    isPaused_.store(false);
    isBuffering_.store(false);
    videoEnded_.store(false);
    positionSec_.store(0.0);
    if (audioEngine_) {
        audioEngine_->flushExternalPcm();
    }
}

void VideoEngine::togglePause() {
    if (!isActive_.load()) return;
    isPaused_.store(!isPaused_.load());
}

void VideoEngine::seekRelative(double deltaSec) {
    if (!isActive_.load()) return;
    double cur = positionSec_.load();
    double dur = durationSec_.load();
    double target = cur + deltaSec;
    if (target < 0.0) target = 0.0;
    if (dur > 2.0 && target > dur - 2.0) target = dur - 2.0;

    std::string baseUrl, infoU, subU;
    {
        std::lock_guard<std::mutex> lock(stateMutex_);
        baseUrl = baseStreamUrl_;
        infoU = infoUrl_;
        subU = subtitleUrl_;
        errorMessage_.clear();
    }
    if (baseUrl.empty()) return;

    uint64_t nextGen = generation_.fetch_add(1) + 1;
    isBuffering_.store(true);
    isPlaying_.store(false);
    isPaused_.store(false);
    videoEnded_.store(false);
    positionSec_.store(target);

    {
        std::lock_guard<std::mutex> lock(jobMutex_);
        pendingJob_ = PlayJob{nextGen, baseUrl, infoU, subU, target, false};
        hasPendingJob_ = true;
    }
}

VideoSnapshot VideoEngine::getSnapshot() const {
    VideoSnapshot s;
    s.isActive = isActive_.load();
    s.isPlaying = isPlaying_.load();
    s.isPaused = isPaused_.load();
    s.isBuffering = isBuffering_.load();
    s.videoEnded = videoEnded_.load();
    s.positionSec = positionSec_.load();
    s.durationSec = durationSec_.load();
    s.generation = generation_.load();
    {
        std::lock_guard<std::mutex> lock(frameMutex_);
        s.videoWidth = frameW_;
        s.videoHeight = frameH_;
        s.frameSeq = frameSeq_;
    }
    {
        std::lock_guard<std::mutex> lock(stateMutex_);
        s.errorMessage = errorMessage_;
        s.hasSubtitles = !subtitles_.empty();
        if (subtitlesEnabled_.load() && !subtitles_.empty()) {
            double pos = s.positionSec;
            for (const auto& cue : subtitles_) {
                if (pos >= cue.startSec && pos <= cue.endSec) {
                    s.activeSubtitle = cue.text;
                    break;
                }
            }
        }
    }
    return s;
}

bool VideoEngine::copyLatestFrame(std::vector<uint32_t>& outPixels, int& outW, int& outH) const {
    std::lock_guard<std::mutex> lock(frameMutex_);
    if (frameW_ <= 0 || frameH_ <= 0 || framePixels_.empty()) {
        return false;
    }
    outW = frameW_;
    outH = frameH_;
    outPixels = framePixels_;
    return true;
}

void VideoEngine::workerLoop() {
    while (!quit_.load()) {
        PlayJob job;
        bool hasJob = false;
        {
            std::lock_guard<std::mutex> lock(jobMutex_);
            if (hasPendingJob_) {
                job = pendingJob_;
                hasPendingJob_ = false;
                hasJob = true;
            }
        }
        if (hasJob) {
            if (job.generation == generation_.load()) {
                runVideoJob(job);
            }
        } else {
            sceKernelUsleep(16000);
        }
    }
}

void VideoEngine::loadMetadataAndSubtitles(uint64_t gen, const std::string& infoUrl, const std::string& subtitleUrl) {
    if (!infoUrl.empty() && !quit_.load() && generation_.load() == gen) {
        auto r = phnet::HttpClient::get(infoUrl, 512 * 1024);
        if (r.ok() && generation_.load() == gen) {
            phjson::Value j;
            if (phjson::parse(r.body, j)) {
                double dur = j.getNumber("duration", 0.0);
                if (dur > 0.5) {
                    durationSec_.store(dur);
                }
            }
        }
    }
    if (!subtitleUrl.empty() && !quit_.load() && generation_.load() == gen) {
        auto r = phnet::HttpClient::get(subtitleUrl, 2 * 1024 * 1024);
        if (r.ok() && generation_.load() == gen && !r.body.empty()) {
            auto cues = parseWebVtt(r.body);
            std::lock_guard<std::mutex> lock(stateMutex_);
            subtitles_ = std::move(cues);
        }
    }
}

void VideoEngine::runVideoJob(const PlayJob& job) {
    // Dispara busca assíncrona de duração e legenda sem atrasar o início do vídeo
    std::thread metaThread;
    if (job.fetchMeta && (!job.infoUrl.empty() || !job.subtitleUrl.empty())) {
        metaThread = std::thread(&VideoEngine::loadMetadataAndSubtitles, this, job.generation, job.infoUrl, job.subtitleUrl);
    }

    char tBuf[64];
    std::snprintf(tBuf, sizeof(tBuf), "%.2f", job.startSec);
    std::string streamUrl = job.baseStreamUrl;
    if (streamUrl.find('?') == std::string::npos) streamUrl += "?";
    else streamUrl += "&";
    streamUrl += "transcode=ps4&t=" + std::string(tBuf);

    auto netRing = std::make_shared<ByteRing>();
    auto httpStream = std::make_shared<phnet::HttpStream>();

    std::thread netThread([this, job, streamUrl, netRing, httpStream]() {
        std::string err;
        if (!httpStream->open(streamUrl, err, nullptr)) {
            netRing->markFailed(err.empty() ? "Falha ao abrir stream de video (verifique FFmpeg no servidor)" : err);
            return;
        }
        uint8_t chunk[32768];
        while (!quit_.load() && generation_.load() == job.generation) {
            int n = httpStream->read(chunk, sizeof(chunk));
            if (n <= 0) break;
            if (!netRing->push(chunk, static_cast<size_t>(n))) break;
        }
        httpStream->close();
        netRing->markFinished();
    });

    auto stopNet = [&]() {
        netRing->markAborted();
        httpStream->abort();
        if (netThread.joinable()) netThread.join();
    };

    // Pré-buffer inicial para garantir início suave
    bool ready = false;
    std::string dlErr;
    while (!quit_.load() && generation_.load() == job.generation) {
        bool done = false;
        {
            std::lock_guard<std::mutex> lock(netRing->mu);
            if (netRing->count >= kVideoPrebuffer || netRing->finished || netRing->aborted) {
                ready = (netRing->count > 0 && !netRing->aborted);
                dlErr = netRing->error;
                done = true;
            }
        }
        if (done) break;
        sceKernelUsleep(20000);
    }

    if (quit_.load() || generation_.load() != job.generation) {
        stopNet();
        if (metaThread.joinable()) metaThread.join();
        return;
    }

    if (!ready) {
        stopNet();
        if (metaThread.joinable()) metaThread.join();
        if (generation_.load() == job.generation) {
            isBuffering_.store(false);
            isPlaying_.store(false);
            std::lock_guard<std::mutex> lock(stateMutex_);
            errorMessage_ = dlErr.empty() ? "Nao foi possivel reproduzir o video (verifique FFmpeg no servidor)" : dlErr;
        }
        return;
    }

    // Thread dedicada para enviar PCM 48kHz ao libSceAudioOut sem travar a decodificação de vídeo
    auto audioRing = std::make_shared<PcmAudioRing>();
    std::thread audioOutThread([this, job, audioRing]() {
        std::vector<int16_t> block(512 * 2);
        while (!quit_.load() && generation_.load() == job.generation) {
            if (isPaused_.load()) {
                sceKernelUsleep(16000);
                continue;
            }
            size_t got = audioRing->popFrames(block.data(), 512);
            if (got == 0) break;
            if (audioEngine_ && !quit_.load() && generation_.load() == job.generation) {
                audioEngine_->writePcm48kStereo(block.data(), got);
            }
        }
    });

    struct DecodeCtx {
        VideoEngine* self = nullptr;
        std::shared_ptr<ByteRing> netRing;
        std::shared_ptr<PcmAudioRing> audioRing;
        uint64_t jobGen = 0;
        std::vector<uint32_t> scratchFrame;
        std::vector<int16_t> scratchPcm;
        int audioRate = 48000;
    };

    DecodeCtx ctx;
    ctx.self = this;
    ctx.netRing = netRing;
    ctx.audioRing = audioRing;
    ctx.jobGen = job.generation;

    auto loadCallback = [](plm_buffer_t* buf, void* user) {
        auto* c = static_cast<DecodeCtx*>(user);
        if (!c || !c->netRing) return;
        plm_buffer_discard_read_bytes(buf);
        if (c->self->quit_.load() || c->self->generation_.load() != c->jobGen) {
            plm_buffer_signal_end(buf);
            return;
        }
        size_t want = buf->capacity - buf->length;
        if (want == 0) return;
        uint8_t tmp[32768];
        size_t totalPushed = 0;
        while (want > 0) {
            if (c->self->quit_.load() || c->self->generation_.load() != c->jobGen) {
                plm_buffer_signal_end(buf);
                return;
            }
            size_t chunkReq = std::min(want, sizeof(tmp));
            size_t n = c->netRing->pop(tmp, chunkReq);
            if (n == 0) {
                if (totalPushed == 0) plm_buffer_signal_end(buf);
                break;
            }
            plm_buffer_write(buf, tmp, n);
            totalPushed += n;
            want -= n;
            if (totalPushed >= 65536) break;
        }
    };

    auto videoCallback = [](plm_t* /*plm*/, plm_frame_t* frame, void* user) {
        auto* c = static_cast<DecodeCtx*>(user);
        if (!c || !frame || frame->width == 0 || frame->height == 0) return;
        int w = static_cast<int>(frame->width);
        int h = static_cast<int>(frame->height);
        c->scratchFrame.resize(static_cast<size_t>(w * h));
        plm_frame_to_bgra(frame, reinterpret_cast<uint8_t*>(c->scratchFrame.data()), w * 4);
        {
            std::lock_guard<std::mutex> lock(c->self->frameMutex_);
            c->self->frameW_ = w;
            c->self->frameH_ = h;
            c->self->framePixels_.swap(c->scratchFrame);
            c->self->frameSeq_++;
        }
    };

    auto audioCallback = [](plm_t* plm, plm_samples_t* samples, void* user) {
        auto* c = static_cast<DecodeCtx*>(user);
        if (!c || !samples || samples->count == 0) return;
        int sr = plm_get_samplerate(plm);
        if (sr <= 0) sr = 48000;
        size_t inFrames = static_cast<size_t>(samples->count);
        if (sr == 48000) {
            c->scratchPcm.resize(inFrames * 2);
            for (size_t i = 0; i < inFrames; ++i) {
                c->scratchPcm[i * 2] = floatToS16(samples->interleaved[i * 2]);
                c->scratchPcm[i * 2 + 1] = floatToS16(samples->interleaved[i * 2 + 1]);
            }
            c->audioRing->pushFrames(c->scratchPcm.data(), inFrames);
        } else {
            double ratio = 48000.0 / static_cast<double>(sr);
            size_t outFrames = std::max<size_t>(1, static_cast<size_t>(inFrames * ratio));
            c->scratchPcm.resize(outFrames * 2);
            for (size_t i = 0; i < outFrames; ++i) {
                double srcPos = static_cast<double>(i) / ratio;
                size_t i0 = std::min(inFrames - 1, static_cast<size_t>(srcPos));
                c->scratchPcm[i * 2] = floatToS16(samples->interleaved[i0 * 2]);
                c->scratchPcm[i * 2 + 1] = floatToS16(samples->interleaved[i0 * 2 + 1]);
            }
            c->audioRing->pushFrames(c->scratchPcm.data(), outFrames);
        }
    };

    // Captura os primeiros bytes recebidos para diagnóstico preciso caso o cabeçalho MPEG-1 falhe
    uint8_t firstBytes[64] = {};
    size_t firstBytesLen = netRing->peek(firstBytes, sizeof(firstBytes));

    plm_buffer_t* plmBuf = plm_buffer_create_with_capacity(512 * 1024);
    plm_buffer_set_load_callback(plmBuf, loadCallback, &ctx);
    plm_t* plm = plm_create_with_buffer(plmBuf, 1);

    bool hasHeaders = false;
    if (plm) {
        for (int attempt = 0; attempt < 20 && !quit_.load() && generation_.load() == job.generation; ++attempt) {
            if (plm_has_headers(plm)) {
                hasHeaders = true;
                break;
            }
            if (plm_has_ended(plm)) {
                break;
            }
            sceKernelUsleep(25000);
        }
    }

    if (!plm || !hasHeaders) {
        if (plm) plm_destroy(plm);
        audioRing->stop(true);
        if (audioOutThread.joinable()) audioOutThread.join();
        stopNet();
        if (metaThread.joinable()) metaThread.join();
        if (generation_.load() == job.generation) {
            isBuffering_.store(false);
            isPlaying_.store(false);
            std::string diagMsg = "Cabecalho MPEG-1 invalido (verifique FFmpeg e atualize api.php no servidor)";
            if (firstBytesLen >= 8 && std::memcmp(firstBytes + 4, "ftyp", 4) == 0) {
                diagMsg = "Servidor enviou MP4 sem transcodificacao PS4 (atualize api.php no servidor)";
            } else if (firstBytesLen >= 4 &&
                       ((firstBytes[0] == 0x1A && firstBytes[1] == 0x45 && firstBytes[2] == 0xDF && firstBytes[3] == 0xA3) ||
                        std::memcmp(firstBytes, "RIFF", 4) == 0)) {
                diagMsg = "Servidor enviou video sem transcodificacao PS4 (atualize api.php no servidor)";
            } else if (firstBytesLen >= 4) {
                bool printable = true;
                std::string textHint;
                for (size_t i = 0; i < firstBytesLen && i < 60; ++i) {
                    uint8_t b = firstBytes[i];
                    if (b == '\r' || b == '\n' || b == '\t') {
                        if (!textHint.empty() && textHint.back() != ' ') textHint.push_back(' ');
                    } else if (b >= 32 && b < 127) {
                        textHint.push_back(static_cast<char>(b));
                    } else {
                        printable = false;
                        break;
                    }
                }
                if (printable && textHint.size() >= 6) {
                    diagMsg = "Resposta invalida do servidor: " + textHint;
                }
            }
            std::lock_guard<std::mutex> lock(stateMutex_);
            errorMessage_ = diagMsg;
        }
        return;
    }

    plm_set_loop(plm, 0);
    plm_set_video_enabled(plm, 1);
    plm_set_audio_enabled(plm, 1);
    plm_set_audio_lead_time(plm, 0.12);
    plm_set_video_decode_callback(plm, videoCallback, &ctx);
    plm_set_audio_decode_callback(plm, audioCallback, &ctx);

    isBuffering_.store(false);
    isPlaying_.store(true);

    uint64_t lastUs = sceKernelGetProcessTime();
    bool naturalEnd = false;

    while (!quit_.load() && generation_.load() == job.generation) {
        if (isPaused_.load()) {
            isPlaying_.store(false);
            lastUs = sceKernelGetProcessTime();
            sceKernelUsleep(16000);
            continue;
        }
        isPlaying_.store(true);

        uint64_t nowUs = sceKernelGetProcessTime();
        double dt = static_cast<double>(nowUs - lastUs) / 1000000.0;
        lastUs = nowUs;
        if (dt < 0.0) dt = 0.0;
        if (dt > 0.1) dt = 0.1;

        if (dt > 0.001) {
            plm_decode(plm, dt);
            positionSec_.store(job.startSec + plm_get_time(plm));
        }

        if (plm_has_ended(plm)) {
            naturalEnd = true;
            break;
        }
        sceKernelUsleep(8000);
    }

    plm_destroy(plm);
    audioRing->stop(true);
    if (audioOutThread.joinable()) audioOutThread.join();
    if (audioEngine_) audioEngine_->flushExternalPcm();
    stopNet();
    if (metaThread.joinable()) metaThread.join();

    if (generation_.load() == job.generation) {
        isPlaying_.store(false);
        isBuffering_.store(false);
        if (naturalEnd) {
            videoEnded_.store(true);
        }
    }
}

} // namespace phvideo
