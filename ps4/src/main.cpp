// PHPlayer para PlayStation 4 (OpenOrbis PS4 Toolchain)
// Title ID: PHPL00001 | Content ID: IV0000-PHPL00001_00-PHPLAYERPS400001
// Compilado sem exceções/RTTI/STL para máxima compatibilidade (FW 5.05 ~ 11.00+ / GoldHEN)

#include <cstdint>
#include <cstdio>
#include <cstdlib>
#include <cstring>
#include <sys/stat.h>

#include <orbis/CommonDialog.h>
#include <orbis/ImeDialog.h>
#include <orbis/MsgDialog.h>
#include <orbis/Pad.h>
#include <orbis/Sysmodule.h>
#include <orbis/SystemService.h>
#include <orbis/UserService.h>
#include <orbis/libkernel.h>

#define PHPLAYER_PS4_VERSION "2.2.8"
#define PHPLAYER_DEFAULT_URL "http://192.168.8.100:8085"
#define PHPLAYER_DATA_DIR    "/data/phplayer"
#define PHPLAYER_CONFIG_PATH "/data/phplayer/server.url"
#define PHPLAYER_APP_URL     "/app0/assets/server.url"
#define MAX_URL_LEN          384

typedef int (*LaunchWebBrowserFn)(const char* uri, void* reserved);

static void trimUrl(char* s) {
    if (!s) return;
    size_t len = strlen(s);
    while (len > 0 && (s[len - 1] == '\r' || s[len - 1] == '\n' || s[len - 1] == ' ' || s[len - 1] == '\t' || s[len - 1] == '/')) {
        s[--len] = '\0';
    }
    size_t start = 0;
    while (s[start] == ' ' || s[start] == '\t' || s[start] == '\r' || s[start] == '\n') {
        start++;
    }
    if (start > 0) {
        memmove(s, s + start, strlen(s + start) + 1);
    }
}

static bool readFileTrimmed(const char* path, char* outBuf, size_t outSize) {
    if (!path || !outBuf || outSize == 0) return false;
    FILE* f = fopen(path, "rb");
    if (!f) return false;
    size_t n = fread(outBuf, 1, outSize - 1, f);
    fclose(f);
    outBuf[n] = '\0';
    trimUrl(outBuf);
    return outBuf[0] != '\0';
}

static bool saveServerUrl(const char* url) {
    if (!url || !url[0]) return false;
    mkdir(PHPLAYER_DATA_DIR, 0777);
    FILE* f = fopen(PHPLAYER_CONFIG_PATH, "wb");
    if (!f) return false;
    fwrite(url, 1, strlen(url), f);
    fclose(f);
    return true;
}

static void normalizeServerUrl(char* url, size_t maxSize) {
    trimUrl(url);
    if (!url[0]) {
        strncpy(url, PHPLAYER_DEFAULT_URL, maxSize - 1);
        url[maxSize - 1] = '\0';
        return;
    }
    if (strncmp(url, "http://", 7) != 0 && strncmp(url, "https://", 8) != 0) {
        char tmp[MAX_URL_LEN];
        snprintf(tmp, sizeof(tmp), "http://%s", url);
        strncpy(url, tmp, maxSize - 1);
        url[maxSize - 1] = '\0';
    }
    // Remove sufixos redundantes caso o usuário tenha digitado /index.php ou /ps4/web
    const char* suffixes[] = {"/ps4/web/index.html", "/ps4/web", "/index.php", "/api.php", "/mobile.php"};
    for (size_t i = 0; i < sizeof(suffixes) / sizeof(suffixes[0]); ++i) {
        size_t uLen = strlen(url);
        size_t sLen = strlen(suffixes[i]);
        if (uLen > sLen && strcmp(url + (uLen - sLen), suffixes[i]) == 0) {
            url[uLen - sLen] = '\0';
            trimUrl(url);
            break;
        }
    }
}

static void asciiToUtf16(const char* src, uint16_t* dst, size_t maxUnits) {
    if (!dst || maxUnits == 0) return;
    size_t i = 0;
    if (src) {
        while (src[i] != '\0' && i + 1 < maxUnits) {
            dst[i] = static_cast<uint16_t>(static_cast<unsigned char>(src[i]));
            ++i;
        }
    }
    dst[i] = 0;
}

static void utf16ToAscii(const uint16_t* src, char* dst, size_t maxBytes) {
    if (!dst || maxBytes == 0) return;
    size_t i = 0;
    if (src) {
        while (src[i] != 0 && i + 1 < maxBytes) {
            uint16_t ch = src[i];
            dst[i] = (ch >= 32 && ch < 127) ? static_cast<char>(ch) : ' ';
            ++i;
        }
    }
    dst[i] = '\0';
}

static inline void _orbisCommonDialogSetMagicNumber(uint32_t* magic, const OrbisCommonDialogBaseParam* param) {
    *magic = static_cast<uint32_t>(ORBIS_COMMON_DIALOG_MAGIC_NUMBER + reinterpret_cast<uint64_t>(param));
}

static inline void _orbisCommonDialogBaseParamInit(OrbisCommonDialogBaseParam* param) {
    memset(param, 0, sizeof(OrbisCommonDialogBaseParam));
    param->size = static_cast<uint32_t>(sizeof(OrbisCommonDialogBaseParam));
    _orbisCommonDialogSetMagicNumber(&(param->magic), param);
}

static inline void orbisMsgDialogParamInitialize(OrbisMsgDialogParam* param) {
    memset(param, 0, sizeof(OrbisMsgDialogParam));
    _orbisCommonDialogBaseParamInit(&param->baseParam);
    param->size = sizeof(OrbisMsgDialogParam);
}

static int showTwoButtonDialog(const char* message, const char* btn1, const char* btn2) {
    if (sceMsgDialogInitialize() < 0) {
        return -1;
    }

    OrbisMsgDialogParam param;
    orbisMsgDialogParamInitialize(&param);
    param.mode = ORBIS_MSG_DIALOG_MODE_USER_MSG;

    OrbisMsgDialogUserMessageParam userParam;
    memset(&userParam, 0, sizeof(userParam));
    userParam.buttonType = ORBIS_MSG_DIALOG_BUTTON_TYPE_2BUTTONS;
    userParam.msg = message;

    OrbisMsgDialogButtonsParam buttonsParam;
    memset(&buttonsParam, 0, sizeof(buttonsParam));
    buttonsParam.msg1 = btn1;
    buttonsParam.msg2 = btn2;
    userParam.buttonsParam = &buttonsParam;

    param.userMsgParam = &userParam;

    if (sceMsgDialogOpen(&param) < 0) {
        sceMsgDialogTerminate();
        return -1;
    }

    while (true) {
        OrbisCommonDialogStatus st = sceMsgDialogUpdateStatus();
        if (st == ORBIS_COMMON_DIALOG_STATUS_FINISHED) {
            break;
        }
        sceKernelUsleep(16000);
    }

    sceMsgDialogClose();
    OrbisMsgDialogResult result;
    memset(&result, 0, sizeof(result));
    sceMsgDialogGetResult(&result);
    sceMsgDialogTerminate();

    if (result.result == ORBIS_COMMON_DIALOG_RESULT_USER_CANCELED) {
        return 0;
    }
    if (result.buttonId == ORBIS_MSG_DIALOG_BUTTON_ID_BUTTON1) {
        return 1;
    }
    if (result.buttonId == ORBIS_MSG_DIALOG_BUTTON_ID_BUTTON2) {
        return 2;
    }
    return 0;
}

static void showNoticeDialog(const char* message) {
    if (sceMsgDialogInitialize() < 0) return;

    OrbisMsgDialogParam param;
    orbisMsgDialogParamInitialize(&param);
    param.mode = ORBIS_MSG_DIALOG_MODE_USER_MSG;

    OrbisMsgDialogUserMessageParam userParam;
    memset(&userParam, 0, sizeof(userParam));
    userParam.buttonType = ORBIS_MSG_DIALOG_BUTTON_TYPE_OK;
    userParam.msg = message;
    param.userMsgParam = &userParam;

    if (sceMsgDialogOpen(&param) >= 0) {
        while (sceMsgDialogUpdateStatus() != ORBIS_COMMON_DIALOG_STATUS_FINISHED) {
            sceKernelUsleep(16000);
        }
        sceMsgDialogClose();
    }
    sceMsgDialogTerminate();
}

static bool promptServerUrlWithPs4Keyboard(int32_t userId, char* urlBuf, size_t urlBufSize) {
    static uint16_t utf16Input[MAX_URL_LEN];
    static uint16_t utf16Title[128];
    static uint16_t utf16Placeholder[128];

    memset(utf16Input, 0, sizeof(utf16Input));
    memset(utf16Title, 0, sizeof(utf16Title));
    memset(utf16Placeholder, 0, sizeof(utf16Placeholder));

    asciiToUtf16(urlBuf, utf16Input, MAX_URL_LEN);
    asciiToUtf16("PHPlayer PS4 - Endereco do Servidor PHP", utf16Title, 128);
    asciiToUtf16("http://192.168.1.100:8085", utf16Placeholder, 128);

    OrbisImeDialogSetting setting;
    memset(&setting, 0, sizeof(setting));
    setting.userId = userId;
    setting.type = ORBIS_TYPE_TYPE_URL;
    setting.enterLabel = ORBIS_BUTTON_LABEL_GO;
    setting.maxTextLength = MAX_URL_LEN - 1;
    // Mantém buffer UTF-16 (16-bit) compatível com o ABI do PS4 independente de wchar_t no header OpenOrbis
    setting.inputTextBuffer = reinterpret_cast<decltype(setting.inputTextBuffer)>(utf16Input);
    setting.title = reinterpret_cast<decltype(setting.title)>(utf16Title);
    setting.placeholder = reinterpret_cast<decltype(setting.placeholder)>(utf16Placeholder);
    setting.posx = 960.0f;
    setting.posy = 540.0f;
    setting.horizontalAlignment = ORBIS_H_CENTER;
    setting.verticalAlignment = ORBIS_V_CENTER;

    if (sceImeDialogInit(&setting, nullptr) < 0) {
        showNoticeDialog("Nao foi possivel abrir o teclado do PS4.\nVerifique o arquivo /data/phplayer/server.url.");
        return false;
    }

    while (true) {
        OrbisDialogStatus status = sceImeDialogGetStatus();
        if (status == ORBIS_DIALOG_STATUS_STOPPED) {
            break;
        }
        sceKernelUsleep(16000);
    }

    OrbisDialogResult imeResult;
    memset(&imeResult, 0, sizeof(imeResult));
    sceImeDialogGetResult(&imeResult);
    sceImeDialogTerm();

    if (imeResult.endstatus == ORBIS_DIALOG_OK) {
        char parsed[MAX_URL_LEN];
        utf16ToAscii(utf16Input, parsed, sizeof(parsed));
        normalizeServerUrl(parsed, sizeof(parsed));
        if (parsed[0] != '\0') {
            strncpy(urlBuf, parsed, urlBufSize - 1);
            urlBuf[urlBufSize - 1] = '\0';
            saveServerUrl(urlBuf);
            return true;
        }
    }
    return false;
}

static bool launchPs4Browser(const char* fullUrl) {
    if (!fullUrl || !fullUrl[0]) return false;

    int32_t mod = sceKernelLoadStartModule("/system/common/lib/libSceSystemService.sprx", 0, nullptr, 0, nullptr, nullptr);
    if (mod < 0) {
        mod = sceKernelLoadStartModule("libSceSystemService.sprx", 0, nullptr, 0, nullptr, nullptr);
    }

    LaunchWebBrowserFn launchFn = nullptr;
    if (mod >= 0) {
        sceKernelDlsym(mod, "sceSystemServiceLaunchWebBrowser", reinterpret_cast<void**>(&launchFn));
    }

    if (!launchFn) {
        showNoticeDialog("Modulo do navegador do PS4 indisponivel.\nAbra manualmente o endereco do PHPlayer no navegador do PS4.");
        return false;
    }

    int rc = launchFn(fullUrl, nullptr);
    if (rc < 0) {
        char errMsg[512];
        snprintf(errMsg, sizeof(errMsg),
                 "Nao foi possivel abrir o navegador do PS4 (erro 0x%08X).\n\nURL:\n%s",
                 static_cast<unsigned int>(rc), fullUrl);
        showNoticeDialog(errMsg);
        return false;
    }
    return true;
}

int main() {
    OrbisUserServiceInitializeParams userInitParam;
    memset(&userInitParam, 0, sizeof(userInitParam));
    userInitParam.priority = ORBIS_KERNEL_PRIO_FIFO_LOWEST;
    sceUserServiceInitialize(&userInitParam);

    int32_t userId = ORBIS_USER_SERVICE_USER_ID_INVALID;
    sceUserServiceGetInitialUser(&userId);

    sceSysmoduleLoadModule(ORBIS_SYSMODULE_MESSAGE_DIALOG);
    sceSysmoduleLoadModule(ORBIS_SYSMODULE_IME_DIALOG);
    sceCommonDialogInitialize();

    int32_t padHandle = -1;
    if (scePadInit() == 0 && userId != ORBIS_USER_SERVICE_USER_ID_INVALID) {
        padHandle = scePadOpen(userId, 0, 0, nullptr);
    }

    // Esconde o splash screen do PS4 assim que o app estiver pronto
    sceSystemServiceHideSplashScreen();

    char serverUrl[MAX_URL_LEN];
    memset(serverUrl, 0, sizeof(serverUrl));

    bool hasSavedConfig = readFileTrimmed(PHPLAYER_CONFIG_PATH, serverUrl, sizeof(serverUrl));
    if (!hasSavedConfig) {
        if (!readFileTrimmed(PHPLAYER_APP_URL, serverUrl, sizeof(serverUrl))) {
            strncpy(serverUrl, PHPLAYER_DEFAULT_URL, sizeof(serverUrl) - 1);
        }
    }
    normalizeServerUrl(serverUrl, sizeof(serverUrl));

    // Se segurar Triângulo ao iniciar, abre direto o teclado para trocar o servidor
    bool forceConfigOnBoot = !hasSavedConfig;
    if (padHandle >= 0) {
        OrbisPadData padData;
        memset(&padData, 0, sizeof(padData));
        if (scePadReadState(padHandle, &padData) == 0) {
            if ((padData.buttons & ORBIS_PAD_BUTTON_TRIANGLE) != 0) {
                forceConfigOnBoot = true;
            }
        }
    }

    if (forceConfigOnBoot) {
        promptServerUrlWithPs4Keyboard(userId, serverUrl, sizeof(serverUrl));
    }

    bool running = true;
    while (running) {
        char menuText[768];
        snprintf(
            menuText,
            sizeof(menuText),
            "PHPlayer para PlayStation 4 (v%s)\n\n"
            "Servidor conectado:\n%s\n\n"
            "• Abrir PHPlayer: inicia o modo TV 1080p com suporte ao DualShock 4\n"
            "• Alterar Servidor: abre o teclado do PS4 para trocar o IP/URL\n\n"
            "Pressione (O) Circulo para fechar.",
            PHPLAYER_PS4_VERSION,
            serverUrl
        );

        int choice = showTwoButtonDialog(menuText, "Abrir PHPlayer", "Alterar Servidor");
        if (choice == 1) {
            char launchUrl[512];
            snprintf(launchUrl, sizeof(launchUrl), "%s/ps4/web/", serverUrl);
            launchPs4Browser(launchUrl);
            // Aguarda retorno caso o usuário volte para o aplicativo pelo menu do PS4
            sceKernelUsleep(1500000);
        } else if (choice == 2) {
            promptServerUrlWithPs4Keyboard(userId, serverUrl, sizeof(serverUrl));
        } else {
            running = false;
        }
    }

    if (padHandle >= 0) {
        scePadClose(padHandle);
    }
    return 0;
}
