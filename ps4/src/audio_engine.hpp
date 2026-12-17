#pragma once

#include <atomic>
#include <cstdint>
#include <mutex>
#include <string>
#include <thread>
#include <vector>

namespace phaudio {

struct PlaybackSnapshot {
    bool isActive = false;
    bool isPlaying = false;
    bool isPaused = false;
    bool isBuffering = false;
    bool isLive = false;
    bool trackEnded = false;
    double positionSec = 0.0;
    double durationSec = 0.0;
    float vuLeft = 0.0f;
    float vuRight = 0.0f;
    uint32_t sampleRate = 48000;
    std::string codecName;
    std::string errorMessage;
    uint64_t generation = 0;
};

class AudioEngine {
public:
    AudioEngine();
    ~AudioEngine();

    AudioEngine(const AudioEngine&) = delete;
    AudioEngine& operator=(const AudioEngine&) = delete;

    bool init();
    void shutdown();

    // Inicia reprodução de faixa (MP3 / FLAC / WAV) via streaming progressivo
    void playTrack(const std::string& url, const std::string& fallbackUrl, const std::string& fileHint, double durationHintSec);

    // Inicia reprodução de rádio ao vivo (streaming WAV/PCM 48kHz ou MP3 contínuo com múltiplos fallbacks)
    void playRadio(const std::string& primaryUrl, const std::string& fallbackUrl1, const std::string& fallbackUrl2 = "");
    void playRadioCandidates(const std::vector<std::string>& candidateUrls);

    void stop();
    void togglePause();
    void setPaused(bool paused);
    void seekRelative(double deltaSec);
    void setVolume(float vol);
    float getVolume() const { return volume_.load(); }

    // Permite que o VideoEngine compartilhe a mesma porta libSceAudioOut (48kHz estéreo)
    void writePcm48kStereo(const int16_t* stereoS16, size_t frameCount);
    void flushExternalPcm();

    PlaybackSnapshot getSnapshot() const;

private:
    struct JobRequest {
        uint64_t generation = 0;
        std::string primaryUrl;
        std::string fallbackUrl;
        std::string fallbackUrl2;
        std::vector<std::string> extraUrls;
        std::string fileHint;
        double durationHintSec = 0.0;
        bool isLive = false;
    };

    void workerLoop();
    void runJob(const JobRequest& job);
    void runTrackJob(const JobRequest& job);
    void runLiveRadioJob(const JobRequest& job);

    int32_t audioPort_ = -1;
    std::mutex audioOutMutex_;
    std::vector<int16_t> extPcmAccum_;

    std::atomic<bool> initialized_{false};
    std::atomic<bool> quit_{false};
    std::atomic<uint64_t> generation_{0};

    std::atomic<bool> isActive_{false};
    std::atomic<bool> isPlaying_{false};
    std::atomic<bool> isPaused_{false};
    std::atomic<bool> isBuffering_{false};
    std::atomic<bool> isLive_{false};
    std::atomic<bool> trackEnded_{false};
    std::atomic<double> positionSec_{0.0};
    std::atomic<double> durationSec_{0.0};
    std::atomic<double> pendingSeekDelta_{0.0};
    std::atomic<float> volume_{1.0f};
    std::atomic<float> vuLeft_{0.0f};
    std::atomic<float> vuRight_{0.0f};
    std::atomic<uint32_t> sampleRate_{48000};

    mutable std::mutex stateMutex_;
    std::string codecName_;
    std::string errorMessage_;

    std::mutex jobMutex_;
    bool hasPendingJob_ = false;
    JobRequest pendingJob_;

    std::thread workerThread_;
};

} // namespace phaudio
