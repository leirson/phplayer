# PHPlayer TV — Aplicativo para Smart TV Samsung (Tizen)

Aplicativo oficial **PHPlayer TV** desenvolvido para **Smart TVs Samsung com sistema Tizen (Tizen 2.4 até Tizen 8.0+)**, com paridade completa de recursos em relação ao aplicativo **Android TV**.

## Recursos Incluídos

- **Perfis estilo Netflix ("Quem está assistindo?")**: Entre com 1 clique sem precisar digitar a senha novamente, adicione vários perfis e gerencie contas salvas na TV.
- **Modo Visitante e Login**: Conexão direta com seu servidor PHP (`api.php`) com detecção automática, fallback HTTP/HTTPS e diagnóstico de rede/CORS.
- **Vídeos Já Vistos (`✓ VISTO`)**: Selo verde **✓ VISTO** na capa e ícone de confirmação ao lado do título nos cartões de **Shows** e **Clipes** (salvo por perfil) + botão **Visto / Marcar visto** na barra superior do player.
- **Catálogo Completo**: Início (com ações rápidas Tocar Aleatório / Assistir Shows / Atualizar), Artistas A–Z, Álbuns, Favoritas, Playlists, Shows HD (com filtro por artista), Clipes Musicais (com filtro por artista), Rádios Online (com proxy fallback), Podcasts (com fallback em 4 estágios) e Busca Global.
- **Player de Vídeo HD de Cinema**:
  - **Capítulos navegáveis** (gaveta lateral + teclas `CH+/CH-` ou botão **Verde**).
  - **Efeito MTV Lower-Third** animado na troca de capítulos e no início/fim dos clipes.
  - **Legendas sincronizadas** (`.SRT`, `.VTT`, `.LRC` do show inteiro ou por capítulo, tecla `Caption` ou botão **Vermelho**).
  - **Áudio Multi-faixa e FFmpeg AC-3 → AAC** automático para TVs Samsung (botão **Azul**).
  - **Proporção da tela** Original / Preencher / Zoom (botão **Amarelo**).
  - **Marcação de Capítulos** diretamente pela TV para contas Administrador.
- **Player de Áudio Completo**: Mini player persistente + tela cheia com capa, barra de progresso, Fila, Letra, Aleatório, Repetir (Off / Tudo / Uma) e Favoritar.
- **Controle Remoto Samsung Tizen**: Suporte nativo via `tizen.tvinputdevice` às teclas `Voltar (10009)`, `Sair (10182)`, `Play/Pause/Stop/RW/FF`, `CH+/CH-`, `Caption`, `Vermelho`, `Verde`, `Amarelo`, `Azul`, além do gerenciamento automático de protetor de tela (`webapis.appcommon`).
- **Verificação de Atualização no GitHub**: Verifica automaticamente novas versões em `github.com/leirson/phplayer/phplayertizen.wgt`.

---

## Como Instalar na Smart TV Samsung (Tizen)

### Opção 1 — Instalar via Tizen Studio (Developer Mode na TV — Recomendado)

1. Na sua **Smart TV Samsung**, abra **Apps**, pressione **`1 2 3 4 5`** no controle remoto para abrir o menu **Developer Mode**.
2. Ative **Developer Mode**, digite o **IP do seu computador** e reinicie a TV (segure o botão Power por ~5 segundos até o logo Samsung aparecer).
3. No computador, instale o **Tizen Studio** (com o pacote **TV Extensions** e **Samsung Certificate Extension**).
4. Crie um **Samsung Certificate Profile** (autor + distribuidor com o DUID da sua TV, visível no Device Manager).
5. Importe a pasta `samsung-tizen/` em **File → Import → Tizen → Tizen Project** (os arquivos `.project`, `.tproject` e `config.xml` já vêm prontos).
6. Clique com o botão direito no projeto → **Run As → Tizen Web Application** (o Tizen Studio assina e instala o `phplayertizen.wgt` direto na TV).

### Opção 2 — Empacotar e Instalar via CLI (`tizen` + `sdb`)

```bash
# Gerar pacote base .wgt (sem assinatura) na raiz do repositório:
node samsung-tizen/pack-wgt.mjs

# Assinar e instalar na TV Samsung via Tizen CLI (com certificado configurado):
cd samsung-tizen
tizen build-web -- .
tizen package -t wgt -s <SEU_PERFIL_CERTIFICADO> -- .buildResult
sdb connect <IP_DA_TV_SAMSUNG>:26101
tizen install -n PHPlayerTV.wgt -t <NOME_DA_TV>
```

### Opção 3 — Abrir direto no Navegador da TV Samsung (sem instalar)

Abra o navegador da Smart TV Samsung e acesse:
```
http://<IP_DO_SEU_SERVIDOR>:8085/samsung-tizen/
```
