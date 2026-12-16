#!/bin/sh
# Garante libssl.so.1.1 + libcrypto.so.1.1 para o PkgTool.Core (.NET Core 3.1)
# em distribuições Linux modernas (Ubuntu 22.04/24.04+, Debian 12+) que removem OpenSSL 1.1.
set -eu

DEST_DIR="${1:-./build/libssl11}"

# Se o sistema já possui libssl.so.1.1, não precisa baixar nada
if [ -f /usr/lib/x86_64-linux-gnu/libssl.so.1.1 ] || [ -f /lib/x86_64-linux-gnu/libssl.so.1.1 ] || [ -f /usr/lib64/libssl.so.1.1 ]; then
    exit 0
fi
if command -v ldconfig >/dev/null 2>&1 && ldconfig -p 2>/dev/null | grep -q 'libssl\.so\.1\.1'; then
    exit 0
fi

# Reutiliza extração anterior se já existir
EXISTING="$(find "$DEST_DIR" -name 'libssl.so.1.1' 2>/dev/null | head -n 1 || true)"
if [ -n "$EXISTING" ]; then
    dirname "$EXISTING"
    exit 0
fi

mkdir -p "$DEST_DIR"
DEB_FILE="$DEST_DIR/libssl1.1.deb"

try_download() {
    url="$1"
    [ -n "$url" ] || return 1
    echo "Baixando libssl1.1 para PkgTool.Core: $url" >&2
    curl -fsSL --connect-timeout 15 --max-time 60 "$url" -o "$DEB_FILE" && [ -s "$DEB_FILE" ]
}

DOWNLOADED=0

# 1) Descoberta dinâmica no espelho oficial kernel.org (Ubuntu)
if [ "$DOWNLOADED" -eq 0 ]; then
    KERNEL_BASE="https://mirrors.edge.kernel.org/ubuntu/pool/main/o/openssl"
    PKG_NAME="$(curl -fsSL --connect-timeout 15 "${KERNEL_BASE}/" 2>/dev/null | grep -oE 'libssl1\.1_1\.1\.1[^"<>]+_amd64\.deb' | sort -Vu | tail -n 1 || true)"
    if [ -n "$PKG_NAME" ] && try_download "${KERNEL_BASE}/${PKG_NAME}"; then
        DOWNLOADED=1
    fi
fi

# 2) Fallbacks diretos no kernel.org (Ubuntu Focal)
if [ "$DOWNLOADED" -eq 0 ]; then
    for url in \
        "https://mirrors.edge.kernel.org/ubuntu/pool/main/o/openssl/libssl1.1_1.1.1f-1ubuntu2.24_amd64.deb" \
        "https://mirrors.edge.kernel.org/ubuntu/pool/main/o/openssl/libssl1.1_1.1.1f-1ubuntu2_amd64.deb"; do
        if try_download "$url"; then
            DOWNLOADED=1
            break
        fi
    done
fi

# 3) Descoberta dinâmica + fallback direto no Debian (Bullseye)
if [ "$DOWNLOADED" -eq 0 ]; then
    DEBIAN_BASE="http://ftp.debian.org/debian/pool/main/o/openssl"
    PKG_NAME="$(curl -fsSL --connect-timeout 15 "${DEBIAN_BASE}/" 2>/dev/null | grep -oE 'libssl1\.1_1\.1\.1[^"<>]+_amd64\.deb' | sort -Vu | tail -n 1 || true)"
    if [ -n "$PKG_NAME" ] && try_download "${DEBIAN_BASE}/${PKG_NAME}"; then
        DOWNLOADED=1
    elif try_download "${DEBIAN_BASE}/libssl1.1_1.1.1w-0+deb11u1_amd64.deb"; then
        DOWNLOADED=1
    fi
fi

if [ "$DOWNLOADED" -eq 0 ]; then
    echo "Erro: nao foi possivel baixar libssl1.1 para o PkgTool.Core." >&2
    exit 1
fi

# Extrai o pacote .deb localmente sem precisar de sudo
if command -v dpkg-deb >/dev/null 2>&1; then
    dpkg-deb -x "$DEB_FILE" "$DEST_DIR"
else
    (
        cd "$DEST_DIR"
        ar x "$(basename "$DEB_FILE")"
        DATA_TAR="$(ls data.tar.* 2>/dev/null | head -n 1)"
        tar -xf "$DATA_TAR"
    )
fi

FOUND="$(find "$DEST_DIR" -name 'libssl.so.1.1' 2>/dev/null | head -n 1 || true)"
if [ -z "$FOUND" ]; then
    echo "Erro: libssl.so.1.1 nao encontrado apos extracao do pacote." >&2
    exit 1
fi

dirname "$FOUND"
