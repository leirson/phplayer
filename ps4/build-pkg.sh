#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

if [ -z "${OO_PS4_TOOLCHAIN:-}" ]; then
  if [ -d "/opt/OpenOrbis/PS4Toolchain" ]; then
    export OO_PS4_TOOLCHAIN="/opt/OpenOrbis/PS4Toolchain"
  elif [ -d "/lib/OpenOrbisSDK" ]; then
    export OO_PS4_TOOLCHAIN="/lib/OpenOrbisSDK"
  else
    echo "Erro: variavel OO_PS4_TOOLCHAIN nao definida."
    echo "Instale o OpenOrbis PS4 Toolchain (v0.5.3+) ou rode o workflow GitHub Actions (.github/workflows/ps4.yml)."
    exit 1
  fi
fi

echo "==> Gerando icones PS4 (icon0.png, pic0.png, pic1.png)..."
if command -v node >/dev/null 2>&1; then
  node generate-assets.mjs
fi

echo "==> Compilando PHPlayer PS4 PKG via OpenOrbis ($OO_PS4_TOOLCHAIN)..."
make clean
make pkg
echo "==> Concluido! Arquivo pronto: $(realpath ../phplayerps4.pkg)"
