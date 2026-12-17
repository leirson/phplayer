#include "http_client.hpp"

#include <cstdio>
#include <cstring>

#include <orbis/Http.h>
#include <orbis/Net.h>
#include <orbis/Ssl.h>
#include <orbis/Sysmodule.h>

namespace phnet {

namespace {

constexpr const char* kUserAgent = "PHPlayer-PS4/2.2.13 (PlayStation 4)";
constexpr size_t kNetPoolSize = 256 * 1024;
constexpr size_t kSslPoolSize = 512 * 1024;
constexpr size_t kHttpPoolSize = 512 * 1024;

std::mutex gInitMutex;
bool gInitialized = false;
int32_t gNetMemId = -1;
int32_t gSslCtxId = -1;
int32_t gHttpCtxId = -1;

int32_t skipSslCallback(int32_t /*libsslCtxId*/, uint32_t /*verifyErr*/, void* const /*sslCert*/[], int32_t /*certNum*/, void* /*userArg*/) {
    return 0; // Aceita certificados locais/autoassinados em redes domésticas
}

void configureTemplate(int32_t tpl, uint32_t recvTimeoutUs) {
    sceHttpsSetSslCallback(tpl, skipSslCallback, nullptr);
    reinterpret_cast<int32_t (*)(int32_t, int32_t)>(sceHttpSetAutoRedirect)(tpl, 1);
    sceHttpSetResolveTimeOut(tpl, 12000000);
    sceHttpSetConnectTimeOut(tpl, 15000000);
    sceHttpSetSendTimeOut(tpl, 15000000);
    reinterpret_cast<int32_t (*)(int32_t, uint32_t)>(sceHttpSetRecvTimeOut)(tpl, recvTimeoutUs);
}

} // namespace

bool HttpClient::init() {
    std::lock_guard<std::mutex> lock(gInitMutex);
    if (gInitialized) return true;

    sceSysmoduleLoadModuleInternal(ORBIS_SYSMODULE_INTERNAL_NET);
    sceSysmoduleLoadModuleInternal(ORBIS_SYSMODULE_INTERNAL_HTTP);
    sceSysmoduleLoadModuleInternal(ORBIS_SYSMODULE_INTERNAL_SSL);

    sceNetInit();
    gNetMemId = sceNetPoolCreate("phplayer_net", kNetPoolSize, 0);
    if (gNetMemId < 0) return false;

    gSslCtxId = sceSslInit(kSslPoolSize);
    if (gSslCtxId < 0) {
        sceNetPoolDestroy(gNetMemId);
        gNetMemId = -1;
        return false;
    }

    gHttpCtxId = sceHttpInit(gNetMemId, gSslCtxId, kHttpPoolSize);
    if (gHttpCtxId < 0) {
        reinterpret_cast<int32_t (*)(int32_t)>(sceSslTerm)(gSslCtxId);
        sceNetPoolDestroy(gNetMemId);
        gSslCtxId = -1;
        gNetMemId = -1;
        return false;
    }

    gInitialized = true;
    return true;
}

void HttpClient::shutdown() {
    std::lock_guard<std::mutex> lock(gInitMutex);
    if (!gInitialized) return;
    if (gHttpCtxId >= 0) sceHttpTerm(gHttpCtxId);
    if (gSslCtxId >= 0) reinterpret_cast<int32_t (*)(int32_t)>(sceSslTerm)(gSslCtxId);
    if (gNetMemId >= 0) sceNetPoolDestroy(gNetMemId);
    gHttpCtxId = -1;
    gSslCtxId = -1;
    gNetMemId = -1;
    gInitialized = false;
}

HttpResponse HttpClient::get(const std::string& url, size_t maxBytes) {
    std::vector<uint8_t> raw;
    HttpResponse res = getBytes(url, raw, maxBytes);
    if (!raw.empty()) {
        res.body.assign(reinterpret_cast<const char*>(raw.data()), raw.size());
    }
    return res;
}

HttpResponse HttpClient::getBytes(const std::string& url, std::vector<uint8_t>& outBytes, size_t maxBytes) {
    HttpResponse res;
    outBytes.clear();
    if (!init()) {
        res.error = "Falha ao inicializar rede do PS4";
        return res;
    }

    int32_t tpl = sceHttpCreateTemplate(gHttpCtxId, kUserAgent, ORBIS_HTTP_VERSION_1_1, 1);
    if (tpl < 0) {
        res.error = "Erro ao criar template HTTP";
        return res;
    }
    configureTemplate(tpl, 15000000);

    int32_t conn = sceHttpCreateConnectionWithURL(tpl, url.c_str(), true);
    if (conn < 0) {
        sceHttpDeleteTemplate(tpl);
        res.error = "Nao foi possivel conectar ao servidor";
        return res;
    }

    int32_t req = sceHttpCreateRequestWithURL(conn, ORBIS_METHOD_GET, url.c_str(), 0);
    if (req < 0) {
        sceHttpDeleteConnection(conn);
        sceHttpDeleteTemplate(tpl);
        res.error = "Erro ao criar requisicao HTTP";
        return res;
    }

    int32_t rc = sceHttpSendRequest(req, nullptr, 0);
    if (rc < 0) {
        char buf[96];
        std::snprintf(buf, sizeof(buf), "Servidor inacessivel (0x%08X)", static_cast<unsigned int>(rc));
        res.error = buf;
        sceHttpDeleteRequest(req);
        sceHttpDeleteConnection(conn);
        sceHttpDeleteTemplate(tpl);
        return res;
    }

    int32_t status = 0;
    if (sceHttpGetStatusCode(req, &status) >= 0) {
        res.statusCode = status;
    }

    int32_t lenType = 0;
    size_t contentLen = 0;
    if (sceHttpGetResponseContentLength(req, &lenType, &contentLen) >= 0 &&
        lenType == ORBIS_HTTP_CONTENTLEN_EXIST &&
        contentLen > 0 && contentLen <= maxBytes) {
        outBytes.reserve(contentLen);
    }

    uint8_t chunk[32768];
    while (outBytes.size() < maxBytes) {
        int32_t n = sceHttpReadData(req, chunk, sizeof(chunk));
        if (n < 0) {
            if (outBytes.empty()) {
                res.error = "Erro de leitura HTTP";
            }
            break;
        }
        if (n == 0) break;
        size_t toCopy = static_cast<size_t>(n);
        if (outBytes.size() + toCopy > maxBytes) {
            toCopy = maxBytes - outBytes.size();
        }
        outBytes.insert(outBytes.end(), chunk, chunk + toCopy);
    }

    sceHttpDeleteRequest(req);
    sceHttpDeleteConnection(conn);
    sceHttpDeleteTemplate(tpl);
    return res;
}

HttpResponse HttpClient::postJson(const std::string& url, const std::string& jsonBody) {
    HttpResponse res;
    if (!init()) {
        res.error = "Falha ao inicializar rede do PS4";
        return res;
    }

    int32_t tpl = sceHttpCreateTemplate(gHttpCtxId, kUserAgent, ORBIS_HTTP_VERSION_1_1, 1);
    if (tpl < 0) {
        res.error = "Erro ao criar template HTTP";
        return res;
    }
    configureTemplate(tpl, 15000000);

    int32_t conn = sceHttpCreateConnectionWithURL(tpl, url.c_str(), true);
    if (conn < 0) {
        sceHttpDeleteTemplate(tpl);
        res.error = "Nao foi possivel conectar ao servidor";
        return res;
    }

    int32_t req = sceHttpCreateRequestWithURL(conn, ORBIS_METHOD_POST, url.c_str(), jsonBody.size());
    if (req < 0) {
        sceHttpDeleteConnection(conn);
        sceHttpDeleteTemplate(tpl);
        res.error = "Erro ao criar requisicao POST";
        return res;
    }

    sceHttpAddRequestHeader(req, "Content-Type", "application/json; charset=UTF-8", 0);

    int32_t rc = sceHttpSendRequest(req, jsonBody.data(), jsonBody.size());
    if (rc < 0) {
        char buf[96];
        std::snprintf(buf, sizeof(buf), "Falha ao enviar dados (0x%08X)", static_cast<unsigned int>(rc));
        res.error = buf;
        sceHttpDeleteRequest(req);
        sceHttpDeleteConnection(conn);
        sceHttpDeleteTemplate(tpl);
        return res;
    }

    int32_t status = 0;
    if (sceHttpGetStatusCode(req, &status) >= 0) {
        res.statusCode = status;
    }

    char chunk[16384];
    while (res.body.size() < 2 * 1024 * 1024) {
        int32_t n = sceHttpReadData(req, chunk, sizeof(chunk));
        if (n <= 0) break;
        res.body.append(chunk, static_cast<size_t>(n));
    }

    sceHttpDeleteRequest(req);
    sceHttpDeleteConnection(conn);
    sceHttpDeleteTemplate(tpl);
    return res;
}

bool HttpStream::open(const std::string& url, std::string& errOut, uint64_t* outContentLength) {
    close();
    if (outContentLength) *outContentLength = 0;

    if (!HttpClient::init()) {
        errOut = "Rede do PS4 indisponivel";
        return false;
    }

    aborted_.store(false);

    int32_t tpl = sceHttpCreateTemplate(gHttpCtxId, kUserAgent, ORBIS_HTTP_VERSION_1_1, 1);
    if (tpl < 0) {
        errOut = "Erro HTTP (template)";
        return false;
    }
    configureTemplate(tpl, 35000000);

    int32_t conn = sceHttpCreateConnectionWithURL(tpl, url.c_str(), true);
    if (conn < 0) {
        sceHttpDeleteTemplate(tpl);
        errOut = "Falha ao conectar no stream";
        return false;
    }

    int32_t req = sceHttpCreateRequestWithURL(conn, ORBIS_METHOD_GET, url.c_str(), 0);
    if (req < 0) {
        sceHttpDeleteConnection(conn);
        sceHttpDeleteTemplate(tpl);
        errOut = "Falha ao abrir requisicao do stream";
        return false;
    }

    sceHttpAddRequestHeader(req, "Icy-MetaData", "0", 0);

    {
        std::lock_guard<std::mutex> lock(mu_);
        tplId_ = tpl;
        connId_ = conn;
        reqId_ = req;
    }

    if (aborted_.load()) {
        close();
        return false;
    }

    int32_t rc = sceHttpSendRequest(req, nullptr, 0);
    if (rc < 0) {
        char buf[96];
        std::snprintf(buf, sizeof(buf), "Erro ao iniciar stream (0x%08X)", static_cast<unsigned int>(rc));
        errOut = buf;
        close();
        return false;
    }

    int32_t status = 0;
    if (sceHttpGetStatusCode(req, &status) >= 0) {
        if (status < 200 || status >= 300) {
            std::string bodySnippet;
            char errChunk[256];
            int32_t nRead = sceHttpReadData(req, errChunk, sizeof(errChunk) - 1);
            if (nRead > 0) {
                errChunk[nRead] = '\0';
                bool lastSpace = false;
                for (int32_t i = 0; i < nRead && bodySnippet.size() < 180; ++i) {
                    unsigned char ch = static_cast<unsigned char>(errChunk[i]);
                    if (ch == '\r' || ch == '\n' || ch == '\t' || ch == ' ') {
                        if (!bodySnippet.empty() && !lastSpace) {
                            bodySnippet.push_back(' ');
                            lastSpace = true;
                        }
                    } else if (ch >= 32 && ch < 127) {
                        bodySnippet.push_back(static_cast<char>(ch));
                        lastSpace = false;
                    }
                }
                while (!bodySnippet.empty() && bodySnippet.back() == ' ') {
                    bodySnippet.pop_back();
                }
            }
            char buf[64];
            std::snprintf(buf, sizeof(buf), "HTTP %d", status);
            if (!bodySnippet.empty()) {
                errOut = std::string(buf) + ": " + bodySnippet;
            } else {
                errOut = std::string("Stream retornou ") + buf;
            }
            close();
            return false;
        }
    }

    if (outContentLength) {
        int32_t lenType = 0;
        size_t clen = 0;
        if (sceHttpGetResponseContentLength(req, &lenType, &clen) >= 0 &&
            lenType == ORBIS_HTTP_CONTENTLEN_EXIST) {
            *outContentLength = static_cast<uint64_t>(clen);
        }
    }
    return true;
}

int HttpStream::read(void* dst, uint32_t maxLen) {
    if (aborted_.load()) return -1;
    int32_t req = -1;
    {
        std::lock_guard<std::mutex> lock(mu_);
        req = reqId_;
    }
    if (req <= 0) return -1;
    int32_t n = sceHttpReadData(req, dst, maxLen);
    if (aborted_.load()) return -1;
    return n;
}

void HttpStream::abort() {
    aborted_.store(true);
    std::lock_guard<std::mutex> lock(mu_);
    if (reqId_ > 0) {
        sceHttpAbortRequest(reqId_);
    }
}

void HttpStream::close() {
    std::lock_guard<std::mutex> lock(mu_);
    if (reqId_ > 0) {
        sceHttpDeleteRequest(reqId_);
        reqId_ = -1;
    }
    if (connId_ > 0) {
        sceHttpDeleteConnection(connId_);
        connId_ = -1;
    }
    if (tplId_ > 0) {
        sceHttpDeleteTemplate(tplId_);
        tplId_ = -1;
    }
}

} // namespace phnet
