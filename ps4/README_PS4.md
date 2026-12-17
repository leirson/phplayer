# PHPlayer para PlayStation 4 (`.pkg`)

Aplicativo homebrew instalável no **PlayStation 4** (FW 5.05 / 6.72 / 7.55 / 9.00 / 11.00+ com **GoldHEN / HEN**), construído com o **OpenOrbis PS4 Toolchain** + interface dedicada **1080p com suporte ao controle DualShock 4** (`/ps4/web/`).

- **Title ID**: `PHPL00001`
- **Content ID**: `IV0000-PHPL00001_00-PHPLAYERPS400001`
- **Versão**: `v2.2.13`

---

## Como instalar o `.pkg` no PlayStation 4

1. Baixe o arquivo **`phplayerps4.pkg`** pelo botão **Baixar PKG PS4** no PHPlayer (ou diretamente em **GitHub Releases** / **GitHub Actions → PlayStation 4 CI (PHPlayer PKG)**).
2. Copie o `phplayerps4.pkg` para a raiz de um pendrive formatado em **exFAT** ou **FAT32**.
3. No PS4 com **GoldHEN** ativo, acesse **★ GoldHEN → Package Installer** (ou **Configurações → ★ Debug Settings → Game → Package Installer**).
4. Selecione **`phplayerps4.pkg`** e aguarde concluir a instalação.
5. Abra o ícone **PHPlayer** na tela inicial do PS4:
   - Na primeira abertura, o teclado nativo do PS4 será aberto para você digitar o endereço do seu servidor PHP (ex.: `http://192.168.1.100:8085`).
   - O endereço fica salvo permanentemente em `/data/phplayer/server.url` no HD do PS4.
   - Para alterar o servidor depois, escolha **Alterar Servidor** no menu ou segure **△ (Triângulo)** ao abrir o app.

---

## Controles DualShock 4 na Interface PS4 (`/ps4/web/`)

| Botão DualShock 4 | Ação |
|---|---|
| **D-Pad / Analógico Esquerdo** | Navegar pelos menus, artistas, álbuns, músicas e vídeos |
| **× (Cruz)** | Confirmar / Reproduzir |
| **○ (Círculo)** | Voltar / Fechar player |
| **□ (Quadrado)** | Tocar / Pausar música ou vídeo |
| **△ (Triângulo)** | Abrir/Fechar **Tocando Agora** / Alternar letra |
| **L1 / R1** | Faixa anterior / Próxima faixa (ou capítulo anterior/próximo em Shows) |
| **L2 / R2** | Retroceder 10s / Avançar 10s |
| **OPTIONS** | Configurações / Trocar perfil |

---

## Como compilar o `.pkg` localmente (Linux / WSL)

O arquivo `phplayerps4.pkg` é compilado automaticamente pelo GitHub Actions (`.github/workflows/ps4.yml`) usando o **OpenOrbis PS4 Toolchain (`v0.5.3`)**.  
Para compilar manualmente na sua máquina Linux/WSL:

```bash
# 1. Instale Clang, LLD, Make, .NET 6/8 e o OpenOrbis PS4 Toolchain (v0.5.3)
export OO_PS4_TOOLCHAIN=/opt/OpenOrbis/PS4Toolchain

# 2. Gere os ícones e compile o phplayerps4.pkg
cd ps4
chmod +x build-pkg.sh
./build-pkg.sh
```

O pacote pronto será salvo em `../phplayerps4.pkg`.
