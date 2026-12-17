#include "audio_engine.hpp"
#include "http_client.hpp"

#include <algorithm>
#include <cmath>
#include <condition_variable>
#include <cstring>
#include <memory>
#include <vector>

#include <orbis/AudioOut.h>
#include <orbis/UserService.h>
#include <orbis/libkernel.h>

#define DR_MP3_IMPLEMENTATION
#define DR_MP3_NO_STDIO
#include "third_party/dr_mp3.h"

#define DR_FLAC_IMPLEMENTATION
#define DR_FLAC_NO_STDIO
#include "third_party/dr_flac.h"

#define DR_WAV_IMPLEMENTATION
#define DR_WAV_NO_STDIO
#include "third_party/dr_wav.h"

namespace phaudio {

namespace {

constexpr uint32_t kOutSampleRate = 48000;
constexpr uint32_t kOutGrainFrames = 512; // ~10.67 ms por bloco (multiplo de 256 exigido pelo PS4)
constexpr size_t kMaxTrackBytes = 128 * 1024 * 1024;
constexpr size_t kPrebufferBytes = 96 * 1024;

inline int16_t clampS16(float v) {
    if (v > 32767.0f) return 32767;
    if (v < -32768.0f) return -32768;
    return static_cast<int16_t>(v);
}

// Buffer progressivo thread-safe: permite tocar quase imediatamente e fazer seek (-10s / +10s)
struct ProgressiveBuffer {
    std::mutex mu;
    std::condition_variable cv;
    std::vector<uint8_t> data;
    uint64_t expectedSize = 0;
    bool finished = false;
    bool failed = false;
    bool aborted = false;
    std::string error;

    void append(const uint8_t* ptr, size_t n) {
        std::lock_guard<std::mutex> lock(mu);
        if (aborted) return;
        if (data.size() + n > kMaxTrackBytes) {
            n = (data.size() < kMaxTrackBytes) ? (kMaxTrackBytes - data.size()) : 0;
        }
        if (n > 0) {
            data.insert(data.end(), ptr, ptr + n);
        }
        cv.notify_all();
    }

    void markFinished() {
        std::lock_guard<std::mutex> lock(mu);
        finished = true;
        cv.notify_all();
    }

    void markFailed(const std::string& err) {
        std::lock_guard<std::mutex> lock(mu);
        failed = true;
        finished = true;
        error = err;
        cv.notify_all();
    }

    void markAborted() {
        std::lock_guard<std::mutex> lock(mu);
        aborted = true;
        finished = true;
        cv.notify_all();
    }

    bool waitForAtLeast(size_t targetBytes) {
        std::unique_lock<std::mutex> lock(mu);
        cv.wait(lock, [&]() {
            return aborted || finished || data.size() >= targetBytes;
        });
        return !aborted && (!failed || !data.empty());
    }

    size_t readAt(size_t offset, void* dst, size_t bytesWanted) {
        std::unique_lock<std::mutex> lock(mu);
        cv.wait(lock, [&]() {
            return aborted || finished || data.size() > offset;
        });
        if (aborted) return 0;
        if (offset >= data.size()) return 0;
        size_t avail = data.size() - offset;
        size_t toRead = std::min(avail, bytesWanted);
        std::memcpy(dst, data.data() + offset, toRead);
        return toRead;
    }

    bool seekTo(size_t& cursor, int64_t offset, int origin) {
        std::unique_lock<std::mutex> lock(mu);
        int64_t target = 0;
        if (origin == 0) { // SEEK_SET
            target = offset;
        } else if (origin == 1) { // SEEK_CUR
            target = static_cast<int64_t>(cursor) + offset;
        } else if (origin == 2) { // SEEK_END
            // Aguarda terminar apenas se nao soubermos o tamanho total
            if (expectedSize > 0) {
                target = static_cast<int64_t>(expectedSize) + offset;
            } else {
                cv.wait(lock, [&]() { return aborted || finished; });
                if (aborted) return false;
                target = static_cast<int64_t>(data.size()) + offset;
            }
        }
        if (target < 0) return false;
        size_t targetU = static_cast<size_t>(target);
        cv.wait(lock, [&]() {
            return aborted || finished || data.size() >= targetU;
        });
        if (aborted) return false;
        if (targetU > data.size()) targetU = data.size();
        cursor = targetU;
        return true;
    }
};

struct ProgCursor {
    std::shared_ptr<ProgressiveBuffer> buf;
    size_t pos = 0;
};

// Callbacks dr_mp3 sobre ProgressiveBuffer
size_t mp3ProgRead(void* pUserData, void* pBufferOut, size_t bytesToRead) {
    auto* c = static_cast<ProgCursor*>(pUserData);
    size_t n = c->buf->readAt(c->pos, pBufferOut, bytesToRead);
    c->pos += n;
    return n;
}

drmp3_bool32 mp3ProgSeek(void* pUserData, int offset, drmp3_seek_origin origin) {
    auto* c = static_cast<ProgCursor*>(pUserData);
    int o = 0;
    if (origin == DRMP3_SEEK_CUR) o = 1;
    else if (origin == DRMP3_SEEK_END) o = 2;
    return c->buf->seekTo(c->pos, offset, o) ? DRMP3_TRUE : DRMP3_FALSE;
}

drmp3_bool32 mp3ProgTell(void* pUserData, drmp3_int64* pCursor) {
    auto* c = static_cast<ProgCursor*>(pUserData);
    if (pCursor) *pCursor = static_cast<drmp3_int64>(c->pos);
    return DRMP3_TRUE;
}

// Callbacks dr_flac sobre ProgressiveBuffer
size_t flacProgRead(void* pUserData, void* pBufferOut, size_t bytesToRead) {
    auto* c = static_cast<ProgCursor*>(pUserData);
    size_t n = c->buf->readAt(c->pos, pBufferOut, bytesToRead);
    c->pos += n;
    return n;
}

drflac_bool32 flacProgSeek(void* pUserData, int offset, drflac_seek_origin origin) {
    auto* c = static_cast<ProgCursor*>(pUserData);
    int o = 0;
    if (origin == DRFLAC_SEEK_CUR) o = 1;
    else if (origin == DRFLAC_SEEK_END) o = 2;
    return c->buf->seekTo(c->pos, offset, o) ? DRFLAC_TRUE : DRFLAC_FALSE;
}

drflac_bool32 flacProgTell(void* pUserData, drflac_int64* pCursor) {
    auto* c = static_cast<ProgCursor*>(pUserData);
    if (pCursor) *pCursor = static_cast<drflac_int64>(c->pos);
    return DRFLAC_TRUE;
}

// Callbacks dr_wav sobre ProgressiveBuffer
size_t wavProgRead(void* pUserData, void* pBufferOut, size_t bytesToRead) {
    auto* c = static_cast<ProgCursor*>(pUserData);
    size_t n = c->buf->readAt(c->pos, pBufferOut, bytesToRead);
    c->pos += n;
    return n;
}

drwav_bool32 wavProgSeek(void* pUserData, int offset, drwav_seek_origin origin) {
    auto* c = static_cast<ProgCursor*>(pUserData);
    int o = 0;
    if (origin == DRWAV_SEEK_CUR) o = 1;
    else if (origin == DRWAV_SEEK_END) o = 2;
    return c->buf->seekTo(c->pos, offset, o) ? DRWAV_TRUE : DRWAV_FALSE;
}

drwav_bool32 wavProgTell(void* pUserData, drwav_int64* pCursor) {
    auto* c = static_cast<ProgCursor*>(pUserData);
    if (pCursor) *pCursor = static_cast<drwav_int64>(c->pos);
    return DRWAV_TRUE;
}

// Buffer circular thread-safe para rádios ao vivo (absorve jitter de rede e cancela instantaneamente)
struct LiveRingBuffer {
    static constexpr size_t kCap = 512 * 1024;
    std::mutex mu;
    std::condition_variable cvRead;
    std::condition_variable cvWrite;
    std::vector<uint8_t> buf;
    size_t head = 0;
    size_t tail = 0;
    size_t count = 0;
    bool finished = false;
    bool failed = false;
    bool aborted = false;
    std::string error;

    LiveRingBuffer() : buf(kCap) {}

    bool push(const uint8_t* src, size_t n) {
        size_t off = 0;
        while (off < n) {
            std::unique_lock<std::mutex> lock(mu);
            cvWrite.wait(lock, [&]() { return aborted || count < kCap; });
            if (aborted) return false;
            size_t freeSpace = kCap - count;
            size_t chunk = std::min(n - off, freeSpace);
            size_t first = std::min(chunk, kCap - tail);
            std::memcpy(buf.data() + tail, src + off, first);
            if (chunk > first) {
                std::memcpy(buf.data(), src + off + first, chunk - first);
            }
            tail = (tail + chunk) % kCap;
            count += chunk;
            off += chunk;
            cvRead.notify_all();
        }
        return true;
    }

    size_t pop(uint8_t* dst, size_t maxBytes) {
        std::unique_lock<std::mutex> lock(mu);
        cvRead.wait(lock, [&]() { return aborted || finished || count > 0; });
        if (aborted || count == 0) return 0;
        size_t chunk = std::min(maxBytes, count);
        size_t first = std::min(chunk, kCap - head);
        std::memcpy(dst, buf.data() + head, first);
        if (chunk > first) {
            std::memcpy(dst + first, buf.data(), chunk - first);
        }
        head = (head + chunk) % kCap;
        count -= chunk;
        cvWrite.notify_all();
        return chunk;
    }

    size_t peek(uint8_t* dst, size_t maxBytes) {
        std::lock_guard<std::mutex> lock(mu);
        size_t chunk = std::min(maxBytes, count);
        size_t first = std::min(chunk, kCap - head);
        if (first > 0) std::memcpy(dst, buf.data() + head, first);
        if (chunk > first) std::memcpy(dst + first, buf.data(), chunk - first);
        return chunk;
    }

    bool waitForPrebuffer(size_t minBytes) {
        std::unique_lock<std::mutex> lock(mu);
        cvRead.wait(lock, [&]() { return aborted || finished || count >= minBytes; });
        return !aborted && count > 0;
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

struct LiveStreamCtx {
    std::shared_ptr<LiveRingBuffer> ring;
    std::atomic<uint64_t>* globalGen = nullptr;
    uint64_t jobGen = 0;
    std::atomic<bool>* quit = nullptr;
};

size_t mp3LiveRead(void* pUserData, void* pBufferOut, size_t bytesToRead) {
    auto* ctx = static_cast<LiveStreamCtx*>(pUserData);
    if (!ctx || !ctx->ring || ctx->quit->load() || ctx->globalGen->load() != ctx->jobGen) {
        return 0;
    }
    uint8_t* dst = static_cast<uint8_t*>(pBufferOut);
    size_t got = 0;
    while (got < bytesToRead) {
        if (ctx->quit->load() || ctx->globalGen->load() != ctx->jobGen) break;
        size_t n = ctx->ring->pop(dst + got, bytesToRead - got);
        if (n == 0) break;
        got += n;
        if (got >= 2048) break;
    }
    return got;
}

drmp3_bool32 mp3LiveSeek(void* /*pUserData*/, int /*offset*/, drmp3_seek_origin /*origin*/) {
    return DRMP3_FALSE;
}

enum class AudioCodec { Mp3, Flac, Wav };

AudioCodec detectCodec(const std::vector<uint8_t>& header, const std::string& fileHint) {
    if (header.size() >= 4) {
        if (header[0] == 'f' && header[1] == 'L' && header[2] == 'a' && header[3] == 'C') {
            return AudioCodec::Flac;
        }
        if (header.size() >= 12 &&
            header[0] == 'R' && header[1] == 'I' && header[2] == 'F' && header[3] == 'F' &&
            header[8] == 'W' && header[9] == 'A' && header[10] == 'V' && header[11] == 'E') {
            return AudioCodec::Wav;
        }
    }
    std::string low = fileHint;
    for (char& ch : low) {
        if (ch >= 'A' && ch <= 'Z') ch = static_cast<char>(ch - 'A' + 'a');
    }
    if (low.size() >= 5 && low.substr(low.size() - 5) == ".flac") return AudioCodec::Flac;
    if (low.size() >= 4 && low.substr(low.size() - 4) == ".wav") return AudioCodec::Wav;
    return AudioCodec::Mp3;
}

// Reamostrador linear para 48000 Hz estéreo S16 compatível com libSceAudioOut do PS4
class LinearResampler {
public:
    void reset(uint32_t inRate, uint32_t inChannels) {
        inRate_ = (inRate > 0) ? inRate : kOutSampleRate;
        inChannels_ = (inChannels > 0) ? inChannels : 2;
        step_ = static_cast<double>(inRate_) / static_cast<double>(kOutSampleRate);
        frac_ = 0.0;
        hasPrev_ = false;
        prevL_ = 0.0f;
        prevR_ = 0.0f;
        outBuf_.clear();
        outBuf_.reserve(kOutGrainFrames * 2);
    }

    template <typename EmitFn>
    void pushFrames(const int16_t* interleaved, size_t frameCount, float volume, EmitFn&& emitBlock) {
        if (frameCount == 0) return;

        auto getL = [&](size_t idx) -> float {
            return static_cast<float>(interleaved[idx * inChannels_]);
        };
        auto getR = [&](size_t idx) -> float {
            if (inChannels_ >= 2) return static_cast<float>(interleaved[idx * inChannels_ + 1]);
            return static_cast<float>(interleaved[idx * inChannels_]);
        };

        if (inRate_ == kOutSampleRate) {
            for (size_t i = 0; i < frameCount; ++i) {
                outBuf_.push_back(clampS16(getL(i) * volume));
                outBuf_.push_back(clampS16(getR(i) * volume));
                if (outBuf_.size() >= kOutGrainFrames * 2) {
                    emitBlock(outBuf_.data(), kOutGrainFrames);
                    outBuf_.clear();
                }
            }
            return;
        }

        double pos = frac_;
        while (pos < static_cast<double>(frameCount)) {
            float l = 0.0f;
            float r = 0.0f;
            if (pos < 0.0) {
                double t = pos + 1.0;
                float l0 = hasPrev_ ? prevL_ : getL(0);
                float r0 = hasPrev_ ? prevR_ : getR(0);
                l = static_cast<float>(l0 + (getL(0) - l0) * t);
                r = static_cast<float>(r0 + (getR(0) - r0) * t);
            } else {
                size_t i0 = static_cast<size_t>(pos);
                size_t i1 = std::min(i0 + 1, frameCount - 1);
                double t = pos - static_cast<double>(i0);
                l = static_cast<float>(getL(i0) + (getL(i1) - getL(i0)) * t);
                r = static_cast<float>(getR(i0) + (getR(i1) - getR(i0)) * t);
            }

            outBuf_.push_back(clampS16(l * volume));
            outBuf_.push_back(clampS16(r * volume));
            if (outBuf_.size() >= kOutGrainFrames * 2) {
                emitBlock(outBuf_.data(), kOutGrainFrames);
                outBuf_.clear();
            }
            pos += step_;
        }

        prevL_ = getL(frameCount - 1);
        prevR_ = getR(frameCount - 1);
        hasPrev_ = true;
        frac_ = pos - static_cast<double>(frameCount);
    }

    template <typename EmitFn>
    void flush(EmitFn&& emitBlock) {
        if (!outBuf_.empty()) {
            while (outBuf_.size() < kOutGrainFrames * 2) {
                outBuf_.push_back(0);
            }
            emitBlock(outBuf_.data(), kOutGrainFrames);
            outBuf_.clear();
        }
    }

private:
    uint32_t inRate_ = kOutSampleRate;
    uint32_t inChannels_ = 2;
    double step_ = 1.0;
    double frac_ = 0.0;
    bool hasPrev_ = false;
    float prevL_ = 0.0f;
    float prevR_ = 0.0f;
    std::vector<int16_t> outBuf_;
};

} // namespace

AudioEngine::AudioEngine() = default;

AudioEngine::~AudioEngine() {
    shutdown();
}

bool AudioEngine::init() {
    if (initialized_.load()) return true;

    if (sceAudioOutInit() < 0) {
        return false;
    }

    audioPort_ = sceAudioOutOpen(
        ORBIS_USER_SERVICE_USER_ID_SYSTEM,
        ORBIS_AUDIO_OUT_PORT_TYPE_MAIN,
        0,
        kOutGrainFrames,
        kOutSampleRate,
        ORBIS_AUDIO_OUT_PARAM_FORMAT_S16_STEREO
    );
    if (audioPort_ <= 0) {
        audioPort_ = -1;
        return false;
    }

    quit_.store(false);
    initialized_.store(true);
    workerThread_ = std::thread(&AudioEngine::workerLoop, this);
    return true;
}

void AudioEngine::shutdown() {
    if (!initialized_.load()) return;
    quit_.store(true);
    generation_.fetch_add(1);
    if (workerThread_.joinable()) {
        workerThread_.join();
    }
    if (audioPort_ > 0) {
        sceAudioOutOutput(audioPort_, nullptr);
        sceAudioOutClose(audioPort_);
        audioPort_ = -1;
    }
    initialized_.store(false);
}

void AudioEngine::playTrack(const std::string& url, const std::string& fallbackUrl, const std::string& fileHint, double durationHintSec) {
    uint64_t nextGen = generation_.fetch_add(1) + 1;
    isPaused_.store(false);
    trackEnded_.store(false);
    isActive_.store(true);
    isBuffering_.store(true);
    isPlaying_.store(false);
    isLive_.store(false);
    positionSec_.store(0.0);
    durationSec_.store(durationHintSec > 0.0 ? durationHintSec : 0.0);
    pendingSeekDelta_.store(0.0);
    {
        std::lock_guard<std::mutex> lock(stateMutex_);
        errorMessage_.clear();
        codecName_.clear();
    }
    {
        std::lock_guard<std::mutex> lock(jobMutex_);
        pendingJob_ = JobRequest{nextGen, url, fallbackUrl, "", {}, fileHint, durationHintSec, false};
        hasPendingJob_ = true;
    }
}

void AudioEngine::playRadio(const std::string& primaryUrl, const std::string& fallbackUrl1, const std::string& fallbackUrl2) {
    std::vector<std::string> urls;
    if (!primaryUrl.empty()) urls.push_back(primaryUrl);
    if (!fallbackUrl1.empty()) urls.push_back(fallbackUrl1);
    if (!fallbackUrl2.empty()) urls.push_back(fallbackUrl2);
    playRadioCandidates(urls);
}

void AudioEngine::playRadioCandidates(const std::vector<std::string>& candidateUrls) {
    uint64_t nextGen = generation_.fetch_add(1) + 1;
    isPaused_.store(false);
    trackEnded_.store(false);
    isActive_.store(true);
    isBuffering_.store(true);
    isPlaying_.store(false);
    isLive_.store(true);
    positionSec_.store(0.0);
    durationSec_.store(0.0);
    pendingSeekDelta_.store(0.0);
    {
        std::lock_guard<std::mutex> lock(stateMutex_);
        errorMessage_.clear();
        codecName_ = "RADIO";
    }
    JobRequest req{};
    req.generation = nextGen;
    req.fileHint = ".mp3";
    req.durationHintSec = 0.0;
    req.isLive = true;
    if (!candidateUrls.empty()) req.primaryUrl = candidateUrls[0];
    if (candidateUrls.size() > 1) req.fallbackUrl = candidateUrls[1];
    if (candidateUrls.size() > 2) req.fallbackUrl2 = candidateUrls[2];
    for (size_t i = 3; i < candidateUrls.size(); ++i) {
        req.extraUrls.push_back(candidateUrls[i]);
    }
    {
        std::lock_guard<std::mutex> lock(jobMutex_);
        pendingJob_ = std::move(req);
        hasPendingJob_ = true;
    }
}

void AudioEngine::stop() {
    generation_.fetch_add(1);
    isActive_.store(false);
    isPlaying_.store(false);
    isPaused_.store(false);
    isBuffering_.store(false);
    trackEnded_.store(false);
    positionSec_.store(0.0);
    vuLeft_.store(0.0f);
    vuRight_.store(0.0f);
}

void AudioEngine::togglePause() {
    if (!isActive_.load()) return;
    bool next = !isPaused_.load();
    isPaused_.store(next);
}

void AudioEngine::setPaused(bool paused) {
    if (!isActive_.load()) return;
    isPaused_.store(paused);
}

void AudioEngine::seekRelative(double deltaSec) {
    if (!isActive_.load() || isLive_.load()) return;
    double cur = pendingSeekDelta_.load();
    pendingSeekDelta_.store(cur + deltaSec);
}

void AudioEngine::setVolume(float vol) {
    if (vol < 0.0f) vol = 0.0f;
    if (vol > 1.0f) vol = 1.0f;
    volume_.store(vol);
}

void AudioEngine::writePcm48kStereo(const int16_t* stereoS16, size_t frameCount) {
    if (!initialized_.load() || audioPort_ <= 0 || !stereoS16 || frameCount == 0) return;
    std::lock_guard<std::mutex> lock(audioOutMutex_);
    float vol = volume_.load();
    extPcmAccum_.reserve(kOutGrainFrames * 2);
    for (size_t i = 0; i < frameCount; ++i) {
        extPcmAccum_.push_back(clampS16(static_cast<float>(stereoS16[i * 2]) * vol));
        extPcmAccum_.push_back(clampS16(static_cast<float>(stereoS16[i * 2 + 1]) * vol));
        if (extPcmAccum_.size() >= kOutGrainFrames * 2) {
            sceAudioOutOutput(audioPort_, extPcmAccum_.data());
            extPcmAccum_.clear();
        }
    }
}

void AudioEngine::flushExternalPcm() {
    if (!initialized_.load() || audioPort_ <= 0) return;
    std::lock_guard<std::mutex> lock(audioOutMutex_);
    extPcmAccum_.clear();
}

PlaybackSnapshot AudioEngine::getSnapshot() const {
    PlaybackSnapshot s;
    s.isActive = isActive_.load();
    s.isPlaying = isPlaying_.load();
    s.isPaused = isPaused_.load();
    s.isBuffering = isBuffering_.load();
    s.isLive = isLive_.load();
    s.trackEnded = trackEnded_.load();
    s.positionSec = positionSec_.load();
    s.durationSec = durationSec_.load();
    s.vuLeft = vuLeft_.load();
    s.vuRight = vuRight_.load();
    s.sampleRate = sampleRate_.load();
    s.generation = generation_.load();
    {
        std::lock_guard<std::mutex> lock(stateMutex_);
        s.codecName = codecName_;
        s.errorMessage = errorMessage_;
    }
    return s;
}

void AudioEngine::workerLoop() {
    while (!quit_.load()) {
        JobRequest job;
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
                runJob(job);
            }
        } else {
            sceKernelUsleep(16000);
        }
    }
}

void AudioEngine::runJob(const JobRequest& job) {
    if (job.isLive) {
        runLiveRadioJob(job);
    } else {
        runTrackJob(job);
    }
    vuLeft_.store(0.0f);
    vuRight_.store(0.0f);
}

void AudioEngine::runTrackJob(const JobRequest& job) {
    auto buf = std::make_shared<ProgressiveBuffer>();
    auto stream = std::make_shared<phnet::HttpStream>();

    std::thread downloader([this, job, buf, stream]() {
        std::string err;
        uint64_t clen = 0;
        bool opened = stream->open(job.primaryUrl, err, &clen);
        if (!opened && !job.fallbackUrl.empty() && generation_.load() == job.generation && !quit_.load()) {
            std::string err2;
            opened = stream->open(job.fallbackUrl, err2, &clen);
            if (!opened && err.empty()) err = err2;
        }
        if (!opened) {
            buf->markFailed(err.empty() ? "Falha ao baixar audio do servidor" : err);
            return;
        }
        {
            std::lock_guard<std::mutex> lock(buf->mu);
            buf->expectedSize = clen;
            if (clen > 0 && clen <= kMaxTrackBytes) {
                buf->data.reserve(static_cast<size_t>(clen));
            }
        }

        uint8_t chunk[32768];
        while (!quit_.load() && generation_.load() == job.generation) {
            int n = stream->read(chunk, sizeof(chunk));
            if (n < 0) {
                if (generation_.load() == job.generation) {
                    buf->markFailed("Conexao interrompida durante o download");
                }
                break;
            }
            if (n == 0) {
                buf->markFinished();
                break;
            }
            buf->append(chunk, static_cast<size_t>(n));
        }
        stream->close();
    });

    auto abortDownload = [&]() {
        buf->markAborted();
        stream->abort();
        if (downloader.joinable()) {
            downloader.join();
        }
    };

    // Monitora cancelamento durante pre-buffer
    while (!quit_.load() && generation_.load() == job.generation) {
        bool ready = false;
        {
            std::lock_guard<std::mutex> lock(buf->mu);
            if (buf->finished || buf->data.size() >= kPrebufferBytes) {
                ready = true;
            }
        }
        if (ready) break;
        sceKernelUsleep(15000);
    }

    if (quit_.load() || generation_.load() != job.generation) {
        abortDownload();
        return;
    }

    std::vector<uint8_t> headerCopy;
    bool downloadFailed = false;
    std::string dlErr;
    {
        std::lock_guard<std::mutex> lock(buf->mu);
        downloadFailed = buf->failed && buf->data.empty();
        dlErr = buf->error;
        size_t hlen = std::min<size_t>(buf->data.size(), 64);
        headerCopy.assign(buf->data.begin(), buf->data.begin() + hlen);
    }

    if (downloadFailed || headerCopy.empty()) {
        abortDownload();
        if (generation_.load() == job.generation) {
            isBuffering_.store(false);
            isPlaying_.store(false);
            std::lock_guard<std::mutex> lock(stateMutex_);
            errorMessage_ = dlErr.empty() ? "Arquivo de audio vazio ou inacessivel" : dlErr;
        }
        return;
    }

    AudioCodec codec = detectCodec(headerCopy, job.fileHint);
    ProgCursor cursor{buf, 0};

    drmp3 mp3{};
    drflac* flac = nullptr;
    drwav wav{};
    bool mp3Init = false;
    bool wavInit = false;
    uint32_t inRate = 44100;
    uint32_t inChannels = 2;
    uint64_t totalFrames = 0;

    if (codec == AudioCodec::Flac) {
        flac = drflac_open(flacProgRead, flacProgSeek, flacProgTell, &cursor, nullptr);
        if (flac) {
            inRate = flac->sampleRate;
            inChannels = flac->channels;
            totalFrames = flac->totalPCMFrameCount;
            std::lock_guard<std::mutex> lock(stateMutex_);
            codecName_ = "FLAC";
        }
    } else if (codec == AudioCodec::Wav) {
        if (drwav_init(&wav, wavProgRead, wavProgSeek, wavProgTell, &cursor, nullptr)) {
            wavInit = true;
            inRate = wav.sampleRate;
            inChannels = wav.channels;
            totalFrames = wav.totalPCMFrameCount;
            std::lock_guard<std::mutex> lock(stateMutex_);
            codecName_ = "WAV";
        }
    }

    // Fallback ou padrão MP3
    if (!flac && !wavInit) {
        cursor.pos = 0;
        if (drmp3_init(&mp3, mp3ProgRead, mp3ProgSeek, mp3ProgTell, nullptr, &cursor, nullptr)) {
            mp3Init = true;
            inRate = mp3.sampleRate;
            inChannels = mp3.channels;
            std::lock_guard<std::mutex> lock(stateMutex_);
            codecName_ = "MP3";
        }
    }

    if (!mp3Init && !flac && !wavInit) {
        abortDownload();
        if (generation_.load() == job.generation) {
            isBuffering_.store(false);
            isPlaying_.store(false);
            std::lock_guard<std::mutex> lock(stateMutex_);
            errorMessage_ = "Formato de audio nao suportado (use MP3, FLAC ou WAV)";
        }
        return;
    }

    sampleRate_.store(inRate);
    if (totalFrames > 0 && inRate > 0) {
        durationSec_.store(static_cast<double>(totalFrames) / static_cast<double>(inRate));
    } else if (job.durationHintSec > 0.0) {
        durationSec_.store(job.durationHintSec);
    }

    LinearResampler resampler;
    resampler.reset(inRate, inChannels);

    std::vector<int16_t> decodeBuf(2048 * std::max<uint32_t>(inChannels, 2));
    uint64_t playedInFrames = 0;

    isBuffering_.store(false);
    isPlaying_.store(true);

    auto emitToPs4 = [&](const int16_t* stereoS16, uint32_t frames) {
        if (quit_.load() || generation_.load() != job.generation) return;
        double sumL = 0.0;
        double sumR = 0.0;
        for (uint32_t i = 0; i < frames; ++i) {
            float l = static_cast<float>(stereoS16[i * 2]) / 32768.0f;
            float r = static_cast<float>(stereoS16[i * 2 + 1]) / 32768.0f;
            sumL += l * l;
            sumR += r * r;
        }
        vuLeft_.store(std::min(1.0f, static_cast<float>(std::sqrt(sumL / frames) * 2.6)));
        vuRight_.store(std::min(1.0f, static_cast<float>(std::sqrt(sumR / frames) * 2.6)));
        std::lock_guard<std::mutex> lock(audioOutMutex_);
        sceAudioOutOutput(audioPort_, stereoS16);
    };

    bool naturalEnd = false;
    while (!quit_.load() && generation_.load() == job.generation) {
        if (isPaused_.load()) {
            isPlaying_.store(false);
            vuLeft_.store(0.0f);
            vuRight_.store(0.0f);
            sceKernelUsleep(20000);
            continue;
        }
        isPlaying_.store(true);

        // Processa seek relativo (-10s / +10s) se solicitado
        double seekDelta = pendingSeekDelta_.exchange(0.0);
        if (std::fabs(seekDelta) > 0.05 && inRate > 0) {
            double curSec = static_cast<double>(playedInFrames) / static_cast<double>(inRate);
            double newSec = std::max(0.0, curSec + seekDelta);
            double dur = durationSec_.load();
            if (dur > 2.0 && newSec > dur - 1.0) newSec = dur - 1.0;
            uint64_t targetFrame = static_cast<uint64_t>(newSec * static_cast<double>(inRate));
            bool okSeek = false;
            if (mp3Init) okSeek = (drmp3_seek_to_pcm_frame(&mp3, targetFrame) == DRMP3_TRUE);
            else if (flac) okSeek = (drflac_seek_to_pcm_frame(flac, targetFrame) == DRFLAC_TRUE);
            else if (wavInit) okSeek = (drwav_seek_to_pcm_frame(&wav, targetFrame) == DRWAV_TRUE);
            if (okSeek) {
                playedInFrames = targetFrame;
                positionSec_.store(newSec);
                resampler.reset(inRate, inChannels);
            }
        }

        uint64_t framesRead = 0;
        if (mp3Init) {
            framesRead = drmp3_read_pcm_frames_s16(&mp3, 1152, decodeBuf.data());
        } else if (flac) {
            framesRead = drflac_read_pcm_frames_s16(flac, 1152, decodeBuf.data());
        } else if (wavInit) {
            framesRead = drwav_read_pcm_frames_s16(&wav, 1152, decodeBuf.data());
        }

        if (framesRead == 0) {
            naturalEnd = true;
            break;
        }

        playedInFrames += framesRead;
        if (inRate > 0) {
            positionSec_.store(static_cast<double>(playedInFrames) / static_cast<double>(inRate));
        }

        resampler.pushFrames(decodeBuf.data(), static_cast<size_t>(framesRead), volume_.load(), emitToPs4);
    }

    if (naturalEnd && !quit_.load() && generation_.load() == job.generation) {
        resampler.flush(emitToPs4);
    }

    if (mp3Init) drmp3_uninit(&mp3);
    if (flac) drflac_close(flac);
    if (wavInit) drwav_uninit(&wav);

    abortDownload();

    if (generation_.load() == job.generation) {
        isPlaying_.store(false);
        isBuffering_.store(false);
        if (naturalEnd) {
            trackEnded_.store(true);
        }
    }
}

void AudioEngine::runLiveRadioJob(const JobRequest& job) {
    std::vector<std::string> candidates;
    auto pushUnique = [&](const std::string& u) {
        if (u.empty()) return;
        for (const auto& existing : candidates) {
            if (existing == u) return;
        }
        candidates.push_back(u);
    };
    pushUnique(job.primaryUrl);
    pushUnique(job.fallbackUrl);
    pushUnique(job.fallbackUrl2);
    for (const auto& u : job.extraUrls) pushUnique(u);

    std::string lastErr = "Radio offline ou incompativel";

    auto emitToPs4 = [&](const int16_t* stereoS16, uint32_t frames) {
        if (quit_.load() || generation_.load() != job.generation) return;
        double sumL = 0.0;
        double sumR = 0.0;
        for (uint32_t i = 0; i < frames; ++i) {
            float l = static_cast<float>(stereoS16[i * 2]) / 32768.0f;
            float r = static_cast<float>(stereoS16[i * 2 + 1]) / 32768.0f;
            sumL += l * l;
            sumR += r * r;
        }
        vuLeft_.store(std::min(1.0f, static_cast<float>(std::sqrt(sumL / frames) * 2.6)));
        vuRight_.store(std::min(1.0f, static_cast<float>(std::sqrt(sumR / frames) * 2.6)));
        std::lock_guard<std::mutex> lock(audioOutMutex_);
        sceAudioOutOutput(audioPort_, stereoS16);
    };

    for (const std::string& candUrl : candidates) {
        if (quit_.load() || generation_.load() != job.generation) return;

        auto ring = std::make_shared<LiveRingBuffer>();
        auto stream = std::make_shared<phnet::HttpStream>();

        std::thread reader([this, job, candUrl, ring, stream]() {
            std::string openErr;
            if (!stream->open(candUrl, openErr, nullptr)) {
                ring->markFailed(openErr.empty() ? "Falha ao conectar na radio" : openErr);
                return;
            }
            uint8_t chunk[8192];
            while (!quit_.load() && generation_.load() == job.generation) {
                int n = stream->read(chunk, sizeof(chunk));
                if (n <= 0) {
                    break;
                }
                if (!ring->push(chunk, static_cast<size_t>(n))) {
                    break;
                }
            }
            stream->close();
            ring->markFinished();
        });

        auto stopReader = [&]() {
            ring->markAborted();
            stream->abort();
            if (reader.joinable()) reader.join();
        };

        // Aguarda pré-buffer inicial (~8 KB) com monitoramento de cancelamento
        bool hasInitialData = false;
        while (!quit_.load() && generation_.load() == job.generation) {
            bool done = false;
            {
                std::lock_guard<std::mutex> lock(ring->mu);
                if (ring->count >= 8192 || ring->finished || ring->aborted) {
                    hasInitialData = (ring->count > 0 && !ring->aborted);
                    if (!ring->error.empty()) lastErr = ring->error;
                    done = true;
                }
            }
            if (done) break;
            sceKernelUsleep(20000);
        }

        if (quit_.load() || generation_.load() != job.generation) {
            stopReader();
            return;
        }
        if (!hasInitialData) {
            stopReader();
            continue; // Tenta próxima URL candidata
        }

        // 1) Verifica se o stream é WAV/PCM 16-bit LE (cabecalho "RIFF" + "WAVE" vindo do FFmpeg do servidor)
        uint8_t hdr[256];
        size_t hdrLen = ring->peek(hdr, sizeof(hdr));
        bool isWavPcm = (hdrLen >= 44 &&
                         hdr[0] == 'R' && hdr[1] == 'I' && hdr[2] == 'F' && hdr[3] == 'F' &&
                         hdr[8] == 'W' && hdr[9] == 'A' && hdr[10] == 'V' && hdr[11] == 'E');

        if (isWavPcm) {
            uint32_t wavRate = 48000;
            uint32_t wavChannels = 2;
            uint16_t wavBits = 16;
            size_t dataStart = 0;

            size_t pos = 12;
            while (pos + 8 <= hdrLen) {
                uint32_t ckSize = static_cast<uint32_t>(hdr[pos + 4]) |
                                  (static_cast<uint32_t>(hdr[pos + 5]) << 8) |
                                  (static_cast<uint32_t>(hdr[pos + 6]) << 16) |
                                  (static_cast<uint32_t>(hdr[pos + 7]) << 24);
                if (hdr[pos] == 'f' && hdr[pos + 1] == 'm' && hdr[pos + 2] == 't' && hdr[pos + 3] == ' ' && pos + 24 <= hdrLen) {
                    wavChannels = static_cast<uint32_t>(hdr[pos + 10]) | (static_cast<uint32_t>(hdr[pos + 11]) << 8);
                    wavRate = static_cast<uint32_t>(hdr[pos + 12]) |
                              (static_cast<uint32_t>(hdr[pos + 13]) << 8) |
                              (static_cast<uint32_t>(hdr[pos + 14]) << 16) |
                              (static_cast<uint32_t>(hdr[pos + 15]) << 24);
                    wavBits = static_cast<uint16_t>(hdr[pos + 22]) | (static_cast<uint16_t>(hdr[pos + 23]) << 8);
                } else if (hdr[pos] == 'd' && hdr[pos + 1] == 'a' && hdr[pos + 2] == 't' && hdr[pos + 3] == 'a') {
                    dataStart = pos + 8;
                    break;
                }
                if (ckSize > 1024) break;
                pos += 8 + ckSize + (ckSize & 1u);
            }

            if (dataStart > 0 && wavBits == 16 && wavChannels >= 1 && wavChannels <= 2 && wavRate >= 8000 && wavRate <= 96000) {
                // Descarta exatamente o cabeçalho WAV
                size_t skipped = 0;
                uint8_t sink[256];
                while (skipped < dataStart) {
                    size_t n = ring->pop(sink, std::min(sizeof(sink), dataStart - skipped));
                    if (n == 0) break;
                    skipped += n;
                }

                sampleRate_.store(wavRate);
                {
                    std::lock_guard<std::mutex> lock(stateMutex_);
                    errorMessage_.clear();
                    codecName_ = "RADIO HD";
                }

                LinearResampler resampler;
                resampler.reset(wavRate, wavChannels);

                const size_t bytesPerFrame = wavChannels * sizeof(int16_t);
                std::vector<uint8_t> pcmBytes(4096);
                size_t carry = 0;
                uint64_t playedInFrames = 0;

                isBuffering_.store(false);
                isPlaying_.store(true);

                while (!quit_.load() && generation_.load() == job.generation) {
                    if (isPaused_.load()) {
                        isPlaying_.store(false);
                        vuLeft_.store(0.0f);
                        vuRight_.store(0.0f);
                        sceKernelUsleep(20000);
                        continue;
                    }
                    isPlaying_.store(true);

                    size_t n = ring->pop(pcmBytes.data() + carry, pcmBytes.size() - carry);
                    if (n == 0) break;
                    size_t totalBytes = carry + n;
                    size_t frames = totalBytes / bytesPerFrame;
                    size_t usedBytes = frames * bytesPerFrame;
                    if (frames > 0) {
                        const int16_t* samples = reinterpret_cast<const int16_t*>(pcmBytes.data());
                        playedInFrames += frames;
                        positionSec_.store(static_cast<double>(playedInFrames) / static_cast<double>(wavRate));
                        resampler.pushFrames(samples, frames, volume_.load(), emitToPs4);
                    }
                    carry = totalBytes - usedBytes;
                    if (carry > 0) {
                        std::memmove(pcmBytes.data(), pcmBytes.data() + usedBytes, carry);
                    }
                }

                stopReader();
                if (generation_.load() == job.generation) {
                    isPlaying_.store(false);
                    isBuffering_.store(false);
                }
                return;
            }
        }

        // 2) Tenta decodificar como MP3 ao vivo via dr_mp3
        LiveStreamCtx ctx{ring, &generation_, job.generation, &quit_};
        drmp3 mp3{};
        if (!drmp3_init(&mp3, mp3LiveRead, mp3LiveSeek, nullptr, nullptr, &ctx, nullptr)) {
            stopReader();
            lastErr = "Nao foi possivel decodificar o stream da radio (atualize o api.php e verifique FFmpeg no servidor)";
            continue; // Tenta próxima URL candidata
        }

        uint32_t inRate = mp3.sampleRate > 0 ? mp3.sampleRate : 44100;
        uint32_t inChannels = mp3.channels > 0 ? mp3.channels : 2;
        sampleRate_.store(inRate);
        {
            std::lock_guard<std::mutex> lock(stateMutex_);
            errorMessage_.clear();
            codecName_ = "RADIO MP3";
        }

        LinearResampler resampler;
        resampler.reset(inRate, inChannels);

        std::vector<int16_t> decodeBuf(2048 * std::max<uint32_t>(inChannels, 2));
        uint64_t playedInFrames = 0;

        isBuffering_.store(false);
        isPlaying_.store(true);

        while (!quit_.load() && generation_.load() == job.generation) {
            if (isPaused_.load()) {
                isPlaying_.store(false);
                vuLeft_.store(0.0f);
                vuRight_.store(0.0f);
                sceKernelUsleep(20000);
                continue;
            }
            isPlaying_.store(true);

            uint64_t framesRead = drmp3_read_pcm_frames_s16(&mp3, 1152, decodeBuf.data());
            if (framesRead == 0) {
                break;
            }
            playedInFrames += framesRead;
            positionSec_.store(static_cast<double>(playedInFrames) / static_cast<double>(inRate));
            resampler.pushFrames(decodeBuf.data(), static_cast<size_t>(framesRead), volume_.load(), emitToPs4);
        }

        drmp3_uninit(&mp3);
        stopReader();

        if (generation_.load() == job.generation) {
            isPlaying_.store(false);
            isBuffering_.store(false);
        }
        return; // Sucesso (ou interrompido pelo usuário)
    }

    // Todas as URLs candidatas falharam
    if (generation_.load() == job.generation) {
        isBuffering_.store(false);
        isPlaying_.store(false);
        std::lock_guard<std::mutex> lock(stateMutex_);
        errorMessage_ = lastErr;
    }
}

} // namespace phaudio
