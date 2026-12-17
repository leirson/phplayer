#pragma once

#include <atomic>
#include <cstddef>
#include <cstdint>
#include <mutex>
#include <string>
#include <vector>

namespace phnet {

struct HttpResponse {
    int statusCode = 0;
    std::string body;
    std::string error;
    bool ok() const { return error.empty() && statusCode >= 200 && statusCode < 300; }
};

class HttpClient {
public:
    static bool init();
    static void shutdown();

    static HttpResponse get(const std::string& url, size_t maxBytes = 64 * 1024 * 1024);
    static HttpResponse getBytes(const std::string& url, std::vector<uint8_t>& outBytes, size_t maxBytes = 32 * 1024 * 1024);
    static HttpResponse postJson(const std::string& url, const std::string& jsonBody);
};

// Fluxo HTTP contínuo para streaming de músicas e rádios ao vivo na PS4
class HttpStream {
public:
    HttpStream() = default;
    ~HttpStream() { close(); }

    HttpStream(const HttpStream&) = delete;
    HttpStream& operator=(const HttpStream&) = delete;

    bool open(const std::string& url, std::string& errOut, uint64_t* outContentLength = nullptr);
    int read(void* dst, uint32_t maxLen);
    void abort();
    void close();
    bool isOpen() const { return reqId_ > 0; }

private:
    int32_t tplId_ = -1;
    int32_t connId_ = -1;
    int32_t reqId_ = -1;
    std::atomic<bool> aborted_{false};
    std::mutex mu_;
};

} // namespace phnet
