# Makefile do PHPlayer para PlayStation 4 (OpenOrbis PS4 Toolchain)
# Requer OO_PS4_TOOLCHAIN apontando para o OpenOrbis PS4 Toolchain (v0.5.3+)

TOOLCHAIN   ?= $(OO_PS4_TOOLCHAIN)
APP_VERSION ?= 2.2.12
PS4_SFO_VER ?= 02.32
TITLE       := PHPlayer
TITLE_ID    := PHPL00001
CONTENT_ID  := IV0000-$(TITLE_ID)_00-PHPLAYERPS400001

CC          := clang++
LD          := ld.lld
CREATE_FSELF := $(TOOLCHAIN)/bin/linux/create-fself
CREATE_GP4   := $(TOOLCHAIN)/bin/linux/create-gp4
PKGTOOL      := $(TOOLCHAIN)/bin/linux/PkgTool.Core

BUILD_DIR   := build
PKG_DIR     := $(BUILD_DIR)/pkg
OUT_PKG     := ../phplayerps4.pkg

CXXFLAGS := --target=x86_64-pc-freebsd12-elf \
            -std=gnu++17 \
            -D_GNU_SOURCE \
            -fPIC \
            -funwind-tables \
            -O2 \
            -Wall \
            -Wno-unused-function \
            -isysroot $(TOOLCHAIN) \
            -isystem $(TOOLCHAIN)/include \
            -isystem $(TOOLCHAIN)/include/c++/v1

LDFLAGS  := -m elf_x86_64 \
            -pie \
            --script $(TOOLCHAIN)/link.x \
            --eh-frame-hdr \
            -L$(TOOLCHAIN)/lib

LIBS     := -lSDL2 -lc++ -lc -lkernel \
            -lSceUserService -lSceSystemService -lSceSysmodule \
            -lSceVideoOut -lSceAudioOut -lScePad \
            -lSceCommonDialog -lSceImeDialog \
            -lSceNet -lSceSsl -lSceHttp

OBJS     := $(BUILD_DIR)/main.o \
            $(BUILD_DIR)/http_client.o \
            $(BUILD_DIR)/audio_engine.o \
            $(BUILD_DIR)/video_engine.o \
            $(BUILD_DIR)/ui_renderer.o

.PHONY: all clean assets pkg

all: pkg

assets:
	@if command -v node >/dev/null 2>&1; then node generate-assets.mjs; fi

$(BUILD_DIR):
	mkdir -p $(BUILD_DIR) $(PKG_DIR)/sce_sys/about $(PKG_DIR)/sce_module $(PKG_DIR)/assets

$(BUILD_DIR)/%.o: src/%.cpp | $(BUILD_DIR)
	$(CC) $(CXXFLAGS) -c $< -o $@

$(BUILD_DIR)/phplayer.elf: $(OBJS)
	$(LD) $(OBJS) -o $(BUILD_DIR)/phplayer.elf $(LDFLAGS) $(LIBS) $(TOOLCHAIN)/lib/crt1.o

$(PKG_DIR)/eboot.bin: $(BUILD_DIR)/phplayer.elf
	$(CREATE_FSELF) -in=$(BUILD_DIR)/phplayer.elf -out=$(BUILD_DIR)/phplayer.oelf --eboot "$(PKG_DIR)/eboot.bin" --paid 0x3800000000000011

$(PKG_DIR)/sce_sys/param.sfo: | $(BUILD_DIR)
	$(PKGTOOL) sfo_new $(PKG_DIR)/sce_sys/param.sfo
	$(PKGTOOL) sfo_setentry $(PKG_DIR)/sce_sys/param.sfo APP_TYPE --type Integer --maxsize 4 --value 1
	$(PKGTOOL) sfo_setentry $(PKG_DIR)/sce_sys/param.sfo APP_VER --type Utf8 --maxsize 8 --value "$(PS4_SFO_VER)"
	$(PKGTOOL) sfo_setentry $(PKG_DIR)/sce_sys/param.sfo ATTRIBUTE --type Integer --maxsize 4 --value 0
	$(PKGTOOL) sfo_setentry $(PKG_DIR)/sce_sys/param.sfo CATEGORY --type Utf8 --maxsize 4 --value "gd"
	$(PKGTOOL) sfo_setentry $(PKG_DIR)/sce_sys/param.sfo CONTENT_ID --type Utf8 --maxsize 48 --value "$(CONTENT_ID)"
	$(PKGTOOL) sfo_setentry $(PKG_DIR)/sce_sys/param.sfo DOWNLOAD_DATA_SIZE --type Integer --maxsize 4 --value 0
	$(PKGTOOL) sfo_setentry $(PKG_DIR)/sce_sys/param.sfo SYSTEM_VER --type Integer --maxsize 4 --value 0
	$(PKGTOOL) sfo_setentry $(PKG_DIR)/sce_sys/param.sfo TITLE --type Utf8 --maxsize 128 --value "$(TITLE)"
	$(PKGTOOL) sfo_setentry $(PKG_DIR)/sce_sys/param.sfo TITLE_ID --type Utf8 --maxsize 12 --value "$(TITLE_ID)"
	$(PKGTOOL) sfo_setentry $(PKG_DIR)/sce_sys/param.sfo VERSION --type Utf8 --maxsize 8 --value "$(PS4_SFO_VER)"

pkg: assets $(PKG_DIR)/eboot.bin $(PKG_DIR)/sce_sys/param.sfo
	cp -f sce_sys/icon0.png $(PKG_DIR)/sce_sys/icon0.png
	cp -f sce_sys/pic0.png $(PKG_DIR)/sce_sys/pic0.png
	cp -f sce_sys/pic1.png $(PKG_DIR)/sce_sys/pic1.png
	cp -f assets/server.url $(PKG_DIR)/assets/server.url
	cp -f assets/font.ttf $(PKG_DIR)/assets/font.ttf
	cp -f assets/font_bold.ttf $(PKG_DIR)/assets/font_bold.ttf
	@set -e; \
	LIBC_PRX="$$(find "$(TOOLCHAIN)" -name 'libc.prx' 2>/dev/null | head -n 1)"; \
	FIOS_PRX="$$(find "$(TOOLCHAIN)" -name 'libSceFios2.prx' 2>/dev/null | head -n 1)"; \
	RIGHT_SPRX="$$(find "$(TOOLCHAIN)" -name 'right.sprx' 2>/dev/null | head -n 1)"; \
	if [ -z "$$LIBC_PRX" ] || [ -z "$$FIOS_PRX" ] || [ -z "$$RIGHT_SPRX" ]; then \
		echo "Erro: modulos obrigatorios do PS4 nao encontrados no OpenOrbis Toolchain (libc.prx=$$LIBC_PRX, libSceFios2.prx=$$FIOS_PRX, right.sprx=$$RIGHT_SPRX)" >&2; \
		exit 1; \
	fi; \
	cp -f "$$LIBC_PRX" "$(PKG_DIR)/sce_module/libc.prx"; \
	cp -f "$$FIOS_PRX" "$(PKG_DIR)/sce_module/libSceFios2.prx"; \
	cp -f "$$RIGHT_SPRX" "$(PKG_DIR)/sce_sys/about/right.sprx"; \
	echo "Modulos PS4 incluidos: sce_module/libc.prx, sce_module/libSceFios2.prx, sce_sys/about/right.sprx"; \
	SSL_LIB_DIR="$$(sh ./ensure-libssl.sh "$(CURDIR)/$(BUILD_DIR)/libssl11")"; \
	cd $(PKG_DIR) && \
	$(CREATE_GP4) -out package.gp4 --content-id=$(CONTENT_ID) --files "eboot.bin sce_sys/about/right.sprx sce_sys/param.sfo sce_sys/icon0.png sce_sys/pic0.png sce_sys/pic1.png sce_module/libc.prx sce_module/libSceFios2.prx assets/server.url assets/font.ttf assets/font_bold.ttf" && \
	if [ -n "$$SSL_LIB_DIR" ]; then \
		LD_LIBRARY_PATH="$$SSL_LIB_DIR:$${LD_LIBRARY_PATH:-}" CLR_OPENSSL_VERSION_OVERRIDE=1.1 $(PKGTOOL) pkg_build package.gp4 ..; \
	else \
		$(PKGTOOL) pkg_build package.gp4 ..; \
	fi
	cp -f $(BUILD_DIR)/$(CONTENT_ID).pkg $(OUT_PKG)
	@echo "PHPlayer PS4 PKG gerado com sucesso: $(OUT_PKG) (v$(APP_VERSION))"

clean:
	rm -rf $(BUILD_DIR)
