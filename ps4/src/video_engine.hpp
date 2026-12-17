#pragma once

#include <atomic>
#include <cstdint>
#include <mutex>
#include <string>
#include <thread>
#include <vector>

namespace phaudio {
class AudioEngine;
}

namespace phvideo {

struct SubtitleCue {
    double startSec = 0.0;
    double endSec = 0.0;
    std::string text;
};

struct VideoSnapshot {
    bool isActive = false;
    bool isPlaying = false;
    bool isPaused = false;
    bool isBuffering = false;
    bool videoEnded = false;
    double positionSec = 0.0;
    double durationSec = 0.0;
    int videoWidth = 0;
    int videoHeight = 0;
    uint64_t frameSeq = 0;
    uint64_t generation = 0;
    std::string errorMessage;
    std::string activeSubtitle;
    bool hasSubtitles = false;
};

class VideoEngine {
public:
    explicit VideoEngine(phaudio::AudioEngine* audioEngine);
    ~VideoEngine();

    VideoEngine(const VideoEngine&) = delete;
    VideoEngine& operator=(const VideoEngine&) = delete;

    void startVideo(const std::string& baseStreamUrl,
                    const std::string& infoUrl,
                    const std::string& subtitleUrl,
                    double startSec = 0.0);
    void stop();
    void togglePause();
    void seekRelative(double deltaSec);
    void setSubtitlesEnabled(bool enabled) { subtitlesEnabled_.store(enabled); }
    bool getSubtitlesEnabled() const { return subtitlesEnabled_.load(); }

    VideoSnapshot getSnapshot() const;

    // Copia o último quadro BGRA decodificado (retorna true se houver quadro válido)
    bool copyLatestFrame(std::vector<uint32_t>& outPixels, int& outW, int& outH) const;

private:
    struct PlayJob {
        uint64_t generation = 0;
        std::string baseStreamUrl;
        std::string infoUrl;
        std::string subtitleUrl;
        double startSec = 0.0;
        bool fetchMeta = true;
    };

    void workerLoop();
    void runVideoJob(const PlayJob& job);
    void loadMetadataAndSubtitles(uint64_t gen, const std::string& infoUrl, const std::string& subtitleUrl);

    phaudio::AudioEngine* audioEngine_ = nullptr;
    std::atomic<bool> quit_{false};
    std::atomic<uint64_t> generation_{0};

    std::atomic<bool> isActive_{false};
    std::atomic<bool> isPlaying_{false};
    std::atomic<bool> isPaused_{false};
    std::atomic<bool> isBuffering_{false};
    std::atomic<bool> videoEnded_{false};
    std::atomic<bool> subtitlesEnabled_{true};
    std::atomic<double> positionSec_{0.0};
    std::atomic<double> durationSec_{0.0};

    mutable std::mutex stateMutex_;
    std::string baseStreamUrl_;
    std::string infoUrl_;
    std::string subtitleUrl_;
    std::string errorMessage_;
    std::vector<SubtitleCue> subtitles_;

    mutable std::mutex frameMutex_;
    std::vector<uint32_t> framePixels_;
    int frameW_ = 0;
    int frameH_ = 0;
    uint64_t frameSeq_ = 0;

    std::mutex jobMutex_;
    bool hasPendingJob_ = false;
    PlayJob pendingJob_;

    std::thread workerThread_;
};

} // namespace phvideo
