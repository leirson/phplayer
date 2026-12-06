<?php
$changelog = <<<EOT
v2.0.5
- **Incremento de versão unificada (`v2.0.5` / `versionCode 205`) e reforço anti-cache na atualização via GitHub (`android-tv/`, `version.php`)**:
  - Versão incrementada para **v2.0.5** (`versionCode 205`) em todos os aplicativos (Android TV, Android Mobile, Smart TV LG webOS, Smart TV Samsung Tizen e Web PHP) para disparar a detecção de nova versão e permitir atualização direta do **`phplayertv.apk`** pelo GitHub.
  - Adicionado parâmetro anti-cache (`Cache-Control: no-cache` + timestamp) no download do `phplayertv.apk` em `TvAppUpdater.kt` para evitar que o CDN do GitHub entregue uma versão em cache antiga do APK.

v2.0.4
- **Correções de compilação, exibição em TV e publicação automática do APK do Android TV (`android-tv/`, `.github/workflows/android.yml`, `Dockerfile`, `server.ts`, `index.php`)**:
  - **Publicação automática de `phplayertv.apk` e `phplayer.apk` no GitHub Actions**: O workflow `.github/workflows/android.yml` agora publica automaticamente os APKs recém-compilados na raiz do repositório (`phplayertv.apk` e `phplayer.apk`) a cada push na branch principal, garantindo que o atualizador interno da Android TV e os links de download sempre recebam a versão mais nova.
  - **Correções de exibição e foco D-Pad no Android TV**: Convertida a aba **Configurações** para `LazyColumn` com alturas fixas nos cartões de **Temas** e **Proteção de Tela**, adicionado botão dedicado **Recolher menu** de largura total no topo do menu lateral esquerdo para foco imediato pelo controle remoto, corrigida a captura em tempo real das 24 bandas de espectro (`rememberUpdatedState`) e reforçadas as anotações `@file:OptIn(UnstableApi::class)` e tipagem `Array<AudioProcessor>` no `TvMediaManager` e `SpectrumAudioProcessor`.
  - **Empacotamento atualizado no Docker e Preview**: Incluídas as pastas `android/` e `android-tv/` no `Dockerfile` e adicionada rota direta de download do projeto Android TV `.ZIP` no preview (`server.ts` / `src/App.tsx`).

v2.0.3
- **Grandes recursos visuais e de personalização no aplicativo Android TV (`android-tv/`)**:
  - **Temas completos do Player de TV**: Adicionados **6 temas** em **Configurações → Temas do Player de TV** (*Oceano Ciano*, *Cinema Carmesim*, *Hi-Fi Esmeralda*, *Galáxia Violeta*, *Vinil Âmbar* e *OLED Puro*) que alteram dinamicamente as cores de toda a interface (fundo, menu lateral, cartões, destaques, botões, mini player, player expandido, player de vídeo e proteção de tela) com persistência automática.
  - **Proteção de Tela configurável (anti burn-in)**: Adicionada seção **Proteção de Tela** em **Configurações** com escolha do tempo de inatividade (`Desativada`, `1 min`, `2 min`, `5 min`, `10 min`, `15 min`), **4 estilos visuais** (*Espectro Neon*, *Relógio & Capa OLED*, *Disco de Vinil* e *OLED Minimalista*) e botão **Testar Proteção de Tela Agora**. Exibe sempre o **nome do artista** e o **nome da música** em destaque com movimento suave anti burn-in, **nunca ativa durante a reprodução de Shows ou Clipes** e fecha instantaneamente ao pressionar qualquer tecla do controle remoto.
  - **Menu lateral esquerdo recolhível e modo somente ícones**: Adicionado botão para recolher/expandir o menu lateral esquerdo com transição suave e opção em **Configurações → Menu Lateral Esquerdo** para mantê-lo **sempre recolhido mostrando somente os ícones**.
  - **Espectro de áudio em tempo real no player expandido**: Adicionado analisador de espectro de 24 bandas em tempo real (`SpectrumAudioProcessor` integrado direto no pipeline PCM do ExoPlayer, sem exigir permissão de microfone) exibindo barras que reagem à batida da música ao expandir o player **Tocando Agora**.
  - **Player de vídeo mais limpo mantendo o efeito MTV**: Removido o botão **MTV** da barra superior do player de vídeo mantendo intacto o efeito automático **MTV Lower-Third** em Clipes e Shows (além do atalho pela tecla **INFO** do controle remoto).

v2.0.2
- **Correção definitiva do efeito estilo MTV (Lower-Third) no aplicativo Android TV (`android-tv/`)**:
  - Corrigida a exibição do cartão **MTV Lower-Third** para funcionar tanto em **Clipes** (automaticamente no início do vídeo e novamente nos últimos 12 segundos, com paridade total ao Web, LG webOS e Samsung Tizen) quanto em **Shows com capítulos** (a cada troca de capítulo ou salto via `CH+/CH-`) e **Shows sem capítulos marcados** (exibição automática no início do show).
  - Corrigida a ordem de camadas (`zIndex`) para o cartão MTV aparecer sempre **acima dos controles do player (OSD)** e ajustado o disparo para aguardar o fim do buffering antes de iniciar a contagem de 6,4 segundos, evitando que o efeito expirasse antes da imagem aparecer.
  - Adicionado botão rápido **MTV** na barra superior do player e atalho pela tecla **INFO** do controle remoto para reexibir o cartão MTV a qualquer momento durante o vídeo.

v2.0.1
- **Nova Skill Oficial Amazon Alexa (AudioPlayer) integrada ao PHP (`alexa.php`, `alexa-skill/`, `api.php`, `index.php` e `Dockerfile`)**:
  - Criado o endpoint completo **`/alexa.php`** compatível com o **Amazon Alexa Skills Kit (AudioPlayer)** para reproduzir músicas, artistas, álbuns, playlists, favoritas e rádios cadastradas no PHPlayer diretamente em dispositivos **Amazon Echo / Alexa** por comandos de voz em português (`pt-BR`).
  - **Streaming compatível e seguro para Alexa**: Verificação criptográfica das requisições Amazon (`SignatureCertChainUrl`, certificado X.509 `echo-api.amazon.com`, `Signature-256`/`Signature`, timestamp `±150s` e `Skill ID`), URLs de áudio/capa assinadas via HMAC-SHA256 com validade temporária, suporte a **HTTP Byte Range (`206 Partial Content`)**, transcodificação automática via **FFmpeg** para MP3 192 kbps em arquivos `.flac`/`.ogg`/`.wav`/`.wma`, relay HTTPS seguro para rádios HTTP cadastradas e fila contínua (`AudioPlayer.PlaybackNearlyFinished`) persistida no MySQL (`alexa_sessions`).
  - **Pacote completo da Skill (`/alexa-skill/`)**: Inclui manifesto oficial (`skill-package/skill.json` com interface `AUDIO_PLAYER`), modelo de interação em português (`pt-BR.json`) com comandos para música, artista, álbum, playlist, favoritas, rádio, aleatório, "o que está tocando", próxima/anterior, pausar/continuar, shuffle e loop, além de guia passo a passo (`README_ALEXA_SKILL.md`).
  - **Integração no painel Web (`index.php` e `api.php`)**: Adicionado cartão **Amazon Alexa Skill (Echo / Áudio por Voz)** no menu **Aplicativos** com modal dedicado para configurar URL Pública HTTPS, Skill ID, usuário padrão, validação de assinatura e FFmpeg, diagnósticos em tempo real, cópia em 1 clique do endpoint `/alexa.php` e do JSON `pt-BR.json`, além do download dinâmico do pacote `.ZIP` já pré-configurado (`?route=download_alexa_skill`).

v2.0.0
- **Novo Aplicativo Oficial para Smart TV Samsung (Tizen OS) com paridade completa ao Android TV (`samsung-tizen/`, `phplayertizen.wgt`, `api.php`, `index.php`, `Dockerfile` e `.github/workflows/tizen.yml`)**:
  - Criado o aplicativo **PHPlayer TV para Samsung Tizen** (`PHPlYrTzn1.PHPlayerTV`), empacotado automaticamente em **`phplayertizen.wgt`** na raiz do projeto (com ícone 512×512 PNG, manifesto oficial W3C Widget `config.xml`, metadados `.project`/`.tproject` para importação direta no **Tizen Studio**, empacotador zero-dependências `samsung-tizen/pack-wgt.mjs` e workflow GitHub Actions).
  - **Paridade completa com Android TV**: Banner Hero na aba **Início** com ações rápidas (**Tocar Aleatório**, **Assistir Shows**, **Atualizar**), **Seletor de Perfis estilo Netflix ("Quem está assistindo?")**, modo **Visitante**, abas completas (**Início**, **Artistas A–Z**, **Álbuns**, **Músicas**, **Favoritas**, **Playlists**, **Shows**, **Clipes**, **Rádios**, **Podcasts**, **Buscar** e **Configurações**), filtro por artista em Shows/Clipes, **marcação automática e manual de vídeos já vistos (`✓ VISTO`) por perfil**, player de vídeo HD com capítulos (`CH+/CH-`), legendas sincronizadas (`.srt`/`.vtt`/`.lrc` com tecla `CC`), cartão **MTV Lower-Third**, transcodificação FFmpeg AC-3 → AAC e verificação de atualização via GitHub (`phplayertizen.wgt`).
  - **Integração nativa Samsung Tizen**: Registro completo das teclas do controle remoto Samsung (`Return 10009`, `Exit 10182`, `Play/Pause 10252`, `TrackNext/Prev`, `Caption 10221`, `CH+/CH-` e teclas coloridas), controle automático de descanso de tela (`webapis.appcommon.setScreenSaver`), pausa automática em segundo plano (`visibilitychange`) e saída nativa via `tizen.application.getCurrentApplication().exit()`.
  - **Integração no menu "Aplicativos" (`index.php` e `api.php`)**: Adicionado cartão **PHPlayer Smart TV Samsung (Tizen)** com download dinâmico do **`phplayertizen.wgt`** pré-configurado com a URL do servidor (`?route=download_tizen_wgt`), acesso direto pelo navegador da TV (`/samsung-tizen/`) e download do projeto pronto para o Tizen Studio (`?route=download_tizen_tv_app`).

v1.9.9
- **Símbolo de Checked (Visto ✓) nos vídeos já assistidos no aplicativo Android TV (`android-tv/`)**:
  - Os cartões de **Shows** e **Clipes** (nas abas **Início**, **Shows**, **Clipes** e **Buscar**) agora exibem automaticamente o selo verde **✓ VISTO** no canto superior esquerdo da capa e o ícone de confirmação (`CheckCircle`) ao lado do título nos vídeos já assistidos, além do contador de vídeos vistos no cabeçalho da aba.
  - O histórico de vídeos vistos é salvo automaticamente por perfil/usuário em `SharedPreferences` assim que o vídeo inicia ou conclui a reprodução, e também pode ser alternado manualmente pelo botão **Visto / Marcar visto** na barra superior do player de vídeo.

v1.9.8
- **Arquivo de Cenário UX oficial para submissão na LG Content Store / Seller Lounge (`PHPlayer_TV_LG_UX_Scenario.pptx`, `lg-webos/build-ux-scenario.mjs` e `index.php`)**:
  - Gerada apresentação PowerPoint widescreen 16:9 (**12 slides**) pronta para upload no portal **LG Seller Lounge**, contendo metadados do pacote (`com.phplayer.webostv`), mapa de navegação de telas, tabela completa de mapeamento do controle remoto LG (D-Pad, Back 461, Media Keys, `CH+/CH-`, teclas coloridas e Magic Remote), mockups de todas as telas (Perfis estilo Netflix, Login/Servidor, Início, Catálogo Musical/Detalhes, Rádios/Podcasts/Busca, Player de Áudio, Player de Vídeo HD com Capítulos/Legendas/MTV, Configurações/Update/Diálogo de Saída), checklist de conformidade QA e ficha de credenciais de teste.
  - Adicionado link direto **Cenário UX LG Store (.PPTX)** no menu **Aplicativos → PHPlayer Smart TV LG (webOS)** (`index.php`) e exclusão automática do `.pptx` no empacotamento do `phplayerlg.ipk`.

v1.9.7
- **Versionamento unificado automático entre Web PHP, Smart TV LG (webOS), Android e Android TV (`version.php`, `AGENTS.md` e `sync-php-to-ts.cjs`)**:
  - Definida a diretriz oficial de versionamento único: qualquer alteração feita no aplicativo Web ou em qualquer aplicativo de TV/Celular incrementa `PHPLAYER_VERSION` em `version.php` e sincroniza exatamente a mesma versão em todos os aplicativos (`lg-webos/` + `phplayerlg.ipk`, `android/` e `android-tv/`).
  - Atualizado `sync-php-to-ts.cjs` para propagar automaticamente `PHPLAYER_VERSION` (e o `versionCode` correspondente do Android) para todos os manifestos e reconstruir o `phplayerlg.ipk` a cada sincronização.

v1.9.6
- **Verificação automática de versão no GitHub e atualização pelo próprio aplicativo na Smart TV LG, Android e Android TV (`api.php`, `lg-webos/`, `android/` e `android-tv/`)**:
  - **Android Mobile (`phplayer.apk`) e Android TV (`phplayertv.apk`)**: Verificação automática ao abrir o aplicativo e botão manual em **Configurações → Atualização do Aplicativo (GitHub)** consultando o repositório oficial `leirson/phplayer`. Ao detectar nova versão, exibe alerta/banner de atualização, baixa o APK com barra de progresso em tempo real (usando `raw.githubusercontent.com/leirson/phplayer/main/` com fallbacks automáticos), valida a integridade do pacote ZIP/APK (`PK\x03\x04`) e abre diretamente o instalador nativo do Android via `FileProvider` (solicitando permissão de fontes desconhecidas quando necessário).
  - **Smart TV LG webOS (`phplayerlg.ipk`)**: Consulta a versão publicada no GitHub (com fallback automático via `api.php?route=check_app_update&platform=lg` para TVs LG com certificados SSL antigos), exibe banner no topo e cartão dedicado em **Configurações**, e permite atualizar pelo próprio app tentando primeiro a instalação nativa via **Homebrew Channel Luna Service** (`luna://org.webosbrew.hbchannel.service/install` com `ipkUrl`), além de recarga automática no modo navegador e download direto do `phplayerlg.ipk`.
  - **Rota auxiliar na API PHP (`api.php?route=check_app_update`)**: Endpoint seguro restrito ao repositório oficial `leirson/phplayer`, retornando a versão mais recente, resumo das novidades e URLs diretas de download para `android`, `android_tv` e `lg`.

v1.9.5
- **Correção do empilhamento lateral na Smart TV LG + Seletor de Perfis estilo Netflix na TV LG e Android TV (`lg-webos/`, `phplayerlg.ipk` e `android-tv/`)**:
  - **Menu lateral e conteúdo travados lado a lado na TV LG (`lg-webos/css/tv.css`)**: Corrigido o bug onde a lista de Shows em Destaque, Artistas e demais abas aparecia abaixo do menu esquerdo em TVs LG webOS mais antigas. O shell principal agora usa posicionamento absoluto travado (`.tv-sidebar` à esquerda `left: 0; width: 17.5rem;` e `.tv-workspace` ao lado `left: 17.5rem; right: 0;`), declaração `display: block` explícita para tags HTML5 (`<main>`, `<aside>`, `<section>`) e prefixos `-webkit-flex` em todos os containers.
  - **Tela de Seleção de Perfis estilo Netflix ("Quem está assistindo?") na TV LG e Android TV**: Ao fazer login pela primeira vez com usuário e senha, o perfil é salvo com avatar colorido e iniciais. Nas próximas vezes que o aplicativo for aberto na **Smart TV LG** ou na **Android TV**, a tela de perfis é exibida automaticamente para entrar com 1 clique **sem precisar digitar a senha novamente**, com suporte a múltiplos perfis (`+ Adicionar Perfil`), botão **Trocar Perfil** na barra lateral e nas Configurações, e modo **Gerenciar Perfis** para remover contas salvas.

v1.9.4
- **Correção completa do layout do aplicativo Smart TV LG (webOS) (`lg-webos/` e `phplayerlg.ipk`)**:
  - **Layout 100% fluido (`720p` / `1080p` / `4K`) sem distorção ou recorte lateral**: Removida a escala forçada via `transform: scale()` em container fixo `1920×1080` que encolhia/cortava a tela nas TVs LG; toda a interface agora ocupa `100% × 100%` da tela com escala proporcional limpa via `rem` (`html { font-size }`) e `min-width: 0; min-height: 0` em todos os painéis flex.
  - **Compatibilidade total de Flexbox no webOS 3.5 a 24+**: Cartões de vídeos, álbuns, artistas, podcasts, playlists, linhas de músicas/rádios/capítulos e itens da barra lateral migrados de `<button>` para `<div role="button" tabindex="0" data-focusable="true">`, eliminando bugs de colapso/desalinhamento de `<button style="display:flex">` nas versões mais antigas do Chromium webOS.
  - **Capas sem sobreposição e ícones na barra lateral**: Reestruturado o componente de capas (`.art-placeholder`, `.art-fallback-letter` e `.art-img.loaded`) para evitar texto e imagem lado a lado/estourando o card, além da adição de ícones SVG vetoriais limpos em todas as abas do menu lateral.

v1.9.3
- **Correção definitiva de CORS duplicado no Apache e servidor padrão `http://192.168.8.100:8085` na TV LG (`.htaccess`, `api.php`, `lg-webos/` e `Dockerfile`)**:
  - **Correção do cabeçalho `Access-Control-Allow-Origin` duplicado (`*, *`)**: Substituído `Header always set` por `Header unset` + `Header set` no `.htaccess` e reforçado `replace=true` nos cabeçalhos CORS do `api.php`, evitando que o Apache + PHP enviassem dois cabeçalhos `Access-Control-Allow-Origin: *` simultâneos (causa direta do bloqueio de conexão na Smart TV LG).
  - **Endereço padrão pré-preenchido (`http://192.168.8.100:8085`)**: Configurado automaticamente em `lg-webos/js/config.js`, `lg-webos/index.html` e no pacote `phplayerlg.ipk`, ignorando antigos valores `localhost` salvos em `localStorage`, com teste automático de conexão ao abrir a tela de login.
  - **Diagnóstico detalhado e compatibilidade ampliada na TV LG**: Diferenciação automática entre bloqueio de CORS e rede/firewall na porta `8085`, `user-select: text` habilitado nos campos de texto para o teclado virtual LG, polyfill de `Promise` para TVs webOS antigas e inclusão de `lg-webos/` e `phplayerlg.ipk` no `Dockerfile`.

v1.9.2
- **Correção de conexão do aplicativo Smart TV LG (webOS) ao servidor PHP (`lg-webos/`, `api.php`, `.htaccess` e `index.php`)**:
  - **Eliminação de bloqueios de CORS Preflight (`OPTIONS`)**: Removidos cabeçalhos customizados que disparavam preflight em origem `file://` da TV LG (`X-Username` substituído apenas pelo parâmetro `admin_username`, e `POST` enviado em `text/plain` JSON com fallback automático para `application/x-www-form-urlencoded`).
  - **Resolução automática de redirecionamento e protocolo (`HTTP` ↔ `HTTPS`)**: O login agora resolve redirecionamentos do servidor via `GET android_ping` antes de enviar o `POST`, alterna automaticamente entre `http://` e `https://` em caso de falha de rede/certificado e exibe a URL exata testada na tela de diagnóstico.
  - **Compatibilidade com webOS 3.5 a 24+**: Adicionado cabeçalho `Access-Control-Allow-Private-Network: true` (`api.php` e `.htaccess`), substituído `inset: 0` por `top/right/bottom/left` no CSS da TV, corrigida chamada `play().catch` em versões antigas do Chromium webOS e navegação de teclado virtual (`Enter` avança entre Servidor → Usuário → Senha).
  - **Geração dinâmica do `phplayerlg.ipk` pré-configurado (`?route=download_webos_ipk`)**: Ao clicar em **Baixar IPK TV LG** no menu **Aplicativos**, o servidor já entrega o `phplayerlg.ipk` com a URL do seu servidor PHP embutida automaticamente.

v1.9.1
- **Novo Aplicativo para Smart TV LG (webOS) (`lg-webos/`, `phplayerlg.ipk`, `index.php` e `api.php`)**:
  - Criado o aplicativo oficial **PHPlayer TV para LG webOS** (`com.phplayer.webostv`), empacotado em **`phplayerlg.ipk`** na raiz do projeto (com ícones `icon.png` 80×80 e `largeIcon.png` 130×130, script zero-dependências `lg-webos/pack-ipk.mjs` e workflow `.github/workflows/webos.yml` usando `@webos-tools/cli`).
  - **Navegação 10-foot (1920×1080 escalável)** com suporte completo a **Controle Direcional (D-Pad)**, **LG Magic Remote** e teclas dedicadas da TV LG (`Voltar`, `Play/Pause/RW/FF`, `CH+/CH-`, e teclas coloridas `Vermelho`=Legendas, `Verde`=Capítulos, `Amarelo`=Proporção, `Azul`=Áudio/FFmpeg).
  - **Paridade completa de recursos via `api.php`**: Login no servidor, Início, Artistas A–Z, Álbuns, Favoritas, Playlists, Shows HD com **Efeito MTV (Lower-Third)**, gaveta de capítulos, legendas sincronizadas (`.srt`/`.vtt`/`.lrc`), transcodificação FFmpeg AC-3 → AAC, marcação de capítulos para administradores, Clipes (`%ARTISTA% - %MUSICA%`) com efeito MTV, Rádios Online (com fallback proxy), Podcasts (com cadeia de fallback em 4 estágios), Busca Global, Fila e Letras.
  - **Integração no menu "Aplicativos" (`index.php` e `api.php`)**: Adicionado cartão **PHPlayer Smart TV LG (webOS)** com download direto do **`phplayerlg.ipk`**, abertura direta no navegador da TV (`/lg-webos/`) e download do projeto fonte pré-configurado (`?route=download_webos_tv_app`).

v1.9.0
- **Correção do erro `ERROR_CODE_IO_BAD_HTTP_STATUS` ao reproduzir Podcasts na Android TV (`api.php` e `android-tv/`)**:
  - **API PHP (`case 'stream'` e `case 'podcasts'`)**: Uso de `User-Agent` nativo de player de podcast e `HTTP/1.1` no streaming cURL (evitando bloqueios `HTTP 403` de WAF/Cloudflare), retry automático sem cabeçalho `Range` em caso de erro `4xx`, recuperação automática da URL atualizada direto do feed RSS salvo em `settings` quando o arquivo/sidecar `.url` estiver ausente ou com link assinado expirado (`401`/`403`/`404`/`410`), e validação segura de `Content-Range` para arquivos locais.
  - **App Android TV (`TvMediaManager.kt` e `PhPlayerApi.kt`)**: Substituição do `User-Agent` de navegador pelo `User-Agent` nativo do player (`PHPlayerTV/1.9`), cadeia automática de fallback em 4 estágios (`route=stream` → URL direta do episódio → arquivo estático no servidor → `route=proxy_radio`) e exibição do código HTTP exato em caso de falha.

v1.8.9
- **Menu "Aplicativos" com download direto dos APKs (`index.php` e `api.php`)**:
  - Renomeado o item do menu lateral `App Android (API)` para **Aplicativos**.
  - Adicionados links diretos de download para os arquivos na raiz do servidor: **`phplayer.apk`** (Celular Android) e **`phplayertv.apk`** (Android TV), com detecção automática de disponibilidade e tamanho via `api.php?route=android_ping`, mantendo o download opcional do código-fonte `.ZIP`.

v1.8.8
- **Correções no Aplicativo Android TV (`android-tv/`) e API PHP (`api.php`)**:
  - **Remoção do menu "Músicas"**: Removido o item `Músicas` do menu lateral da Android TV (mantendo Início, Artistas, Álbuns, Favoritas, Playlists, Shows, Clipes, Rádios, Podcasts, Buscar e Config.).
  - **Correção no login com usuário e senha na Android TV**: Preservado o método `POST` e o corpo JSON em redirecionamentos HTTP/HTTPS (`301`/`302`/`307`/`308`), limpeza de BOM/prefixos antes do JSON, busca case-insensitive de usuário na `api.php`, desativação de auto-capitalização/autocorreção nos campos de login da TV com botão para exibir/ocultar senha e correção do foco D-Pad nos botões.
  - **Correção nas capas e reprodução de Podcasts**: Leitura correta das chaves camelCase retornadas pela API (`coverUrl`, `fileName`, `createdAt`, `remoteUrl`), `User-Agent` compatível no carregamento das capas, habilitação de redirecionamentos cross-protocol (`HTTP` ↔ `HTTPS`) e timeouts maiores no ExoPlayer, ampliação de redirecionamentos cURL e detecção correta de `PODCAST_DIR` e MIME types na rota `stream`, além de fallback automático para URL direta e exibição de status/erro no player.

v1.8.7
- **Leitura automática do padrão `%ARTISTA% - %MUSICA%.mp4` nos Clipes (`api.php` e `index.php`)**:
  - Os arquivos de videoclipes no formato **`%ARTISTA% - %MUSICA%.mp4`** (e demais extensões de vídeo, incluindo prefixo opcional de faixa como `01 - Artista - Música.mp4`) agora têm o **Artista** e o **Título da Música** separados automaticamente na biblioteca, no cabeçalho do player, no efeito estilo MTV (Lower-Third), na versão Mobile e no app Android TV.
  - Clipes colocados diretamente na raiz da pasta de clipes nesse padrão também são agrupados automaticamente pelo nome do artista (com busca da foto oficial do artista), em vez de ficarem todos em `Diversos`.

v1.8.6
- **Efeito estilo MTV (Lower-Third) para exibição do nome do vídeo em Clipes** no PHP (`index.php` e `mobile.php`):
  - Ao iniciar a reprodução de um videoclipe (e novamente nos segundos finais, como nos créditos clássicos da MTV), o player exibe no canto inferior esquerdo o cartão animado estilo **MTV** com a barra vertical amarela, etiqueta `CLIPE`, equalizador animado, duração, nome do artista em caixa alta e título do clipe entre aspas em amarelo MTV (inclusive em Tela Completa e Fullscreen).

v1.8.5
- **Conversor de Vídeo para MP4 integrado no PHP (`api.php` e `index.php`)**:
  - Adicionado módulo completo de conversão de vídeos (Shows e Clipes em `MKV`, `AVI`, `VOB`, `MOV`, `WMV`, `MPEG`, `TS`, `WEBM`, etc.) para **MP4 otimizado (H.264 + AAC estéreo + FastStart)** via **FFmpeg** em segundo plano, acessível exclusivamente para administradores pelas abas **Shows**, **Clipes**, cartões de vídeo (`MP4`), barra do **Player de Vídeo** e **Configurações → Diretórios de Mídia**.
  - Suporte a 3 modos (**Automático**, **Rápido / Remux** sem perda de vídeo quando compatível e **Compatibilidade Máxima H.264 + AAC**), 3 níveis de qualidade (`CRF 19/22/26` + `AAC 256/192/128 kbps`), seleção de faixa de áudio e opção de **substituir o vídeo original** migrando automaticamente os capítulos (`video_chapters`) e capas (`video_covers`) para o novo arquivo `.mp4`.
  - Acompanhamento em tempo real com barra de progresso (`0–100%`), tempo processado, velocidade (`x`), tamanho de saída, cancelamento seguro (removendo o arquivo temporário sem afetar o original) e histórico das conversões recentes.

v1.8.4
- **Efeito estilo MTV (Lower-Third) para capítulos no aplicativo Android TV (`android-tv/`)**:
  - Adicionado o cartão animado estilo **MTV** no canto inferior esquerdo do player de vídeo da TV (`VideoPlayerScreen.kt` e `TvMediaManager.kt`) com barra vertical amarela animada, etiqueta `CAP. XX`, equalizador animado de 3 barras, tempo do capítulo, nome do artista em caixa alta, título do capítulo entre aspas em amarelo MTV e nome do show.
  - Disparado automaticamente tanto na transição natural entre capítulos durante a reprodução quanto ao saltar de capítulo pela gaveta lateral ou teclas `CH+`/`CH-` do controle remoto, ajustando-se automaticamente quando a barra de controles ou legendas estiverem visíveis.

v1.8.3
- **Efeito estilo MTV (Lower-Third) para exibição do nome do capítulo nos vídeos** no PHP (`index.php` e `mobile.php`):
  - Ao iniciar um capítulo, avançar naturalmente para a próxima música do show ou saltar via painel/menu/`CH+`/`CH-`, o player exibe no canto inferior esquerdo um crédito animado estilo **MTV** com barra amarela vertical, varredura luminosa, etiqueta `CAP. XX` com equalizador animado e tempo, nome do artista em caixa alta, título do capítulo entre aspas em amarelo MTV e nome do show, recolhendo suavemente após alguns segundos (inclusive em Tela Completa e Fullscreen).

v1.8.2
- **Workflow oficial `.github/workflows/android.yml` na raiz do repositório e Gradle Wrapper completo em `android/` e `android-tv/`**:
  - Criado `.github/workflows/android.yml` na raiz executando `chmod +x gradlew` e `./gradlew assembleDebug assembleRelease` diretamente dentro dos subdiretórios `android-tv/` (gerando o artefato `PHPlayer-Android-TV-APK`) e `android/` (gerando `PHPlayer-Android-Mobile-APK`).
  - Adicionados os arquivos oficiais do Gradle Wrapper 8.5 (`gradlew`, `gradlew.bat` e `gradle/wrapper/gradle-wrapper.jar`) também em `android/` e preservada a permissão executável no ZIP gerado pelo `api.php`.

v1.8.1
- **Correção na compilação do aplicativo Android TV (`android-tv/` e `api.php`)**:
  - Adicionados os arquivos oficiais do **Gradle Wrapper 8.5** (`gradlew`, `gradlew.bat` e `gradle/wrapper/gradle-wrapper.jar` com verificação SHA-256) dentro de `android-tv/`, corrigindo o erro `chmod: cannot access 'gradlew': No such file or directory` em pipelines de compilação (GitHub Actions / Linux / Windows).
  - Atualizado o workflow `.github/workflows/build-tv-apk.yml` para detectar automaticamente a pasta do projeto (tanto na raiz quanto em `android-tv/` ou `PHPlayerAndroidTV/`), compilar os APKs Debug/Release e publicar os artefatos, além de preservar a permissão executável (`chmod 755`) do `gradlew` dentro do ZIP gerado em `?route=download_android_tv_app`.

v1.8.0
- **Novo Aplicativo Nativo para Android TV / Google TV (`android-tv/`, `api.php` e `index.php`)**:
  - Projeto nativo em **Kotlin + Jetpack Compose + Media3 ExoPlayer** otimizado para navegação 100% por controle remoto (D-Pad) e launcher Leanback de TV, conectado exclusivamente via `api.php`.
  - **Todos os recursos de Música via API**: Início, Artistas (com barra alfabética A–Z, fotos oficiais e Top 10 do artista), Álbuns, Músicas, Favoritos sincronizados, Playlists, Rádios Online (com fallback automático via proxy), Podcasts, Busca Global, Player em tela cheia com Fila, Aleatório, Repetir e Letras em tempo real.
  - **Todos os recursos de Vídeo (Shows & Clipes) com Capítulos**: Player HD Media3 ExoPlayer, gaveta lateral de capítulos e navegação rápida `CH+`/`CH-`, legendas sincronizadas (`.srt`/`.vtt`/`.lrc` do show inteiro e por capítulo com `CC ON/OFF`), troca de faixas de áudio com transcodificação automática FFmpeg AC-3 → AAC, proporção (`Original`/`Stretch`/`Zoom`) e marcação de novos capítulos para administradores diretamente na TV (`?route=video_chapters_save`).
  - Nova rota `?route=download_android_tv_app` no `api.php` e botão **Baixar App Android TV (.ZIP)** no modal do Aplicativo Android (`index.php`), já entregando o projeto pré-configurado com a URL do servidor PHP.

v1.7.9
- **Download e gerenciamento de legenda `.srt` para o show inteiro** no PHP (`api.php`, `index.php` e `mobile.php`):
  - Nova rota `?route=video_subtitle_download` permitindo baixar a legenda `.srt` do **show inteiro** (usando diretamente o arquivo `<nomedoshow>.srt`/`.vtt` ou gerando automaticamente um `.srt` completo unindo todas as legendas dos capítulos com tempos absolutos), além do download individual de cada capítulo `.srt`.
  - Nova barra e formulário **Legenda do Show Inteiro (.SRT)** no painel do player (Desktop e Mobile) com botões **Baixar .SRT**, **Importar Arquivo / Editar**, **Unir Capítulos em .SRT** e **Remover** (`?route=video_show_subtitle_save`), exibindo a legenda do show inteiro em tempo real sobre o vídeo com controle **Legenda: ON/OFF**.

v1.7.8
- **Gravação e leitura automática das legendas dos capítulos em `<nomedocapitulo>.srt` na pasta do artista** no PHP (`api.php`, `index.php` e `mobile.php`):
  - Ao salvar capítulos com legenda (`?route=video_chapters_save`), cada legenda é gravada automaticamente dentro da pasta do artista como `<nomedocapitulo>.srt` em formato `.srt` padrão UTF-8 (convertendo `.vtt`, `.lrc` ou texto livre automaticamente para blocos `.srt` numerados) e removida da pasta quando a legenda ou o capítulo é excluído/renomeado.
  - Ao abrir um show (`?route=video_chapters`), caso algum capítulo esteja sem legenda no banco de dados, o sistema pesquisa automaticamente o arquivo `<nomedocapitulo>.srt` dentro da pasta do artista, carrega no player e sincroniza com o banco de dados.

v1.7.7
- **Legendas em capítulos de vídeos (Shows)** no PHP (`api.php`, `index.php` e `mobile.php`):
  - Adicionado suporte para cadastrar, editar e importar legendas diretamente em cada capítulo do show (texto livre/nota ou legendas sincronizadas `.SRT`, `.VTT` e `.LRC`), com botão rápido **CC** em cada capítulo, importação de arquivo no formulário e suporte opcional a `|| Legenda` na importação em massa e no arquivo `.txt` do vídeo.
  - A coluna `subtitle` é criada automaticamente na tabela `video_chapters` (`api.php`) e o player exibe as legendas sobre o vídeo em tempo real (ajustando automaticamente os tempos relativos `.SRT`/`.VTT`/`.LRC` para o início do capítulo, inclusive em modo Tela Completa, Fullscreen e transcodificação AC-3), com controle **Legenda: ON/OFF** na barra superior, Fullscreen, menu do botão direito, tecla `C` e versão Mobile.
  - Adicionado também suporte automático a arquivos de legenda `.srt` ao lado do vídeo (convertidos em WebVTT sob demanda em `?route=video_subtitle`).

v1.7.6
- **Limpeza do cabeçalho na página "ARTISTA EXCLUSIVO"** no PHP (`index.php`):
  - Removidos os botões **Top 10** e **Remover Duplicadas** do cabeçalho da página de detalhes do artista (**ARTISTA EXCLUSIVO**), mantendo o botão **Top 10 Músicas** nos cartões da lista de artistas e o botão **Remover Músicas Duplicadas** nas Configurações.

v1.7.5
- **Correção e reforço na remoção de músicas duplicadas dos artistas** no PHP (`api.php` e `index.php`):
  - Corrigida falha silenciosa em tags MP3 com acentos/ISO-8859-1 (`preg_replace /u`) e na comparação case-sensitive durante a sincronização seletiva de pastas de artistas.
  - A deduplicação (`phplayer_deduplicate_songs_db`, executada automaticamente em toda sincronização `?route=scan` e sob demanda em `?route=deduplicate_songs`) agora normaliza acentos, pontuação, prefixos de número de faixa (`01 - `, `01. `, `CD1 - 01`), sufixos de cópia `(1)` e anos no nome do álbum, executando 4 verificações: **caminho normalizado**, **mesma pasta + título**, **mesmo artista + álbum + título** e **mesmo artista + título** (álbum genérico `Single`/desconhecido, mesmo tamanho de arquivo ou mesma duração).
  - Impede reinserção de cópias duplicadas já na leitura da pasta física e adiciona botões rápidos **Remover Músicas Duplicadas** nas Configurações e **Remover Duplicadas** (para administradores) diretamente na página de cada artista.

v1.7.4
- **Detecção e remoção automática de músicas duplicadas durante a sincronização das pastas de músicas** no PHP (`api.php` e `index.php`):
  - A varredura (`?route=scan`, tanto global quanto por pasta específica) agora normaliza caminhos antes de inserir novas faixas e executa a **Etapa 2.5** em todas as tabelas particionadas (`songs*`), identificando e removendo duplicidades por **caminho de arquivo repetido** ou por **mesmo Artista + Álbum + Título**.
  - Antes de excluir cada registro duplicado, o sistema mantém automaticamente o melhor registro (arquivo existente no disco, capa local, maior número de reproduções, metadados preenchidos e menor ID), soma o histórico de reproduções (`play_count` / `last_played`), migra favoritos (`favorites`), playlists (`playlist_songs`), histórico (`play_logs`) e compartilhamentos (`shares`), registra tudo no log da varredura e exibe o total de **Duplicidades removidas** ao final da sincronização.

v1.7.3
- **Botão "Top 10 Músicas" na página dos artistas** no PHP (`index.php` e `mobile.php`):
  - Adicionado botão **Top 10 Músicas** em cada cartão da página **Artistas** (e botão **Top 10** no cabeçalho da página do artista), abrindo um modal dedicado com as 10 músicas mais populares do artista presentes na biblioteca (via Last.fm com fallback automático para a biblioteca local), ações diretas de **Tocar Top 10**, **Aleatório**, favoritar, adicionar à playlist e atalho para abrir a página completa do artista.
  - Na versão **Mobile**, cada cartão da aba **Artistas** também ganhou o botão **Top 10**, abrindo uma folha dedicada com as Top 10 faixas do artista para reprodução imediata.
- **Correção no cache em segundo plano de áudio no preview**:
  - Streams remotos/seed agora passam pelo proxy local (`/api/stream/:id`) evitando erros de CORS (`TypeError: Failed to fetch`) durante o cache offline em segundo plano.

v1.7.2
- **Índice alfabético A–Z para pular direto para a letra selecionada** na lista de artistas do PHP (`index.php` e `mobile.php`):
  - **Página de Artistas**: a barra alfabética `A–Z` (`#`) agora fica fixa no topo durante a rolagem, com divisores de seção por letra e rolagem suave direta para a letra clicada (sem ocultar os demais artistas), além de destaque automático da letra visível ao rolar e botão **Início**.
  - **Lateral Direita de Artistas**: adicionada barra vertical `A–Z` (`#`) ao lado da lista de artistas com divisores por letra, salto suave imediato para a letra selecionada e destaque sincronizado durante a rolagem.
  - **Versão Mobile**: adicionada barra `A–Z` na aba **Artistas** para saltar automaticamente para a página e o artista correspondente à letra tocada.

v1.7.1
- **Backup focado exclusivamente em `/images/*` e banco de dados SQL (`database.sql`)** no PHP (`api.php` e `index.php`):
  - O gerador de backup da aba **Configurações → Atualização** agora salva exclusivamente todos os arquivos da pasta `/images/*` e o dump completo do banco de dados MySQL/MariaDB (`database.sql` com estrutura e dados de todas as tabelas via PDO, sem depender de `mysqldump`), mantendo automaticamente os **5 backups mais recentes** em `backup/`.
  - A restauração aplica apenas as imagens em `/images/*` e importa o `database.sql` no banco de dados (preservando os arquivos PHP, `config.php` e pastas de músicas/vídeos), e cada backup `.zip` também conta com botão **Baixar** autenticado para download direto.

v1.7.0
- **Correção da aba Dashboard nas Configurações** no PHP (`index.php`):
  - Corrigido o comportamento ao alternar da subaba **Dashboard** (`#subtab-pane-dashboard_cfg`) para qualquer outra aba das configurações — agora todas as subabas são ocultadas corretamente, impedindo que o painel do Dashboard continue visível junto com as outras abas e preservando a visibilidade dos botões restritos a administradores.
- **Backup e Restauração do Sistema na aba Atualização** no PHP (`api.php` e `index.php`):
  - Adicionado painel **Backups do Sistema (`backup/`)** na aba **Configurações → Atualização** com botão **Gerar Backup**, listagem detalhada (versão, data/hora, tamanho e quantidade de arquivos), confirmação segura para **Restaurar** e opção para **Excluir**.
  - Os backups são salvos dentro da pasta `backup/` (protegida por `.htaccess` e `index.php` contra acesso direto e preservada durante atualizações via GitHub), mantendo automaticamente apenas os **5 backups mais recentes** e preservando `config.php` e pastas de mídia durante a restauração.

v1.6.9
- **Gravação e leitura automática de capítulos em arquivo `.txt` com o mesmo nome do vídeo** no PHP (`api.php`, `index.php` e `mobile.php`):
  - Ao salvar capítulos de um show (`?route=video_chapters_save`), além de gravar no banco de dados, o sistema cria/atualiza automaticamente um arquivo `.txt` em UTF-8 na mesma pasta e com o mesmo nome do vídeo (ex.: `Show Ao Vivo.mp4` → `Show Ao Vivo.txt`) no formato `MM:SS Título` / `HH:MM:SS Título` (removendo o `.txt` se todos os capítulos forem excluídos).
  - Ao abrir um show sem capítulos cadastrados no banco de dados (`?route=video_chapters`), o sistema pesquisa automaticamente o arquivo `.txt` correspondente ao vídeo (compatível com `MM:SS Título`, `HH:MM:SS - Título`, `Título - MM:SS`, formato DVD/OGM `CHAPTER01=` e arquivos UTF-8 ou ANSI/Windows-1252), carrega os capítulos no player e sincroniza com o banco de dados; a listagem de Shows também contabiliza capítulos de arquivos `.txt` para exibir o selo nos cartões.

v1.6.8
- **Menu de contexto (botão direito) na tela dos vídeos** no PHP (`index.php` e `mobile.php`):
  - Clicar com o botão direito diretamente sobre o vídeo (no modo normal, em **Tela Completa** ou dentro do **Fullscreen**) abre o menu personalizado com **Capítulo Anterior** e **Próximo Capítulo** (exibindo o nome do capítulo de destino), lista rápida de todos os capítulos do show para pular direto ao tempo, atalho de administrador **Marcar capítulo aqui** e controles rápidos de reprodução, proporção (**Original / Stretch / Zoom**), **Tela Completa** e **Tela Cheia**.
  - Adicionados também botões rápidos **Cap. Ant. / Próx. Cap.** na barra flutuante do **Fullscreen** e atalhos de teclado (`Shift+←` / `Shift+→`, `[` / `]` ou `PageUp` / `PageDown`) para avançar ou voltar capítulos durante o show.

v1.6.7
- **Modo Tela Completa (janela inteira mantendo capítulos) e Fullscreen com Modo Stretch** nos players de vídeo do PHP (`index.php` e `mobile.php`):
  - Novo botão **Tela Completa** (atalho `T` no desktop) que expande o player de vídeo para 100% da janela do navegador sem entrar em tela cheia do sistema, preservando o painel lateral de **Capítulos** sempre visível e interativo.
  - Novo controle de proporção **Original / Stretch (Esticado) / Zoom (Preencher)** (atalho `S` no desktop) disponível tanto no cabeçalho quanto em uma barra flutuante automática dentro do **Fullscreen / Tela Cheia** (atalho `F` ou clique duplo no vídeo), permitindo esticar o vídeo para preencher a tela inteira sem tarjas pretas.

v1.6.6
- **Capítulos com nome nos Shows** no PHP (`api.php`, `index.php` e `mobile.php`):
  - Novo painel **Capítulos do Show** no player de vídeo (desktop e mobile) permitindo cadastrar capítulos com nome e tempo (`MM:SS`, `HH:MM:SS` ou captura automática do **tempo atual** do vídeo) para pular diretamente para o trecho selecionado — compatível tanto com **Stream Direto** quanto com vídeos em **AC-3 (FFmpeg)**.
  - Suporte administrativo para **editar/excluir capítulos**, **colar lista completa de setlist** (`00:00 Abertura`, `04:15 Nome da música`, etc.) e **importar capítulos embutidos** do próprio arquivo de vídeo (MKV/MP4 via `ffprobe`), com destaque em tempo real do capítulo em reprodução e contador nos cartões dos Shows.

v1.6.5
- **Captura automática de capa a partir de um quadro do vídeo** para **Shows e Clipes sem imagem** no PHP (`api.php`, `index.php` e `mobile.php`):
  - Vídeos e clipes sem capa personalizada (`video_covers`), sem imagem local (`SHOW.jpg` / `CLIPE.jpg`) e sem capa da pasta agora extraem automaticamente uma cena do próprio vídeo (evitando tela preta inicial) e salvam em cache local (`images/vframe_<hash>.jpg`).
  - No servidor com **FFmpeg** instalado, a extração ocorre sob demanda via `?route=video_auto_frame` com busca rápida de quadro representativo (`thumbnail=12`); em servidores sem FFmpeg, o navegador captura o quadro automaticamente em segundo plano via `<video>` + `<canvas>` e persiste o cache no servidor (`?route=video_auto_frame_save`).

v1.6.4
- Restaurado o **banner de fundo da página do artista** no PHP (`index.php`) para exibir sempre a **colagem/mosaico automática das capas dos álbuns** do artista (mantendo a foto oficial do artista apenas no card de capa).
- Ajustada a sincronização **Sincronizar com Last.fm** (`?route=lastfm_sync` em `api.php` e `index.php`) para **não baixar nem sobrescrever novos banners de artistas** (`artist_photo`), sincronizando exclusivamente capas de álbuns pendentes e biografias.

v1.6.3
- Adicionado botão **Atualizar Capas de Todos os Álbuns** em **Configurações → Sincronização e Mídia** no PHP (`index.php` e `api.php`): percorre todos os artistas da biblioteca executando a mesma atualização automática de capas de álbuns usada ao abrir um artista (`?route=album_cover`), com barra de progresso ao vivo, miniaturas das capas baixadas, contadores e botão **Parar**.
- Aprimorada a rota `?route=album_cover` em `api.php` com liberação de trava de sessão (`session_write_close`) para requisições simultâneas, fallback automático para **Last.fm** caso o **Deezer** não encontre a capa, download local em `images/` e atualização insensível a maiúsculas/minúsculas de artista e álbum no banco.

v1.6.2
- Removido o bloco **Enviar Músicas ao Servidor** da aba **Configurações → Sincronização e Mídia** no PHP (`index.php`).
- Adicionado botão e ferramenta **Verificar Capas de Álbuns** em **Configurações → Sincronização e Mídia** (`index.php` e rota administrativa `?route=verify_album_covers` em `api.php`): analisa a coluna `cover_url` em todas as tabelas de músicas do banco de dados, valida a existência física das imagens locais no diretório `/images/` e remove do banco (`cover_url = NULL`) os registros cujos arquivos não existam mais, exibindo relatório detalhado e liberando os álbuns para baixar as capas novamente.

v1.6.1
- **Stream de áudio direto como padrão nos vídeos** no PHP (`api.php`, `index.php` e `mobile.php`): todos os vídeos agora iniciam em **Stream Direto** por padrão (sem acionar o FFmpeg em contêineres ou codecs de áudio comuns), ativando a conversão automática via FFmpeg **exclusivamente quando a faixa de áudio padrão do vídeo for AC-3 / E-AC-3** (`default_audio_is_ac3`).
- Mantidos o botão manual **Converter Áudio (AC-3→AAC) / Usar Stream Direto** e o seletor de faixas de áudio para troca sob demanda, além da indicação visual `Áudio <CODEC> (Direto)` / `Stream Direto` no player.

v1.6.0
- Correção completa para **vídeos com áudio AC-3 / E-AC-3 / DTS que permaneciam mudos** no PHP (`api.php`, `index.php` e `mobile.php`):
  - Corrigida execução do **FFmpeg/FFprobe no Windows e Linux** usando `proc_open()` com array de argumentos (evita corrupção de aspas no `cmd.exe` e suporta caminhos com espaços/acentos), fallback automático para `popen()`/`exec()` quando `proc_open` estiver desabilitado e busca ampliada (`which`/`where`, Docker, NAS, XAMPP, Laragon, WinGet, Scoop, Chocolatey e contornando `open_basedir`).
  - Corrigida a detecção de AC-3 em arquivos grandes (`> 1 GB`) com leitura direta do átomo `moov` de MP4/MOV/M4V, detecção de `WAVE_FORMAT_AC3 (0x2000)` em AVI e cabeçalhos MKV/VOB/TS, além de **conversão automática AC-3 → AAC sempre ativa** quando o FFmpeg está disponível (removendo falsos positivos de `canPlayType` do Chrome/Edge).
  - Transcodificação robusta em `video_stream`: leitura do primeiro bloco do FFmpeg **antes** de enviar cabeçalhos HTTP, seletor `-map 0:V:0` (ignora capas embutidas), sincronização de áudio `-af aresample=async=1:first_pts=0`, fallback automático de `-c:v copy` para `libx264` em caso de incompatibilidade de contêiner e **detector em tempo real de vídeo mudo** (`webkitAudioDecodedByteCount` / `mozHasAudio`).
  - Adicionado painel **Suporte a Áudio AC-3 / Dolby Digital (FFmpeg)** em **Configurações → Sincronização e Mídia** com diagnóstico ao vivo e campo opcional para informar o caminho do executável `ffmpeg` no servidor.

v1.5.9
- Adicionado **suporte a áudio AC-3 (Dolby Digital), E-AC-3, DTS e TrueHD nos vídeos** no PHP (`api.php`, `index.php` e `mobile.php`): nova rota `?route=video_info` analisa faixas de áudio/vídeo via `ffprobe` (com fallback via `ffmpeg` e leitura binária de cabeçalhos MP4/MKV/VOB/MPEG) e identifica automaticamente vídeos com áudio AC-3 incompatível com o navegador.
- Transcodificação em tempo real **AC-3 → AAC estéreo 256 kbps (`-c:v copy` sem recodificar o vídeo H.264)** em `?route=video_stream&transcode=audio|full` via FFmpeg em MP4 fragmentado, com **seletor de faixas de áudio** (para DVDs com múltiplas faixas 5.1/2.0), **barra de avanço rápido por tempo (`&t=`)**, botão para alternar entre **AC-3→AAC / Stream Direto** e fallback automático em caso de erro de codec tanto no desktop quanto no mobile.

v1.5.8
- Capas da aba **Shows** atualizadas para o **formato retrato de capa de DVD (`aspect-[5/7]`, proporção padrão de estojo DVD 130×184 mm)** no PHP (`index.php` e `mobile.php`), com acabamento visual de lombada de estojo, grade otimizada para capas verticais (`2` a `6` colunas no desktop e `2` colunas no mobile) e sobreposição discreta de reprodução que preserva a arte da capa sem cortes horizontais.
- Seletor de capas (`#video-cover-picker-modal`) atualizado para exibir a **prévia e os resultados da busca online em formato de capa de DVD (`aspect-[5/7]`)** ao editar capas de **Shows**, mantendo **Clipes** em formato widescreen (`16:9`) e **Artistas** em formato quadrado (`1:1`).

v1.5.7
- Pesquisa, agrupamento, ordenação e correspondência de **artistas ignorando letras maiúsculas e minúsculas (e acentos)** em todo o PHP (`index.php`, `mobile.php` e `api.php`): artistas cadastrados com variações de caixa (ex.: `Anitta`, `ANITTA`, `anitta`) deixam de aparecer duplicados e passam a ser unificados na página de **Artistas**, barras laterais, filtros de músicas, busca de **Shows/Clipes**, contagem de estatísticas e versão **Mobile**.
- Consultas e gravações de metadados/capas de artistas no servidor (`artist_bio`, `update_artist_banner_url`, `artist_covers_sync`, `video_cover_save`, `video_cover_upload`, `video_cover_remove`, `album_cover`, `videos_list` e contagem de artistas em `android_ping`) atualizadas para comparação insensível a maiúsculas/minúsculas (`LOWER(TRIM(artist))` e `mb_strtolower(..., 'UTF-8')`).

v1.5.6
- Resolução automática pelo **nome da pasta do artista (`/music/ARTISTA/ALBUM`) quando houver mais de um artista** no PHP (`api.php` e `mobile.php`): sempre que uma faixa tiver múltiplos artistas na tag ID3 (`feat.`, `ft.`, `part.`, `participação`, `,`, `;`, `/`, `&`, `e`, `with`, `vs.`, `x`, separador nulo ID3v2.4 ou `Varios Artistas`) ou quando uma pasta de álbum contiver faixas com mais de um artista distinto, o sistema passa a adotar o nome da pasta do artista em vez de sobrescrever para `Varios Artistas`.
- Correção retroativa automática durante a listagem (`GET ?route=tracks`), nova varredura (`?route=scan`), upload (`POST ?route=tracks`), reparo do banco (`?route=repair_db`), sincronização de capas de artistas (`?route=artist_covers_sync`) e agrupamento de álbuns no `mobile.php`, mantendo o fallback `Varios Artistas` apenas quando não existir pasta de artista.

v1.5.5
- Adicionada **seleção personalizada de capa para Artistas, Shows e Clipes** no PHP (`api.php` e `index.php`): administradores agora podem definir capas diretamente nos cartões de **Artistas**, na barra do artista selecionado, em cada cartão de **Show/Clipe** e também dentro do **Player de Vídeo**.
- Novo modal de capa (`#video-cover-picker-modal`) e novas rotas administrativas (`?route=video_cover_save`, `?route=video_cover_upload` e `?route=video_cover_remove`): suporta **busca online** (Spotify, Deezer, Wikipedia e Capas/Álbuns), **envio de imagem do computador** (`JPG`, `PNG`, `WEBP` e `GIF` até 10 MB), **colagem de URL direta** (baixada automaticamente para `/images/` no servidor), **captura do quadro atual do vídeo** no player embutido e **remoção da capa personalizada**, com persistência em `artist_metadata` (artistas) e na nova tabela `video_covers` (shows e clipes individuais).

v1.5.4
- Geração de **log individual para cada pasta de mídia** no PHP (`api.php` e `index.php`): agora cada diretório configurado gera seu próprio arquivo de log detalhado (**Músicas** → `music_scan.log`, **Vídeos / Shows** → `shows_scan.log`, **Clipes** → `clips_scan.log`) com caminho configurado, caminho resolvido no servidor, diagnóstico de permissões/ambiente, links simbólicos, todas as subpastas diretas e aninhadas encontradas, arquivos reconhecidos, arquivos filtrados e pastas inacessíveis.
- Adicionado **botão "Log"** em cada cartão de pasta de mídia (**Músicas**, **Vídeos / Shows** e **Clipes**) em **Configurações → Sincronização e Mídia** e também nas pastas raiz da aba **Configurações → Arquivos**, abrindo o visualizador atualizado com abas rápidas entre os 3 logs, atualização ao vivo, cópia para a área de transferência, download do arquivo `.log` (`?route=scan_log&type=...&download=1`) e limpeza individual.

v1.5.3
- Correção completa na **detecção, listagem e varredura de subpastas** dentro das pastas de mídia selecionadas (**Músicas**, **Vídeos / Shows** e **Clipes**) no PHP (`api.php` e `index.php`): substituídas verificações restritivas de `is_readable()` e iteradores `RecursiveDirectoryIterator` sem suporte a links simbólicos ou tolerância a erros por traversal seguro (`phplayer_dir_is_accessible`, `phplayer_list_dir_entries` e `phplayer_walk_directory`), resolvendo falhas em montagens NAS/SMB/CIFS/NFS/Docker/ACL, subpastas via symlink e pastas de sistema (`@eaDir`, `#recycle`, `lost+found`) que interrompiam a varredura.
- Correção na navegação e streaming de subpastas (`phplayer_resolve_file_manager_path`, `files_list`, `videos_browse_dirs`, `video_stream`, `scan` e `music_folders`): resolução segmento a segmento preservando espaços literais nos nomes de diretórios, fallback case-insensitive, suporte seguro a subpastas simbólicas com bloqueio de diretórios críticos do sistema, atalhos de unidades no Windows, formatos adicionais de vídeo/áudio (`.m2ts`, `.mts`, `.vob`, `.divx`, `.rmvb`, `.asf`, `.f4v`, `.m2v`, `.flac`) e exibição da contagem de subpastas nos cartões de **Configurações → Sincronização e Mídia**.

v1.5.2
- Unificação do módulo **Vídeos (Shows & Clipes)** dentro de **Configurações → Sincronização e Mídia** (`index.php` e `api.php`): removida a subaba separada **Vídeos**, permitindo habilitar/desabilitar diretamente as abas **Shows** e **Clipes** no painel de **Pastas de Mídia do Servidor**, além de escanear individualmente **Músicas**, **Shows**, **Clipes** ou **todas as pastas de uma vez** (nova rota `?route=videos_scan`).
- Correção na localização das pastas de **Vídeos** e **Clipes** após seleção (`api.php` e `index.php`): seleção pelo seletor de pastas agora salva e verifica automaticamente o diretório escolhido no banco sem sobrescrever os demais campos, com resolução unificada de caminhos (`phplayer_resolve_dir_path`) compatível com links simbólicos, montagens FUSE/SMB/Docker (fallback quando `realpath()` falha em diretórios pai restritos), diferenças de maiúsculas/minúsculas em Linux e vídeos soltos na raiz da pasta selecionada.

v1.5.1
- Seleção unificada das **Pastas de Mídia do Servidor (`music`, `videos` e `clipes`)** no PHP (`api.php` e `index.php`): agora é possível selecionar os diretórios de **Músicas**, **Vídeos / Shows** e **Clipes** diretamente pelo seletor interativo de pastas em **Configurações → Sincronização e Mídia**, **Configurações → Vídeos** ou **Configurações → Arquivos** (nova rota `?route=media_dirs_config`), com a varredura (`scan`), streaming (`stream`), downloads e gestão de pastas de música respeitando automaticamente o diretório de músicas selecionado.
- Listagem completa dos **3 diretórios selecionados (`Músicas`, `Vídeos / Shows` e `Clipes`)** na raiz da aba **Configurações → Arquivos** (`files_list`, `files_create_dir`, `files_rename`, `files_delete` e `files_upload`), com navegação por breadcrumbs, contagem de subpastas/arquivos/tamanho, criação rápida caso o diretório configurado ainda não exista, botão **Alterar** para trocar cada pasta e confinamento estrito de caminho dentro dos diretórios configurados.

v1.5.0
- Novo módulo **Vídeos** em **Configurações → Vídeos** (`index.php`, `mobile.php` e `api.php`): permite habilitar/desabilitar individualmente as abas **Shows** e **Clipes** no menu principal e selecionar as pastas do servidor onde pesquisar as mídias por meio de um **Seletor Interativo de Pastas** (com suporte a caminhos relativos, caminhos absolutos, criação rápida de pastas e verificação em tempo real de artistas e vídeos encontrados).
- Organização automática por artista seguindo o esquema de diretórios `PASTADESHOWS/ARTISTAS/SHOW.EXT` (para Shows) e `PASTADECLIPS/ARTISTAS/CLIPES.EXT` (para Clipes), com navegação por artistas, filtro alfabético (`A-Z`), busca, modo de visualização por Artistas ou Todos, aproveitamento de capas locais (`SHOW.jpg`/`folder.jpg`) ou foto oficial do artista, suporte a legendas `.vtt` e **Player de Vídeo HTML5** embutido com streaming com suporte a busca (`HTTP 206 Partial Content`) e pausa automática do player de música.

v1.4.9
- Identificação automática de **Artista pela Pasta (`/music/ARTISTA/ALBUM`)** no PHP (`api.php`): sempre que uma faixa estiver sem artista identificado (vazio, `NULL`, `Artista Desconhecido`, `Unknown Artist`, `Unknown`, `Desconhecido`, símbolos ou caracteres inválidos), o sistema extrai automaticamente o nome da pasta do artista seguindo a estrutura `/music/ARTISTA/ALBUM/...` (compatível com caminhos relativos, absolutos e separadores Linux/Windows).
- Proteção na leitura de tags **ID3** (`$getMp3Meta`), varredura (`?route=scan`), upload (`POST ?route=tracks`), listagem (`GET ?route=tracks`), reparo do banco (`?route=repair_db`) e sincronização de capas (`?route=artist_covers_sync`): tags ID3 com valores genéricos como `Unknown Artist` não sobrescrevem mais o nome da pasta do artista nem disparam falsamente o modo `Varios Artistas`, e faixas já cadastradas no banco com artista não identificado são corrigidas e persistidas automaticamente usando o nome da pasta.

v1.4.8
- Correção da **Sincronização de Capas de Artistas** (`api.php` e `index.php`): removido o limite que processava apenas de 10 em 10 artistas; agora o sincronismo processa **todos os artistas sem capa** automaticamente via requisições paralelas `curl_multi_init` no Deezer (1ª opção) e fallback automático para o Spotify (API oficial, busca direta de perfil `open.spotify.com/artist`, Wikidata `P1902` e MusicBrainz + Spotify oEmbed), baixando todas as imagens para `images/artist_...` no servidor.
- Separação estrita entre **Capa do Artista** e **Capa dos Álbuns** (`index.php`, `mobile.php` e `api.php`): os cartões de artistas, barra lateral, página do artista e versão mobile agora utilizam exclusivamente a **capa oficial do artista** (`artist_metadata.artist_photo`), sem reutilizar capas de álbuns (`songs.cover_url`), limpando automaticamente qualquer capa de álbum (`images/cover_...`) atribuída por engano ao cadastro de artistas.

v1.4.7
- Adicionado botão e sincronismo **"Sincronizar Capas de Artistas"** em **Configurações → Sincronização e Mídia** (`index.php` e `api.php` via `?route=artist_covers_sync`): verifica todos os artistas sem imagem (ou com link externo pendente), atribui automaticamente a **1ª capa válida localizada no Deezer** e, caso não encontre no Deezer, busca e aplica automaticamente a **1ª capa localizada no Spotify** (com relatório em tempo real de lotes, contadores Deezer/Spotify e arquivos salvos).
- Implementado **download automático para o servidor local (`images/`)** de todas as imagens atribuídas a artistas e álbuns (`phplayer_download_and_save_image` em `api.php`): todas as fotos sincronizadas ou selecionadas manualmente (`artist_covers_sync`, `update_artist_banner_url`, `update_album_cover_url`, `deezer_sync`, `lastfm_sync`, `wikipedia_sync`, `artist_bio` e `album_cover`) são baixadas e salvas fisicamente na pasta `/images/` do servidor e registradas com caminho local no banco de dados.

v1.4.6
- Adicionada **Verificação e Diagnóstico Completo de Conexão com o GitHub** no PHP (`api.php`, `index.php`, `update.php` e `debug.php`): nova rota `?route=github_status` e botão **"Verificar Conexão com GitHub"** na aba de Atualizações, exibindo status de 5 endpoints em tempo real (`api.github.com/repos`, `raw.githubusercontent.com/.../version.php`, `changelog.php`, `commits/main` e pacote `.zip` no Codeload), latência em `ms`, limite de requisições da API (`X-RateLimit-Remaining`), informações do último commit (`SHA`, autor, data e mensagem) e verificação do ambiente PHP (`cURL`, `allow_url_fopen`, `OpenSSL`, `ZipArchive` e permissões de escrita).
- Correção das rotas de atualização (`check_update` e `do_update` em `api.php` e `update.php`): substituição do uso exclusivo de `file_get_contents` por cliente híbrido **cURL + Stream fallback** com `User-Agent`, suporte a redirecionamentos HTTPS (`CURLOPT_FOLLOWLOCATION`), contorno de certificados SSL locais ausentes, fallback automático via GitHub Contents API (`api.github.com/repos/.../contents`) caso `raw.githubusercontent.com` seja bloqueado, parser de `changelog.php` compatível com quebras de linha `CRLF`/`LF` e opção para configurar repositório/branch/token do GitHub.

v1.4.5
- Correção da **Busca por Capa / Logo do Artista** no PHP (`api.php` e `index.php`): remoção do **Google Imagens** e adição da **Wikipedia** (`pt.wikipedia.org`, `en.wikipedia.org`, `Wikidata` `P154`/`P18` e `Wikimedia Commons` com filtro `filetype:bitmap|drawing` e `User-Agent` compatível com a política da Wikimedia Foundation) como fonte oficial junto ao **Spotify** e **Deezer**.
- Correção do carregamento e seleção de capas de artistas (`index.php` e `api.php`): liberação das rotas de busca `search_artist_logo` e `search_images` contra bloqueios `HTTP 403`, seleção segura por índice (evitando falhas com apóstrofos e parênteses em URLs da Wikipedia/Wikimedia) e filtragem de marcadores `'no_photo'`/`'no_cover'` em `artist_photos` e `artist_bio`.

v1.4.4
- Correção da **Sincronização de Podcasts** no PHP (`api.php`, `index.php` e `mobile.php`): substituição do parser regex de blocos `<item>` por extrator determinístico via `stripos`/`substr` (resolvendo falhas de `pcre.backtrack_limit` em feeds RSS grandes acima de 1 MB como *NerdCast*, *Inteligência Ltda* e *Flow*), decodificação de `CDATA` e entidades XML (`&amp;`) nas URLs de áudio e capas, gravação de arquivos sidecar `.url` com janela segura de download e streaming transparente sob demanda em `?route=stream` (evitando *504 Gateway Timeout* ao sincronizar múltiplos episódios longos), além de propagação automática de `admin_username` e `X-Username`.
- Correção da **Reprodução de Rádios Online** no PHP (`api.php`, `index.php` e `mobile.php`): substituição das URLs `.m3u` bloqueadas por proteção Cloudflare (`HTTP 403`) por streams diretos HTTPS de alta disponibilidade (`Kiss FM`, `89 FM A Rádio Rock`, `Jovem Pan News`, `Antena 1`, `Mix FM`, `Alpha FM`), migração automática de rádios antigas cadastradas no banco MySQL e fallback via API *Radio Browser*.
- Melhoria no proxy de streaming de rádios (`?route=proxy_radio` em `api.php`): descarte automático de corpos HTML de redirecionamento (`HTTP 301/302/307`) que corrompiam o início do buffer de áudio no navegador, repasse do `Content-Type` real (`audio/aacp`, `audio/mpeg`, `audio/ogg`), suporte a `ICY 200 OK` (Shoutcast) e fallback automático no player (`index.php` e `mobile.php`) para conexão direta caso o proxy falhe.

v1.4.3
- Correção da reprodução de **Rádios Online** no **Aplicativo Android (APK)** (`MainActivity.kt` e `api.php`): uso de `resolved_url`, resolução automática em segundo plano de listas `.m3u`, `.pls` e `.asx` para extrair o link real do stream Icecast/Shoutcast, reprodução direta com cabeçalhos HTTP personalizados e fallback automático para `proxy_radio` via cURL, além de rádios sugeridas e botão **➕ Nova Rádio**.
- Correção do carregamento de **Podcasts** no **Aplicativo Android (APK)** (`MainActivity.kt` e `api.php`): busca multi-tabela case-insensitive na rota `?route=podcasts`, persistência local de `podcasts.json`, preservação de canais com RSS mesmo sem episódios baixados, desacoplamento entre a chave Sync e a visibilidade online de podcasts/rádios e adição dos controles **🔄 Sync Feeds**, **➕ RSS** e **🔄 Atualizar Episódios (RSS)**.
- Eliminação de **travamentos ao clicar para reproduzir** no **Aplicativo Android (APK)** (`MainActivity.kt` e `api.php`): criação de thread pool dedicado e isolado (`playerExecutor`) para o `MediaPlayer` separado do carregamento de capas (`imageExecutor`), execução de `reset()`/`release()`/`prepareAsync()` fora da UI thread com timeout de segurança, índice em memória $O(1)$ (`offlineCachedSafeIds`) para checagem instantânea de arquivos offline sem bloqueio de disco na interface, atraso inteligente de 1,5s no cache em segundo plano e liberação de sessão PHP (`session_write_close()`) no streaming.

v1.4.2
- Adicionado modo **"🎧 Sincronizar somente o que for tocado"** (`syncOnlyPlayed`) no **Aplicativo Android (APK)** (`MainActivity.kt`), permitindo sincronizar o catálogo da API e salvar no armazenamento local do celular apenas as músicas, capas e episódios de podcast que forem efetivamente reproduzidos.
- Adicionado seletor rápido de 3 modos de sincronização na aba **⚙ Config** e no botão do cabeçalho (**`🎧 Só o Tocado`**, **`📥 Baixar Tudo`** e **`⏸ Sync Off`**), com gerenciamento inteligente de espaço (LRU) que preserva as músicas mais tocadas dentro do limite de armazenamento escolhido.

v1.4.1
- Visual do **Aplicativo Android (APK)** (`MainActivity.kt`) alinhado com o design do `mobile.php`: cabeçalho `PHPlayer Mobile` com saudação `OLÁ, {USUÁRIO}`, painel superior de 3 cartões de estatísticas (`MÚSICAS`, `ÁLBUNS`, `ARTISTAS`), botão gradiente **🔀 50 Aleatórias**, barra de filtro alfabético (`🎲 10 Álbuns`, `TODOS`, `#`, `A-Z`), **Grade Bento de 2 Colunas** com capas quadradas e botão Play flutuante para **Álbuns**, **Artistas** e **Podcasts**, seletor com os 6 temas de cores do `mobile.php` (`Celeste`, `Esmeralda`, `Rosa`, `Âmbar`, `Violeta` e `Rubi`), mini-player com barra fina de progresso sob o nome do artista e player expandido em tela cheia com **Disco de Vinil Giratório** animado e fila de reprodução.
- Adicionada opção para **Habilitar ou Desabilitar a Sincronização (Sync)** tanto no botão rápido do topo (`🔄 SYNC ON` / `⏸ SYNC OFF`) quanto na chave mestra da aba **⚙ Config** (incluindo controle independente para download automático offline), interrompendo downloads em segundo plano imediatamente quando desativado e operando 100% com o catálogo e arquivos MP3 locais.

v1.4.0
- Atualização do **Aplicativo Android (APK)** (`MainActivity.kt`): removidas as abas **Músicas** e **Web** e adicionadas as abas dedicadas **🎙 Podcast** e **⚙ Config**.
- Na nova aba **⚙ Config** do aplicativo Android, centralizados os botões **🔑 API / Login**, **🔄 Sync Biblioteca**, chave de **Modo Offline**, **Equalizador** e o seletor de **Limite de Espaço do Celular para Músicas Offline** (`512 MB`, `1 GB`, `2 GB`, `5 GB`, `10 GB` ou `Ilimitado`), com barra de progresso de armazenamento e espaço livre do dispositivo.
- Armazenamento local automático de todas as músicas e capas sincronizadas até o limite escolhido e exibição automática das músicas salvas no celular quando estiver offline, acompanhado de visual moderno em estilo vidro escuro com capas arredondadas e mini-player flutuante.

v1.3.9
- Adicionado botão direto no painel React (**"Baixar ZIP p/ Gerar APK"** no topo, **"App Android (APK)"** na barra lateral e aba dedicada em **Exportar PHP/MySQL**) para baixar o pacote `PHPlayer_Android_APK_Project.zip` com todos os arquivos Android organizados e pré-configurados com a URL do servidor PHP.
- Incluído workflow automático do GitHub Actions (`.github/workflows/build-apk.yml`), script `GERAR_APK_WINDOWS.bat` e guia `COMO_GERAR_O_APK.md` dentro do pacote ZIP para compilar o `.apk` tanto no Android Studio quanto automaticamente na nuvem sem instalar nada no computador.

v1.3.8
- Criado **Aplicativo Android Nativo (Kotlin)** (`/android/app/src/main/java/com/musicplayer/php/MainActivity.kt`) que se conecta diretamente ao sistema de música via `api.php` (`tracks`, `stream`, `login`, `artist_photos`, `favorites`, `favorites_toggle`, `playlists`, `radios`, `lyrics`, `register_play`), com reprodutor de áudio nativo, equalizador de 5 bandas, cache offline de músicas, busca e abas de Álbuns, Artistas, Músicas, Playlists e Rádios/Podcasts.
- Adicionadas rotas `android_ping` e `download_android_app` em `api.php` e painel **App Android (API)** na barra lateral do `index.php`, permitindo testar a API e baixar o projeto Android Studio (`.ZIP`) já pré-configurado com a URL do servidor PHP.

v1.3.7
- Na escolha de **Foto de Capa do Artista** (`index.php` e `api.php`), adicionada busca integrada por **Logo do Artista** e **Foto do Artista** na internet consultando **Spotify**, **Deezer**, **Google Imagens** e **Logo Oficial (Wikimedia/Wikidata)**, com filtros por fonte e seleção direta com um clique.

v1.3.6
- Correção do botão **Artista Aleatório** na página de Artistas (`index.php`): corrigido erro de referência nula (`e.stopPropagation`) em `playAlbumQueue` e `playAlbumQueueShuffled`, além de normalização de nomes de artistas e prevenção de repetição do artista atual.
- Remoção do modo **Karaoke** na janela de Letras (`index.php`), mantendo a visualização direta e limpa das letras em modo leitura sem sincronização/botões de alternância de karaoke.
- Correção do tamanho e proporções do **Equalizador de Áudio** (`#equalizer-modal` em `index.php`): ajuste da largura do modal (`max-w-lg`), grade de predefinições (4 colunas), altura da câmara de bandas (`h-72`) e dimensões explícitas dos controles deslizantes verticais para evitar cortes e colapso dos faders.

v1.3.5
- Remoção de canais e episódios de **Podcast** da lista de artistas em todo o sistema PHP (`index.php`, `mobile.php` e `api.php`), garantindo que podcasts não apareçam na página de Artistas, nas barras laterais de artistas, nos filtros nem na varredura da pasta `/music`.

v1.3.4
- Na página do artista (`index.php`), adicionado seletor dedicado de **Foto de Capa do Artista** (permitindo escolher entre as capas dos álbuns do artista, enviar foto do computador, colar URL direta ou buscar foto on-line), exibindo a foto de capa em destaque ao lado do título do artista e sincronizando-a com a página de Artistas e barras laterais.
- No banner da página do artista (`index.php`), implementada geração automática de um **Mix de Capas dos Álbuns** em mosaico com todas as capas dos álbuns daquele artista na biblioteca.

v1.3.3
- Adicionada página dedicada **Artistas** no menu principal (`index.php`), exibindo todos os artistas da biblioteca em grade com capa, contagem de álbuns e músicas, busca por nome, barra de filtro alfabético (A-Z) e ordenação.
- Adicionados botões diretos de **Play** (reproduzir todas as músicas do artista em ordem) e **Shuffle** (reproduzir o artista em modo aleatório) em cada card da página de Artistas, além do botão **Artista Aleatório**.

v1.3.2
- Separação dos álbuns por tipo (`Álbum`, `EP`, `Single`, `Álbum ao Vivo` e `Compilação`) na página do artista em `index.php`, com cabeçalhos de categoria dedicados, contadores, selos visuais nas capas e botões de filtro rápido por categoria.
- Sincronização completa do campo `album_type` nos modais de edição ID3 individual, edição de álbum completo e edição em massa no `index.php`.

v1.3.1
- Correção de erro fatal de sintaxe (Parse Error) no interpretador PHP em `api.php`: corrigido fechamento de bloco da função `syncSinglePodcastFeed` onde uma chave (`}`) faltante encapsulava inadvertidamente o restante do arquivo (incluindo `switch (\$route)` e o `catch (Throwable)` final), provocando `500 Internal Server Error` com resposta vazia em servidores Apache/cPanel externos para todas as rotas (`tracks`, `get_settings`, `podcast_config`).
- Otimização do `set_error_handler` em `api.php`: filtragem explícita para que avisos menores, notices e avisos de depreciação de versões recentes do PHP (8.1, 8.2, 8.3) não abortem o fluxo de requisições da API nem causem encerramento inesperado de respostas JSON.

v1.3.0
- Correção de erro 500 com corpo vazio: sincronizada a função `exitWithJsonError` em `config.php` e `api.php` para limpar buffers de saída e evitar o envio forçado de cabeçalho HTTP 500 quando há falha de conexão MySQL ou exceção PHP, prevenindo que servidores Apache/Nginx descartem a mensagem de erro JSON em favor de tela de erro genérica vazia.
- Diagnóstico detalhado de conexão: inclusão automática das credenciais em uso e arquivo de configuração nas mensagens de erro de banco de dados, facilitando a identificação imediata de credenciais incorretas ou serviços de banco inativos.

v1.2.9
- Correção no parsing e entrega de respostas JSON do servidor PHP: ativação de buffer de saída (`ob_start`) no início de `api.php` e limpeza total do buffer antes de emitir erros e respostas das rotas (`route=tracks`, `exitWithJsonError`), prevenindo corrupção de JSON por avisos ou espaços em branco.
- Implementação de parser resiliente `safeParseJson` no cliente (`index.php`), capaz de recuperar e extrair payloads JSON mesmo em caso de avisos ou wrappers emitidos por servidores web Apache/Nginx ou PHP compartilhados.

v1.2.8
- Adicionado suporte a sincronização seletiva por artista/pasta específica diretamente no Gerenciador de Arquivos do Servidor (aba de arquivos).
- Implementado botão "Sincronizar Pasta" dinâmico na barra de ferramentas superior do gerenciador quando dentro de uma pasta de artista, além de botão dedicado de sincronização rápida em cada linha de pasta da listagem.
- Atualizada rota scan (`api.php?route=scan`) com suporte ao parâmetro de subpasta/artista (`path` e `folder`), realizando limpeza seletiva e varredura recursiva exclusiva para os arquivos da pasta informada sem afetar ou escanear as demais músicas da biblioteca.

v1.2.7
- Correção no arrastar e soltar (drag & drop) de arquivos e pastas no Gerenciador de Arquivos do Servidor: correção de interferência de eventos de ponteiro no overlay com contagem de profundidade (drag counter) estável e extração recursiva robusta de hierarquias de pastas via FileSystem API.
- Exibição de quantidade de subpastas ao passar o cursor sobre as pastas (tooltip informativo e badge de contagem de subpastas ao lado do nome).
- Exibição do tamanho total calculado das pastas na coluna "Tamanho" do gerenciador com cálculo recursivo em tempo real no servidor.

v1.2.6
- Adicionada barra de progresso no Dashboard durante o carregamento, filtragem e rotação dos álbuns com status percentual e esqueletos de carregamento.
- Exibição de capa aleatória do artista na lista de artistas da barra lateral à direita (tanto no painel lateral global quanto na lista de artistas da biblioteca), posicionada à esquerda do nome do artista com fallback suave.

v1.2.5
- Correção do escopo global da função syncSinglePodcastFeed() no arquivo api.php: a declaração da função foi movida para fora do switch (\$route), garantindo carregamento incondicional pelo interpretador PHP e eliminando o erro fatal "Call to undefined function syncSinglePodcastFeed()".

v1.2.4
- Correção no sincronizador de podcasts: resolução do erro de mensagem "Podcast undefined atualizado com sucesso" decorrente de respostas sem verificação de sucesso e ausência de cabeçalho de autenticação.
- Otimização do leitor de feeds RSS de podcasts: suporte a descompactação automática de feeds compactados (gzip/deflate com CURLOPT_ENCODING), decodificação aprimorada de blocos CDATA e entidades HTML para títulos e nomes de canais.
- Download de episódios via streaming direto em disco com CURLOPT_FILE, eliminando estouro de memória (memory exhaust) no download de arquivos MP3 volumosos (100MB+).
- Envio explícito e consistente do cabeçalho de autenticação X-Username e parâmetro admin_username na sincronização via index.php e mobile.php, com detecção no api.php via headers, GET, POST e payload JSON.

v1.2.3
- Correção na área de podcasts: canais cadastrados permanecem salvos e visíveis mesmo se os episódios forem sincronizados, limpos ou se a varredura de músicas da biblioteca (scan) for executada.
- Proteção das faixas de podcast na rotina de escaneamento de músicas (`scan` em `api.php`), evitando a exclusão indevida de episódios armazenados fora do diretório `/music`.
- Persistência completa dos metadados de cada canal (feed RSS, limite de retenção, capa do canal e autor) na tabela `settings`.
- Suporte a exclusão explícita de podcasts e episódios pelo painel de detalhes tanto na interface Desktop (`index.php`) quanto Mobile (`mobile.php`) com a nova rota `podcast_delete`.
- Resolução e streaming de áudio dos episódios com suporte a caminhos em `PODCAST_DIR`, `UPLOAD_DIR/podcast` e na raiz.

v1.2.2
- Correção do carregamento de Estatísticas em Configurações > Estatísticas: implementada função loadPlayStats, sincronização de tempo total e exibição do Top 5 Mais Tocadas com capa, contagem de reproduções e medalhas.
- Registro em tempo real de reprodução de músicas via log_play tanto no Desktop (index.php) quanto no Mobile (mobile.php).
- Ajustadas consultas SQL de estatísticas em api.php para total compatibilidade com MySQL 8.0 ONLY_FULL_GROUP_BY e fallback automático para play_count existente na biblioteca.

v1.2.1
- Correção do erro 403 no envio de arquivos pelo Gerenciador de Arquivos do Servidor (propagação de autenticação via XMLHttpRequest, headers X-Username, FormData e parâmetros de URL).
- Suporte a envio de pastas completas com subpastas (função handleArtistFolderUpload e drag-and-drop recursivo via FileSystem API).
- Criação automática e recursiva de diretórios com permissões adequadas (0777) e suporte a nomes com acentuação e caracteres Unicode.
- Envio a partir da raiz virtual automaticamente direcionado para o diretório /music.

v1.1.31
- Atualizadas as credenciais padrão do administrador para o usuário/e-mail `admin@admin.com` e senha `admin`.
- Atualizada a rotina de auto-migração do banco de dados em `api.php` para criar e garantir o usuário `admin@admin.com` com privilégios totais de administrador.
- Atualizados os formulários e campos de login em `index.php`, `mobile.php` e `update.php` com suporte e placeholders para `admin@admin.com`.
- Atualizados os manuais de instalação para Docker e UGREEN NAS (UGOS Pro) informando o novo acesso inicial (`admin@admin.com` / `admin`).

v1.1.30
- Removido container opcional `phpmyadmin/phpmyadmin:latest` do `docker-compose.yml` para evitar erro `exec /docker-entrypoint.sh: exec format error` de incompatibilidade de arquitetura no UGREEN NAS e economizar memória RAM (todas as tabelas e usuários já são criados automaticamente pelo `api.php`).

v1.1.29
- Corrigido erro `failed to read dockerfile: open Dockerfile: no such file or directory` no UGREEN NAS Docker: o `docker-compose.yml` agora utiliza diretamente a imagem oficial `php:8.2-apache` com instalação automática de extensões (PDO MySQL, GD, Zip, Sockets, FFmpeg) e descompactação automática do `.zip` na pasta do projeto, sem depender de `Dockerfile` externo.

v1.1.28
- Adicionado exemplo completo de `docker-compose.yml` com botão "Copiar YAML" dentro da seção "Como instalar no UGREEN NAS (UGOS Pro Docker)" em Configurações > Atualizações.

v1.1.27
- Adicionado guia passo a passo integrado de instalação e deploy no UGREEN NAS (UGOS Pro Docker via Projeto / Docker Compose) diretamente no card de Container Docker em Configurações > Atualizações.

v1.1.26
- Conversão completa da aplicação PHP para Container Docker: adicionados Dockerfile (PHP 8.2 + Apache + FFmpeg + extensões PDO MySQL, Zip, GD, Sockets, cURL), docker-compose.yml (orquestrando phplayer-web, MySQL 8.0 com healthcheck e phpMyAdmin), docker-entrypoint.sh (configuração automática de permissões de volumes e espera ativa do banco de dados), docker/php.ini (upload de até 512MB) e suporte a variáveis de ambiente no config.php mantendo compatibilidade total com hospedagem compartilhada.
- Adicionado painel Container Docker em Configurações > Atualizações com download em 1 clique do pacote Docker completo (.ZIP).

v1.1.25
- Separação da discografia na página do artista por Tipo de Álbum (Álbuns, EPs, Singles, Álbuns ao Vivo e Compilações) tanto no Desktop (index.php) quanto no Mobile (mobile.php), com abas de filtro rápido por categoria e badges identificadores em cada álbum.
- Correção nos modais de edição ID3 (Edição Individual, Edição do Álbum Completo e Edição em Massa) para carregar e salvar corretamente o campo Tipo de Álbum (album_type) no banco de dados.

v1.1.24
- Controle Remoto e Transmissão para Android TV e Smart TVs via UPnP / DLNA AVTransport (Opção 4): envio direto de músicas, podcasts e rádios do PC para a Android TV (Kodi, BubbleUPnP, AirScreen, VLC e Smart TVs compatíveis), controle remoto de reprodução (Play, Pause, Stop, Volume) diretamente pela interface web do PHPlayer, descoberta de dispositivos na rede local, gerenciamento e teste de TVs cadastradas com detecção automática do IP do servidor.

v1.1.23
- Correção de erro de sintaxe PHP (500 Internal Server Error) no arquivo api.php: corrigido escape de aspas em expressões regulares de feeds de podcasts e remoção de bloco de código residual.

v1.1.22
- Sistema de atualização automática para podcasts em PHP: sincronização periódica configurável em segundo plano com opções de retenção de episódios selecionáveis (5 últimos, 10 últimos, 15 últimos ou todos), botão de sincronização em lote de todos os canais salvos, alteração dinâmica da retenção por podcast com limpeza imediata de excedentes e interface integrada tanto no desktop quanto no mobile.

v1.1.21
- Integração com Last.fm na página do artista: busca automática das músicas mais tocadas do artista no Last.fm e exibição em destaque das 10 faixas mais populares que existem na biblioteca local com reprodução direta e em fila contínua.

v1.1.19
- Remoção completa dos recursos de Séries, Filmes e Galeria de Vídeos do sistema PHP. Foco exclusivo na biblioteca e reprodução de música, podcasts e rádios.

v1.1.10
- Corrigido problema onde a tela de splash "Iniciando sistema..." não era ocultada para usuários deslogados.

v1.1.9
- Suprimido o aviso no console sobre o uso do Tailwind CSS CDN.
- Atualizado o seletor obsoleto do CSS (slider-vertical) substituindo-o pela propriedade \`writing-mode: vertical-lr\` para compatibilidade futura com os navegadores.
- Fechamento da tag script corrigido no mobile.php

v1.1.8
- Correção no carregamento e preview de capas de filmes (remoção da variável indefinida API_BASE_URL).

v1.1.7
- Correção no envio de capa de filmes (upload_movie_cover) e salvamento de metadados de filmes com autenticação de administrador e tratamento de erros.

v1.1.6
- Ajuste no layout e tamanho das capas de Filmes com suporte a upload de imagem e edição de capa de filme.
- Suporte a upload completo de pasta do Artista com preservação da estrutura de subpastas (Álbuns e Músicas) no Gerenciador de Arquivos e sincronização automática da biblioteca.

v1.1.5
- Adicionado seletor de ativação/desativação para 'Vídeo Library', 'Series Library' e 'Movies Library' na aba Sincronização e Mídia das Configurações, ocultando ou exibindo os menus correspondentes no menu lateral.

v1.1.4
- Adicionado suporte a foto/capa e descrição/sinopse para Séries com modal de edição para administradores e armazenamento no banco de dados.

v1.1.3
- Correção para compatibilidade com instalações existentes: definição fallback de constantes de diretório (MOVIES_DIR, SERIES_DIR, VIDEOS_DIR, etc.) caso não existam no config.php do usuário.

v1.1.2
- Adicionados botões de escaneamento para as pastas 'movies' e 'series' na aba Sincronização e Mídia das Configurações.

v1.1.1
- Adicionadas as pastas 'movies' e 'series' na lista da raiz do Gerenciador de Arquivos (Aba de Arquivos nas Configurações).

v1.1.0
- Modal para renomear arquivos e pastas no Gerenciador de Arquivos com sincronização automática do banco de dados (músicas e vídeos).

v1.0.3
- Removido compartilhamento de álbuns e playlists

v1.0.2
- Melhorias no layout de detalhes do artista (Banner de Destaque na view)
- Layout da lista de músicas do álbum aprimorado

v1.0.1
- Correção na exportação das atualizações (version.php e changelog.php)
- O arquivo config.php nunca será substituído durante as atualizações
- Adicionada área para verificação de novas versões

v1.0.0
- Lançamento inicial da versão independente em PHP do PHPlayer.
- Suporte a reprodução de músicas e vídeos nativamente.
- Gerenciamento de bibliotecas e DLNA.
- Interface customizável.
EOT;
