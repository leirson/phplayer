package com.musicplayer.phptv.ui

import android.app.Activity
import androidx.activity.compose.BackHandler
import androidx.compose.animation.core.animateDpAsState
import androidx.compose.animation.core.tween
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.focusable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.grid.itemsIndexed
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Album
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.Bookmark
import androidx.compose.material.icons.filled.Check
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.ChevronLeft
import androidx.compose.material.icons.filled.ChevronRight
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.ClosedCaption
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.filled.Download
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.FastForward
import androidx.compose.material.icons.filled.FastRewind
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.FavoriteBorder
import androidx.compose.material.icons.filled.GraphicEq
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.LibraryMusic
import androidx.compose.material.icons.filled.Logout
import androidx.compose.material.icons.filled.Lyrics
import androidx.compose.material.icons.filled.Movie
import androidx.compose.material.icons.filled.MusicNote
import androidx.compose.material.icons.filled.MusicVideo
import androidx.compose.material.icons.filled.Palette
import androidx.compose.material.icons.filled.Pause
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.PlayArrow
import androidx.compose.material.icons.filled.PlaylistPlay
import androidx.compose.material.icons.filled.Podcasts
import androidx.compose.material.icons.filled.QueueMusic
import androidx.compose.material.icons.filled.Radio
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.Repeat
import androidx.compose.material.icons.filled.RepeatOne
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Settings
import androidx.compose.material.icons.filled.Shuffle
import androidx.compose.material.icons.filled.SkipNext
import androidx.compose.material.icons.filled.SkipPrevious
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.Tv
import androidx.compose.material.icons.filled.Visibility
import androidx.compose.material.icons.filled.VisibilityOff
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableLongStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberUpdatedState
import androidx.compose.runtime.setValue
import androidx.compose.runtime.withFrameNanos
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.focus.FocusRequester
import androidx.compose.ui.focus.focusProperties
import androidx.compose.ui.focus.focusRequester
import androidx.compose.ui.focus.onFocusChanged
import androidx.compose.ui.geometry.CornerRadius
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardCapitalization
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.musicplayer.phptv.data.AlbumGroup
import com.musicplayer.phptv.data.ArtistGroup
import com.musicplayer.phptv.data.Playlist
import com.musicplayer.phptv.data.PodcastShow
import com.musicplayer.phptv.data.RadioStation
import com.musicplayer.phptv.data.RepeatModeTv
import com.musicplayer.phptv.data.SavedProfile
import com.musicplayer.phptv.data.Track
import com.musicplayer.phptv.data.VideoItem
import com.musicplayer.phptv.data.formatFileSizeBytes
import com.musicplayer.phptv.data.formatTimeSeconds
import com.musicplayer.phptv.player.AudioPlaybackState
import kotlinx.coroutines.delay
import java.text.Normalizer

@Composable
fun TvMainShell(viewModel: MainViewModel) {
    val uiState by viewModel.uiState.collectAsState()
    val audioState by viewModel.mediaManager.audioState.collectAsState()
    val videoState by viewModel.mediaManager.videoState.collectAsState()

    // Nunca ativa proteção de tela enquanto estiver assistindo Shows ou Clipes
    LaunchedEffect(videoState.isOpen) {
        if (videoState.isOpen) {
            viewModel.dismissScreensaver()
        } else {
            viewModel.notifyUserInteraction()
        }
    }

    // Temporizador de inatividade da proteção de tela
    LaunchedEffect(
        uiState.isConnected,
        videoState.isOpen,
        uiState.screensaverTimeoutMinutes,
        uiState.screensaverActive,
        uiState.lastUserInteractionMs
    ) {
        val timeoutMin = uiState.screensaverTimeoutMinutes
        if (!uiState.isConnected || videoState.isOpen || timeoutMin <= 0 || uiState.screensaverActive) {
            return@LaunchedEffect
        }
        val timeoutMs = timeoutMin * 60_000L
        while (true) {
            val elapsed = System.currentTimeMillis() - uiState.lastUserInteractionMs
            val remaining = timeoutMs - elapsed
            if (remaining <= 0L) {
                viewModel.activateScreensaver(force = false)
                break
            }
            delay(remaining.coerceAtMost(2000L))
        }
    }

    if (videoState.isOpen) {
        val currentVideo = videoState.currentVideo
        val isCurrentWatched = currentVideo != null && uiState.watchedVideoKeys.contains(currentVideo.watchedKey)
        TvVideoPlayerScreen(
            mediaManager = viewModel.mediaManager,
            isAdmin = uiState.user?.isAdmin == true,
            isWatched = isCurrentWatched,
            onToggleWatched = {
                currentVideo?.let { v ->
                    val nowWatched = viewModel.toggleVideoWatched(v)
                    viewModel.mediaManager.showVideoToast(
                        if (nowWatched) "Vídeo marcado como visto" else "Vídeo desmarcado como visto"
                    )
                }
            },
            onClose = { viewModel.mediaManager.closeVideoPlayer() }
        )
        return
    }

    if (!uiState.isConnected) {
        if (uiState.showProfilePicker && uiState.savedProfiles.isNotEmpty()) {
            TvProfileSelectorScreen(uiState = uiState, viewModel = viewModel)
        } else {
            TvLoginSetupScreen(uiState = uiState, viewModel = viewModel)
        }
        return
    }

    val hasDetailOpen = uiState.selectedAlbumKey != null ||
        uiState.selectedArtistName != null ||
        uiState.selectedPlaylistId != null ||
        uiState.selectedPodcastName != null

    val context = LocalContext.current
    var showExitConfirmDialog by remember { mutableStateOf(false) }

    BackHandler(enabled = true) {
        when {
            showExitConfirmDialog -> showExitConfirmDialog = false
            uiState.screensaverActive -> viewModel.dismissScreensaver()
            uiState.showNowPlayingOverlay -> viewModel.setNowPlayingOverlay(false)
            hasDetailOpen -> viewModel.closeDetailView()
            uiState.activeTab != TvNavTab.HOME -> viewModel.selectTab(TvNavTab.HOME)
            else -> showExitConfirmDialog = true
        }
    }

    var manualSidebarCollapsed by remember { mutableStateOf(uiState.sidebarAlwaysCollapsed) }
    LaunchedEffect(uiState.sidebarAlwaysCollapsed) {
        manualSidebarCollapsed = uiState.sidebarAlwaysCollapsed
    }
    val effectiveSidebarCollapsed = uiState.sidebarAlwaysCollapsed || manualSidebarCollapsed

    val activeRailFocusRequester = remember { FocusRequester() }
    val showingFullNowPlaying = uiState.showNowPlayingOverlay && audioState.hasActiveMedia

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(TvColors.Background)
    ) {
        if (showingFullNowPlaying) {
            // Renderização exclusiva em tela cheia impede que o foco do controle escape para menus ocultos atrás
            TvNowPlayingOverlay(
                uiState = uiState,
                audioState = audioState,
                viewModel = viewModel,
                onNavigateTab = { targetTab ->
                    viewModel.setNowPlayingOverlay(false)
                    viewModel.selectTab(targetTab)
                },
                onClose = { viewModel.setNowPlayingOverlay(false) }
            )
        } else {
            Row(modifier = Modifier.fillMaxSize()) {
                TvNavigationRail(
                    uiState = uiState,
                    audioState = audioState,
                    collapsed = effectiveSidebarCollapsed,
                    lockedCollapsed = uiState.sidebarAlwaysCollapsed,
                    activeTabFocusRequester = activeRailFocusRequester,
                    onOpenNowPlaying = { viewModel.setNowPlayingOverlay(true) },
                    onToggleCollapse = {
                        if (uiState.sidebarAlwaysCollapsed) {
                            viewModel.setSidebarAlwaysCollapsed(false)
                            manualSidebarCollapsed = false
                        } else {
                            manualSidebarCollapsed = !manualSidebarCollapsed
                        }
                    },
                    onSelectTab = { viewModel.selectTab(it) },
                    onSwitchProfile = { viewModel.switchProfile() }
                )

                Column(
                    modifier = Modifier
                        .weight(1f)
                        .fillMaxHeight()
                ) {
                    val updateInfo = uiState.updateInfo
                    if (updateInfo != null && updateInfo.hasUpdate && !uiState.updateBannerDismissed) {
                        Surface(
                            color = TvColors.Emerald.copy(alpha = 0.16f),
                            border = BorderStroke(1.dp, TvColors.Emerald.copy(alpha = 0.6f)),
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 24.dp, vertical = 8.dp)
                        ) {
                            Column(
                                modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp),
                                verticalArrangement = Arrangement.spacedBy(8.dp)
                            ) {
                                Row(
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                                    modifier = Modifier.fillMaxWidth()
                                ) {
                                    Icon(
                                        imageVector = Icons.Default.Download,
                                        contentDescription = null,
                                        tint = TvColors.Emerald,
                                        modifier = Modifier.size(22.dp)
                                    )
                                    Column(modifier = Modifier.weight(1f)) {
                                        Text(
                                            text = "Nova atualização disponível: v${updateInfo.latestVersion} (atual: v${updateInfo.currentVersion})",
                                            color = TvColors.TextPrimary,
                                            fontSize = 14.sp,
                                            fontWeight = FontWeight.Bold
                                        )
                                        val sub = uiState.updateStatusMsg
                                            ?: updateInfo.changelog.ifBlank { "Baixe e instale diretamente pelo GitHub (phplayertv.apk)." }
                                        Text(
                                            text = sub,
                                            color = TvColors.TextSecondary,
                                            fontSize = 12.sp,
                                            maxLines = 1,
                                            overflow = TextOverflow.Ellipsis
                                        )
                                    }
                                    TvActionButton(
                                        label = if (uiState.isDownloadingUpdate) "Baixando ${uiState.updateProgress}%" else "Atualizar Agora",
                                        icon = Icons.Default.Download,
                                        accent = TvColors.Emerald,
                                        compact = true,
                                        onClick = { viewModel.downloadAndInstallUpdate() }
                                    )
                                    if (!uiState.isDownloadingUpdate) {
                                        TvActionButton(
                                            label = "Depois",
                                            icon = Icons.Default.Close,
                                            accent = TvColors.Cyan,
                                            compact = true,
                                            onClick = { viewModel.dismissUpdateBanner() }
                                        )
                                    }
                                }
                                if (uiState.isDownloadingUpdate) {
                                    LinearProgressIndicator(
                                        progress = { (uiState.updateProgress / 100f).coerceIn(0f, 1f) },
                                        color = TvColors.Emerald,
                                        trackColor = TvColors.CardBorder,
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .height(6.dp)
                                            .clip(RoundedCornerShape(4.dp))
                                    )
                                }
                            }
                        }
                    }

                    if (uiState.statusBanner != null) {
                        Surface(
                            color = TvColors.Rose.copy(alpha = 0.2f),
                            border = BorderStroke(1.dp, TvColors.Rose.copy(alpha = 0.5f)),
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 24.dp, vertical = 8.dp)
                        ) {
                            Text(
                                text = uiState.statusBanner ?: "",
                                color = TvColors.TextPrimary,
                                fontSize = 13.sp,
                                modifier = Modifier.padding(horizontal = 14.dp, vertical = 8.dp)
                            )
                        }
                    }

                    Box(
                        modifier = Modifier
                            .weight(1f)
                            .fillMaxWidth()
                    ) {
                        TvContentRouter(uiState = uiState, audioState = audioState, viewModel = viewModel)
                    }

                    if (audioState.hasActiveMedia) {
                        TvMiniPlayerBar(
                            audioState = audioState,
                            navRailFocusRequester = activeRailFocusRequester,
                            onOpenFull = { viewModel.setNowPlayingOverlay(true) },
                            onPlayPause = { viewModel.mediaManager.toggleAudioPlayPause() },
                            onPrev = { viewModel.mediaManager.previousTrack(uiState.user?.username.orEmpty()) },
                            onNext = { viewModel.mediaManager.nextTrack(uiState.user?.username.orEmpty()) }
                        )
                    }
                }
            }
        }

        if (uiState.screensaverActive && !videoState.isOpen) {
            TvScreensaverOverlay(
                style = uiState.screensaverStyle,
                audioState = audioState,
                viewModel = viewModel,
                onDismiss = { viewModel.dismissScreensaver() }
            )
        }

        if (showExitConfirmDialog) {
            TvExitConfirmOverlay(
                onCancel = { showExitConfirmDialog = false },
                onConfirmExit = {
                    showExitConfirmDialog = false
                    viewModel.mediaManager.closeVideoPlayer()
                    runCatching { viewModel.mediaManager.audioPlayer.stop() }
                    (context as? Activity)?.let { activity ->
                        activity.finishAndRemoveTask()
                        activity.finishAffinity()
                    }
                }
            )
        }
    }
}

@Composable
private fun TvExitConfirmOverlay(
    onCancel: () -> Unit,
    onConfirmExit: () -> Unit
) {
    val cancelFocusRequester = remember { FocusRequester() }
    LaunchedEffect(Unit) {
        runCatching { cancelFocusRequester.requestFocus() }
    }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Color.Black.copy(alpha = 0.78f))
            .clickable(onClick = onCancel),
        contentAlignment = Alignment.Center
    ) {
        Surface(
            color = TvColors.Surface,
            border = BorderStroke(1.5.dp, TvColors.Cyan.copy(alpha = 0.6f)),
            shape = RoundedCornerShape(20.dp),
            shadowElevation = 24.dp,
            modifier = Modifier
                .width(460.dp)
                .clickable(enabled = false, onClick = {})
        ) {
            Column(
                modifier = Modifier.padding(28.dp),
                horizontalAlignment = Alignment.CenterHorizontally,
                verticalArrangement = Arrangement.spacedBy(14.dp)
            ) {
                Box(
                    modifier = Modifier
                        .size(56.dp)
                        .clip(CircleShape)
                        .background(TvColors.Rose.copy(alpha = 0.16f)),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        imageVector = Icons.Default.Logout,
                        contentDescription = null,
                        tint = TvColors.Rose,
                        modifier = Modifier.size(28.dp)
                    )
                }
                Text(
                    text = "Sair do PHPlayer TV?",
                    color = TvColors.TextPrimary,
                    fontSize = 22.sp,
                    fontWeight = FontWeight.Black,
                    textAlign = TextAlign.Center
                )
                Text(
                    text = "Deseja realmente fechar o aplicativo e encerrar a reprodução?",
                    color = TvColors.TextSecondary,
                    fontSize = 14.sp,
                    textAlign = TextAlign.Center
                )
                Spacer(Modifier.height(4.dp))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(14.dp)
                ) {
                    TvActionButton(
                        label = "Cancelar",
                        icon = Icons.Default.Close,
                        accent = TvColors.Cyan,
                        modifier = Modifier
                            .weight(1f)
                            .height(46.dp)
                            .focusRequester(cancelFocusRequester),
                        onClick = onCancel
                    )
                    TvActionButton(
                        label = "Sair do App",
                        icon = Icons.Default.Logout,
                        accent = TvColors.Rose,
                        active = true,
                        modifier = Modifier
                            .weight(1f)
                            .height(46.dp),
                        onClick = onConfirmExit
                    )
                }
            }
        }
    }
}

private fun profileAvatarGradient(colorIndex: Int): List<Color> = when (colorIndex % 6) {
    0 -> listOf(Color(0xFF0EA5E9), Color(0xFF0369A1))
    1 -> listOf(Color(0xFFF43F5E), Color(0xFF9F1239))
    2 -> listOf(Color(0xFF10B981), Color(0xFF047857))
    3 -> listOf(Color(0xFF8B5CF6), Color(0xFF5B21B6))
    4 -> listOf(Color(0xFFF59E0B), Color(0xFFB45309))
    else -> listOf(Color(0xFF3B82F6), Color(0xFF1D4ED8))
}

private fun profileInitials(name: String): String {
    val clean = name.trim()
    if (clean.isEmpty()) return "U"
    val parts = clean.split(Regex("[\\s._-]+")).filter { it.isNotBlank() }
    return if (parts.size >= 2) {
        "${parts[0].first()}${parts[1].first()}".uppercase()
    } else {
        clean.take(2).uppercase()
    }
}

@Composable
private fun TvProfileSelectorScreen(
    uiState: TvAppUiState,
    viewModel: MainViewModel
) {
    var manageMode by remember { mutableStateOf(false) }

    BackHandler(enabled = manageMode) {
        manageMode = false
    }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(
                Brush.radialGradient(
                    colors = listOf(TvColors.CyanDark.copy(alpha = 0.35f), TvColors.Background)
                )
            )
            .padding(horizontal = 42.dp, vertical = 32.dp),
        contentAlignment = Alignment.Center
    ) {
        Column(
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.Center,
            modifier = Modifier.fillMaxSize()
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Box(
                    modifier = Modifier
                        .size(44.dp)
                        .clip(RoundedCornerShape(12.dp))
                        .background(Brush.linearGradient(listOf(TvColors.Cyan, TvColors.Emerald))),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        imageVector = Icons.Default.Tv,
                        contentDescription = "PHPlayer TV",
                        tint = Color(0xFF040914),
                        modifier = Modifier.size(24.dp)
                    )
                }
                Text(
                    text = "PHPlayer TV",
                    color = TvColors.TextPrimary,
                    fontSize = 22.sp,
                    fontWeight = FontWeight.Black
                )
            }

            Spacer(Modifier.height(24.dp))

            Text(
                text = if (manageMode) "Gerenciar Perfis" else "Quem está assistindo?",
                color = TvColors.TextPrimary,
                fontSize = 36.sp,
                fontWeight = FontWeight.Black,
                textAlign = TextAlign.Center
            )

            Spacer(Modifier.height(6.dp))

            Text(
                text = if (manageMode) {
                    "Selecione um perfil para removê-lo desta Android TV"
                } else {
                    "Escolha seu perfil para entrar sem digitar a senha novamente"
                },
                color = TvColors.TextSecondary,
                fontSize = 15.sp,
                textAlign = TextAlign.Center
            )

            Spacer(Modifier.height(34.dp))

            LazyRow(
                horizontalArrangement = Arrangement.spacedBy(26.dp, Alignment.CenterHorizontally),
                contentPadding = PaddingValues(horizontal = 24.dp, vertical = 12.dp)
            ) {
                items(
                    items = uiState.savedProfiles,
                    key = { "${it.username.lowercase()}::${it.serverUrl.lowercase()}" }
                ) { profile ->
                    TvProfileTile(
                        title = profile.username,
                        subtitle = if (profile.isAdmin) "Administrador" else "Perfil",
                        initials = profileInitials(profile.username),
                        gradient = profileAvatarGradient(profile.colorIndex),
                        manageMode = manageMode,
                        isAddTile = false,
                        onClick = {
                            if (manageMode) {
                                viewModel.removeSavedProfile(profile)
                            } else {
                                viewModel.selectSavedProfile(profile)
                            }
                        }
                    )
                }

                if (!manageMode) {
                    item(key = "__add_profile__") {
                        TvProfileTile(
                            title = "Adicionar Perfil",
                            subtitle = "Nova conta",
                            initials = "+",
                            gradient = listOf(TvColors.SurfaceElevated, TvColors.Surface),
                            manageMode = false,
                            isAddTile = true,
                            onClick = { viewModel.openAddProfileLogin() }
                        )
                    }
                }
            }

            Spacer(Modifier.height(32.dp))

            Row(
                horizontalArrangement = Arrangement.spacedBy(14.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                TvActionButton(
                    label = if (manageMode) "Concluído" else "Gerenciar Perfis",
                    icon = if (manageMode) Icons.Default.Close else Icons.Default.Edit,
                    accent = if (manageMode) TvColors.Emerald else TvColors.Cyan,
                    active = manageMode,
                    onClick = { manageMode = !manageMode }
                )
                TvActionButton(
                    label = "Alterar Servidor",
                    icon = Icons.Default.Settings,
                    accent = TvColors.Violet,
                    onClick = { viewModel.openAddProfileLogin() }
                )
            }
        }
    }
}

@Composable
private fun TvProfileTile(
    title: String,
    subtitle: String,
    initials: String,
    gradient: List<Color>,
    manageMode: Boolean,
    isAddTile: Boolean,
    onClick: () -> Unit
) {
    var focused by remember { mutableStateOf(false) }
    Column(
        horizontalAlignment = Alignment.CenterHorizontally,
        modifier = Modifier
            .width(164.dp)
            .onFocusChanged { focused = it.isFocused }
            .clickable(onClick = onClick)
    ) {
        Surface(
            shape = RoundedCornerShape(20.dp),
            color = Color.Transparent,
            border = BorderStroke(
                width = if (focused) 3.5.dp else 1.5.dp,
                color = when {
                    focused && manageMode -> TvColors.Rose
                    focused -> Color.White
                    manageMode -> TvColors.Rose.copy(alpha = 0.7f)
                    isAddTile -> TvColors.CardBorder
                    else -> Color.White.copy(alpha = 0.16f)
                }
            ),
            shadowElevation = if (focused) 18.dp else 6.dp,
            modifier = Modifier.size(if (focused) 154.dp else 146.dp)
        ) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .background(Brush.linearGradient(gradient)),
                contentAlignment = Alignment.Center
            ) {
                if (!isAddTile) {
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .fillMaxHeight(0.45f)
                            .align(Alignment.TopCenter)
                            .background(
                                Brush.verticalGradient(
                                    listOf(Color.White.copy(alpha = 0.22f), Color.Transparent)
                                )
                            )
                    )
                }

                if (isAddTile) {
                    Icon(
                        imageVector = Icons.Default.Add,
                        contentDescription = "Adicionar Perfil",
                        tint = if (focused) Color.White else TvColors.TextSecondary,
                        modifier = Modifier.size(56.dp)
                    )
                } else {
                    Text(
                        text = initials,
                        color = Color.White,
                        fontSize = 48.sp,
                        fontWeight = FontWeight.Black
                    )
                }

                if (manageMode && !isAddTile) {
                    Box(
                        modifier = Modifier
                            .fillMaxSize()
                            .background(Color(0xB8090E1A)),
                        contentAlignment = Alignment.Center
                    ) {
                        Surface(
                            color = TvColors.Rose,
                            shape = RoundedCornerShape(10.dp),
                            border = BorderStroke(1.5.dp, Color.White)
                        ) {
                            Row(
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(5.dp),
                                modifier = Modifier.padding(horizontal = 12.dp, vertical = 6.dp)
                            ) {
                                Icon(
                                    imageVector = Icons.Default.Delete,
                                    contentDescription = "Remover",
                                    tint = Color.White,
                                    modifier = Modifier.size(16.dp)
                                )
                                Text(
                                    text = "Remover",
                                    color = Color.White,
                                    fontSize = 13.sp,
                                    fontWeight = FontWeight.Bold
                                )
                            }
                        }
                    }
                }
            }
        }

        Spacer(Modifier.height(12.dp))

        Text(
            text = title,
            color = if (focused) Color.White else TvColors.TextPrimary.copy(alpha = 0.85f),
            fontSize = 17.sp,
            fontWeight = FontWeight.Bold,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis,
            textAlign = TextAlign.Center
        )

        Spacer(Modifier.height(2.dp))

        Text(
            text = subtitle,
            color = if (focused) TvColors.Cyan else TvColors.TextMuted,
            fontSize = 12.sp,
            fontWeight = FontWeight.SemiBold,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis
        )
    }
}

@Composable
private fun TvLoginSetupScreen(
    uiState: TvAppUiState,
    viewModel: MainViewModel
) {
    var serverUrl by remember { mutableStateOf(uiState.serverUrl) }
    var username by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var passwordVisible by remember { mutableStateOf(false) }

    BackHandler(enabled = uiState.savedProfiles.isNotEmpty()) {
        viewModel.switchProfile()
    }

    LaunchedEffect(uiState.serverUrl) {
        if (uiState.serverUrl.isNotBlank() && uiState.serverUrl != serverUrl) {
            serverUrl = uiState.serverUrl
        }
    }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(
                Brush.radialGradient(
                    colors = listOf(TvColors.CyanDark.copy(alpha = 0.32f), TvColors.Background)
                )
            ),
        contentAlignment = Alignment.Center
    ) {
        Surface(
            color = TvColors.Surface,
            shape = RoundedCornerShape(22.dp),
            border = BorderStroke(1.5.dp, TvColors.CardBorder),
            shadowElevation = 20.dp,
            modifier = Modifier
                .width(640.dp)
                .padding(24.dp)
        ) {
            Column(
                modifier = Modifier
                    .padding(32.dp)
                    .verticalScroll(rememberScrollState()),
                verticalArrangement = Arrangement.spacedBy(16.dp)
            ) {
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(14.dp)
                ) {
                    Box(
                        modifier = Modifier
                            .size(54.dp)
                            .clip(RoundedCornerShape(14.dp))
                            .background(Brush.linearGradient(listOf(TvColors.Cyan, TvColors.Violet))),
                        contentAlignment = Alignment.Center
                    ) {
                        Icon(
                            imageVector = Icons.Default.Tv,
                            contentDescription = "PHPlayer TV",
                            tint = Color(0xFF040914),
                            modifier = Modifier.size(30.dp)
                        )
                    }
                    Column {
                        Text(
                            text = "PHPlayer Android TV",
                            color = TvColors.TextPrimary,
                            fontSize = 24.sp,
                            fontWeight = FontWeight.Black
                        )
                        Text(
                            text = "Músicas, Artistas, Álbuns, Shows & Clipes com Capítulos via API",
                            color = TvColors.TextSecondary,
                            fontSize = 13.sp
                        )
                    }
                }

                HorizontalDivider(color = TvColors.CardBorder)

                Text(
                    text = "ENDEREÇO DO SERVIDOR PHP (API)",
                    color = TvColors.Cyan,
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Bold
                )

                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(10.dp)
                ) {
                    OutlinedTextField(
                        value = serverUrl,
                        onValueChange = { serverUrl = it },
                        singleLine = true,
                        label = { Text("URL do Servidor (ex: http://192.168.1.10/phplayer)") },
                        keyboardOptions = KeyboardOptions(
                            capitalization = KeyboardCapitalization.None,
                            autoCorrect = false,
                            keyboardType = KeyboardType.Uri,
                            imeAction = ImeAction.Next
                        ),
                        colors = tvTextFieldColors(),
                        modifier = Modifier.weight(1f)
                    )
                    TvActionButton(
                        label = "Testar API",
                        icon = Icons.Default.Refresh,
                        accent = TvColors.Cyan,
                        onClick = { viewModel.testServerConnection(serverUrl) }
                    )
                }

                val ping = uiState.pingResult
                if (ping != null && ping.online) {
                    Surface(
                        color = TvColors.Emerald.copy(alpha = 0.14f),
                        border = BorderStroke(1.dp, TvColors.Emerald.copy(alpha = 0.5f)),
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text(
                            text = "API Online v${ping.version} • ${ping.tracksCount} músicas • ${ping.artistsCount} artistas • ${ping.albumsCount} álbuns",
                            color = TvColors.Emerald,
                            fontSize = 12.sp,
                            fontWeight = FontWeight.SemiBold,
                            modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp)
                        )
                    }
                }

                if (uiState.authError != null) {
                    Surface(
                        color = TvColors.Rose.copy(alpha = 0.16f),
                        border = BorderStroke(1.dp, TvColors.Rose.copy(alpha = 0.55f)),
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text(
                            text = uiState.authError,
                            color = Color(0xFFFDA4AF),
                            fontSize = 12.sp,
                            modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp)
                        )
                    }
                }

                Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                    OutlinedTextField(
                        value = username,
                        onValueChange = { username = it },
                        singleLine = true,
                        label = { Text("Usuário") },
                        keyboardOptions = KeyboardOptions(
                            capitalization = KeyboardCapitalization.None,
                            autoCorrect = false,
                            keyboardType = KeyboardType.Text,
                            imeAction = ImeAction.Next
                        ),
                        colors = tvTextFieldColors(),
                        modifier = Modifier.weight(1f)
                    )
                    OutlinedTextField(
                        value = password,
                        onValueChange = { password = it },
                        singleLine = true,
                        label = { Text("Senha") },
                        visualTransformation = if (passwordVisible) VisualTransformation.None else PasswordVisualTransformation(),
                        trailingIcon = {
                            IconButton(onClick = { passwordVisible = !passwordVisible }) {
                                Icon(
                                    imageVector = if (passwordVisible) Icons.Default.VisibilityOff else Icons.Default.Visibility,
                                    contentDescription = if (passwordVisible) "Ocultar senha" else "Mostrar senha",
                                    tint = TvColors.TextSecondary
                                )
                            }
                        },
                        keyboardOptions = KeyboardOptions(
                            capitalization = KeyboardCapitalization.None,
                            autoCorrect = false,
                            keyboardType = KeyboardType.Password,
                            imeAction = ImeAction.Done
                        ),
                        keyboardActions = KeyboardActions(
                            onDone = { viewModel.login(serverUrl, username, password) }
                        ),
                        colors = tvTextFieldColors(),
                        modifier = Modifier.weight(1f)
                    )
                }

                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    TvActionButton(
                        label = if (uiState.isConnecting) "Conectando..." else "Entrar com Conta",
                        icon = Icons.Default.PlayArrow,
                        accent = TvColors.Emerald,
                        onClick = { viewModel.login(serverUrl, username, password) },
                        modifier = Modifier.weight(1f)
                    )
                    TvActionButton(
                        label = "Entrar como Visitante",
                        icon = Icons.Default.Person,
                        accent = TvColors.Violet,
                        onClick = { viewModel.enterAsGuest(serverUrl) },
                        modifier = Modifier.weight(1f)
                    )
                }

                if (uiState.savedProfiles.isNotEmpty()) {
                    TvActionButton(
                        label = "Voltar aos Perfis Salvos",
                        icon = Icons.Default.ArrowBack,
                        accent = TvColors.Cyan,
                        onClick = { viewModel.switchProfile() },
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            }
        }
    }
}

@Composable
private fun TvNavigationRail(
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    collapsed: Boolean,
    lockedCollapsed: Boolean = false,
    activeTabFocusRequester: FocusRequester,
    onOpenNowPlaying: () -> Unit,
    onToggleCollapse: () -> Unit,
    onSelectTab: (TvNavTab) -> Unit,
    onSwitchProfile: () -> Unit
) {
    val railWidth by animateDpAsState(
        targetValue = if (collapsed) 72.dp else 216.dp,
        animationSpec = tween(durationMillis = 220),
        label = "tvRailWidth"
    )
    var toggleFocused by remember { mutableStateOf(false) }
    var nowPlayingFocused by remember { mutableStateOf(false) }

    Column(
        modifier = Modifier
            .width(railWidth)
            .fillMaxHeight()
            .background(TvColors.RailBackground)
            .padding(vertical = 10.dp, horizontal = if (collapsed) 10.dp else 12.dp),
        horizontalAlignment = if (collapsed) Alignment.CenterHorizontally else Alignment.Start
    ) {
        if (collapsed) {
            if (!lockedCollapsed) {
                Surface(
                    modifier = Modifier
                        .size(40.dp)
                        .onFocusChanged { toggleFocused = it.isFocused }
                        .clickable(onClick = onToggleCollapse),
                    shape = RoundedCornerShape(10.dp),
                    color = if (toggleFocused) TvColors.Cyan else TvColors.SurfaceElevated,
                    border = BorderStroke(
                        width = if (toggleFocused) 2.dp else 1.dp,
                        color = if (toggleFocused) Color.White else TvColors.Cyan.copy(alpha = 0.45f)
                    )
                ) {
                    Box(contentAlignment = Alignment.Center) {
                        Icon(
                            imageVector = Icons.Default.ChevronRight,
                            contentDescription = "Expandir menu",
                            tint = if (toggleFocused) Color(0xFF040914) else TvColors.Cyan,
                            modifier = Modifier.size(20.dp)
                        )
                    }
                }
            } else {
                Box(
                    modifier = Modifier
                        .size(36.dp)
                        .clip(RoundedCornerShape(10.dp))
                        .background(Brush.linearGradient(listOf(TvColors.Cyan, TvColors.Violet))),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        imageVector = Icons.Default.Tv,
                        contentDescription = "PHPlayer TV",
                        tint = Color(0xFF040914),
                        modifier = Modifier.size(19.dp)
                    )
                }
            }
        } else {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 4.dp, vertical = 2.dp)
            ) {
                Box(
                    modifier = Modifier
                        .size(30.dp)
                        .clip(RoundedCornerShape(8.dp))
                        .background(Brush.linearGradient(listOf(TvColors.Cyan, TvColors.Violet))),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        imageVector = Icons.Default.Tv,
                        contentDescription = null,
                        tint = Color(0xFF040914),
                        modifier = Modifier.size(17.dp)
                    )
                }
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = "PHPlayer TV",
                        color = TvColors.TextPrimary,
                        fontSize = 13.sp,
                        fontWeight = FontWeight.Black,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                    Text(
                        text = uiState.user?.username ?: "visitante",
                        color = TvColors.Cyan,
                        fontSize = 10.sp,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                }
            }
            Spacer(Modifier.height(4.dp))
            Surface(
                modifier = Modifier
                    .fillMaxWidth()
                    .onFocusChanged { toggleFocused = it.isFocused }
                    .clickable(onClick = onToggleCollapse),
                shape = RoundedCornerShape(8.dp),
                color = if (toggleFocused) TvColors.Cyan else TvColors.SurfaceElevated,
                border = BorderStroke(
                    width = if (toggleFocused) 2.dp else 1.dp,
                    color = if (toggleFocused) Color.White else TvColors.CardBorder
                )
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 10.dp, vertical = 5.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    Icon(
                        imageVector = Icons.Default.ChevronLeft,
                        contentDescription = "Recolher menu",
                        tint = if (toggleFocused) Color(0xFF040914) else TvColors.Cyan,
                        modifier = Modifier.size(16.dp)
                    )
                    Text(
                        text = "Recolher menu",
                        color = if (toggleFocused) Color(0xFF040914) else TvColors.TextSecondary,
                        fontSize = 11.sp,
                        fontWeight = FontWeight.Bold,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                }
            }
        }

        // Atalho direto para "Tocando Agora" no menu lateral quando houver música ou rádio tocando
        if (audioState.hasActiveMedia) {
            val activeTitle = audioState.activeRadio?.name ?: audioState.currentTrack?.title.orEmpty()
            Spacer(Modifier.height(6.dp))
            Surface(
                modifier = Modifier
                    .fillMaxWidth()
                    .onFocusChanged { nowPlayingFocused = it.isFocused }
                    .clickable(onClick = onOpenNowPlaying),
                shape = RoundedCornerShape(10.dp),
                color = if (nowPlayingFocused) TvColors.Violet else TvColors.Violet.copy(alpha = 0.2f),
                border = BorderStroke(
                    width = if (nowPlayingFocused) 2.dp else 1.dp,
                    color = if (nowPlayingFocused) Color.White else TvColors.Violet.copy(alpha = 0.65f)
                )
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = if (collapsed) 0.dp else 10.dp, vertical = 7.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = if (collapsed) Arrangement.Center else Arrangement.spacedBy(8.dp)
                ) {
                    Icon(
                        imageVector = Icons.Default.GraphicEq,
                        contentDescription = "Tocando Agora",
                        tint = if (nowPlayingFocused) Color(0xFF040914) else TvColors.Violet,
                        modifier = Modifier.size(18.dp)
                    )
                    if (!collapsed) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                text = if (audioState.isPlaying) "TOCANDO AGORA" else "PAUSADO",
                                color = if (nowPlayingFocused) Color(0xFF040914) else TvColors.Violet,
                                fontSize = 9.sp,
                                fontWeight = FontWeight.Black,
                                maxLines = 1
                            )
                            Text(
                                text = activeTitle.ifBlank { "Abrir Player" },
                                color = if (nowPlayingFocused) Color(0xFF040914) else TvColors.TextPrimary,
                                fontSize = 11.sp,
                                fontWeight = FontWeight.Bold,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                        }
                    }
                }
            }
        }

        Spacer(Modifier.height(6.dp))
        HorizontalDivider(color = TvColors.CardBorder)
        Spacer(Modifier.height(6.dp))

        LazyColumn(
            modifier = Modifier
                .weight(1f)
                .fillMaxWidth(),
            verticalArrangement = Arrangement.spacedBy(2.dp)
        ) {
            items(TvNavTab.entries) { tab ->
                val badge = when (tab) {
                    TvNavTab.ARTISTS -> uiState.artists.size.takeIf { it > 0 }?.toString()
                    TvNavTab.ALBUMS -> uiState.albums.size.takeIf { it > 0 }?.toString()
                    TvNavTab.FAVORITES -> uiState.favoriteIds.size.takeIf { it > 0 }?.toString()
                    TvNavTab.SHOWS -> uiState.shows.size.takeIf { it > 0 }?.toString()
                    TvNavTab.CLIPS -> uiState.clips.size.takeIf { it > 0 }?.toString()
                    TvNavTab.RADIOS -> uiState.radios.size.takeIf { it > 0 }?.toString()
                    TvNavTab.PODCASTS -> uiState.podcasts.size.takeIf { it > 0 }?.toString()
                    else -> null
                }
                val isSelected = uiState.activeTab == tab
                TvNavRailItem(
                    tab = tab,
                    selected = isSelected,
                    collapsed = collapsed,
                    badge = badge,
                    modifier = if (isSelected) Modifier.focusRequester(activeTabFocusRequester) else Modifier,
                    onClick = { onSelectTab(tab) }
                )
            }
        }

        if (uiState.savedProfiles.isNotEmpty()) {
            Spacer(Modifier.height(6.dp))
            HorizontalDivider(color = TvColors.CardBorder)
            Spacer(Modifier.height(6.dp))
            val activeProfile = uiState.savedProfiles.firstOrNull {
                it.username.equals(uiState.user?.username, ignoreCase = true)
            }
            val colorIdx = activeProfile?.colorIndex ?: 0
            var profileFocused by remember { mutableStateOf(false) }
            Surface(
                modifier = Modifier
                    .fillMaxWidth()
                    .onFocusChanged { profileFocused = it.isFocused }
                    .clickable(onClick = onSwitchProfile),
                shape = RoundedCornerShape(10.dp),
                color = if (profileFocused) TvColors.SurfaceElevated else TvColors.Surface,
                border = BorderStroke(
                    width = if (profileFocused) 2.dp else 1.dp,
                    color = if (profileFocused) TvColors.Cyan else TvColors.CardBorder
                )
            ) {
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = if (collapsed) Arrangement.Center else Arrangement.spacedBy(8.dp),
                    modifier = Modifier.padding(horizontal = if (collapsed) 6.dp else 10.dp, vertical = 6.dp)
                ) {
                    Box(
                        modifier = Modifier
                            .size(26.dp)
                            .clip(RoundedCornerShape(7.dp))
                            .background(Brush.linearGradient(profileAvatarGradient(colorIdx))),
                        contentAlignment = Alignment.Center
                    ) {
                        Text(
                            text = profileInitials(uiState.user?.username ?: "U"),
                            color = Color.White,
                            fontSize = 10.sp,
                            fontWeight = FontWeight.Black
                        )
                    }
                    if (!collapsed) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                text = uiState.user?.username ?: "visitante",
                                color = TvColors.TextPrimary,
                                fontSize = 11.sp,
                                fontWeight = FontWeight.Bold,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                            Text(
                                text = "Trocar perfil",
                                color = TvColors.Cyan,
                                fontSize = 10.sp,
                                fontWeight = FontWeight.SemiBold
                            )
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun TvNavRailItem(
    tab: TvNavTab,
    selected: Boolean,
    collapsed: Boolean,
    badge: String?,
    modifier: Modifier = Modifier,
    onClick: () -> Unit
) {
    var focused by remember { mutableStateOf(false) }
    val icon = when (tab) {
        TvNavTab.HOME -> Icons.Default.Home
        TvNavTab.ARTISTS -> Icons.Default.Person
        TvNavTab.ALBUMS -> Icons.Default.Album
        TvNavTab.FAVORITES -> Icons.Default.Favorite
        TvNavTab.PLAYLISTS -> Icons.Default.PlaylistPlay
        TvNavTab.SHOWS -> Icons.Default.Movie
        TvNavTab.CLIPS -> Icons.Default.MusicVideo
        TvNavTab.RADIOS -> Icons.Default.Radio
        TvNavTab.PODCASTS -> Icons.Default.Podcasts
        TvNavTab.SEARCH -> Icons.Default.Search
        TvNavTab.SETTINGS -> Icons.Default.Settings
    }
    val accent = when (tab) {
        TvNavTab.SHOWS -> TvColors.Violet
        TvNavTab.CLIPS -> TvColors.Rose
        TvNavTab.FAVORITES -> TvColors.Rose
        TvNavTab.RADIOS -> TvColors.Emerald
        TvNavTab.PODCASTS -> TvColors.Amber
        else -> TvColors.Cyan
    }

    val bg = when {
        focused -> accent
        selected -> accent.copy(alpha = 0.18f)
        else -> Color.Transparent
    }
    val fg = when {
        focused -> Color(0xFF040914)
        selected -> TvColors.TextPrimary
        else -> TvColors.TextSecondary
    }

    Surface(
        modifier = modifier
            .fillMaxWidth()
            .onFocusChanged { focused = it.isFocused }
            .clickable(onClick = onClick),
        shape = RoundedCornerShape(9.dp),
        color = bg,
        border = if (focused) BorderStroke(2.dp, Color.White) else if (selected) BorderStroke(1.dp, accent.copy(alpha = 0.55f)) else null
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = if (collapsed) 0.dp else 11.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = if (collapsed) Arrangement.Center else Arrangement.Start
        ) {
            Icon(
                imageVector = icon,
                contentDescription = tab.title,
                tint = fg,
                modifier = Modifier.size(if (collapsed) 19.dp else 17.dp)
            )
            if (!collapsed) {
                Spacer(Modifier.width(9.dp))
                Text(
                    text = tab.title,
                    color = fg,
                    fontSize = 12.sp,
                    fontWeight = if (selected || focused) FontWeight.Bold else FontWeight.Medium,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                    modifier = Modifier.weight(1f)
                )
                if (badge != null) {
                    Text(
                        text = badge,
                        color = if (focused) Color(0xFF040914) else TvColors.TextMuted,
                        fontSize = 10.sp,
                        fontWeight = FontWeight.Bold
                    )
                }
            }
        }
    }
}

@Composable
private fun TvContentRouter(
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    viewModel: MainViewModel
) {
    if (uiState.isLoadingLibrary && uiState.tracks.isEmpty() && uiState.shows.isEmpty()) {
        Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
            Column(horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(14.dp)) {
                CircularProgressIndicator(color = TvColors.Cyan)
                Text("Sincronizando catálogo via API...", color = TvColors.TextSecondary, fontSize = 15.sp)
            }
        }
        return
    }

    // Visualizações de detalhe (álbum, artista, playlist, podcast)
    val selAlbum = uiState.selectedAlbumKey
    if (selAlbum != null) {
        val album = uiState.albums.firstOrNull {
            it.artist.equals(selAlbum.first, ignoreCase = true) && it.name.equals(selAlbum.second, ignoreCase = true)
        }
        if (album != null) {
            AlbumDetailView(album = album, uiState = uiState, audioState = audioState, viewModel = viewModel)
            return
        }
    }

    val selArtist = uiState.selectedArtistName
    if (selArtist != null && uiState.activeTab == TvNavTab.ARTISTS) {
        val artist = uiState.artists.firstOrNull { it.name.equals(selArtist, ignoreCase = true) }
        if (artist != null) {
            ArtistDetailView(artist = artist, uiState = uiState, audioState = audioState, viewModel = viewModel)
            return
        }
    }

    when (uiState.activeTab) {
        TvNavTab.HOME -> HomeTab(uiState = uiState, audioState = audioState, viewModel = viewModel)
        TvNavTab.ARTISTS -> ArtistsTab(uiState = uiState, viewModel = viewModel)
        TvNavTab.ALBUMS -> AlbumsTab(uiState = uiState, viewModel = viewModel)
        TvNavTab.FAVORITES -> TracksTab(
            title = "Músicas Favoritas",
            subtitle = "${uiState.favoriteTracks.size} faixas favoritadas na sua conta",
            tracks = uiState.favoriteTracks,
            uiState = uiState,
            audioState = audioState,
            viewModel = viewModel
        )
        TvNavTab.PLAYLISTS -> PlaylistsTab(uiState = uiState, audioState = audioState, viewModel = viewModel)
        TvNavTab.SHOWS -> VideosTab(
            title = "Shows em Vídeo",
            subtitle = "Reprodução HD com capítulos navegáveis, legendas sincronizadas e áudio multi-faixa",
            videos = uiState.shows,
            watchedVideoKeys = uiState.watchedVideoKeys,
            accent = TvColors.Violet,
            selectedArtist = uiState.videoArtistFilter,
            onSelectArtist = { viewModel.setVideoArtistFilter(it) },
            onPlayVideo = { list, idx -> viewModel.openVideo(list, idx) }
        )
        TvNavTab.CLIPS -> VideosTab(
            title = "Videoclipes",
            subtitle = "Clipes musicais em alta definição via streaming direto da API",
            videos = uiState.clips,
            watchedVideoKeys = uiState.watchedVideoKeys,
            accent = TvColors.Rose,
            selectedArtist = uiState.videoArtistFilter,
            onSelectArtist = { viewModel.setVideoArtistFilter(it) },
            onPlayVideo = { list, idx -> viewModel.openVideo(list, idx) }
        )
        TvNavTab.RADIOS -> RadiosTab(uiState = uiState, audioState = audioState, viewModel = viewModel)
        TvNavTab.PODCASTS -> PodcastsTab(uiState = uiState, audioState = audioState, viewModel = viewModel)
        TvNavTab.SEARCH -> SearchTab(uiState = uiState, audioState = audioState, viewModel = viewModel)
        TvNavTab.SETTINGS -> SettingsTab(uiState = uiState, viewModel = viewModel)
    }
}

@Composable
private fun HomeTab(
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    viewModel: MainViewModel
) {
    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(28.dp),
        verticalArrangement = Arrangement.spacedBy(24.dp)
    ) {
        // Hero Banner
        item {
            Surface(
                shape = RoundedCornerShape(18.dp),
                color = TvColors.Surface,
                border = BorderStroke(1.dp, TvColors.CardBorder),
                modifier = Modifier.fillMaxWidth()
            ) {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(
                            Brush.horizontalGradient(
                                listOf(
                                    TvColors.CyanDark.copy(alpha = 0.42f),
                                    TvColors.Violet.copy(alpha = 0.28f),
                                    TvColors.Surface
                                )
                            )
                        )
                        .padding(24.dp)
                ) {
                    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text(
                            text = "PHPLAYER ANDROID TV",
                            color = TvColors.Cyan,
                            fontSize = 11.sp,
                            fontWeight = FontWeight.Black
                        )
                        Text(
                            text = "Sua central de Músicas, Shows & Clipes na TV",
                            color = TvColors.TextPrimary,
                            fontSize = 26.sp,
                            fontWeight = FontWeight.Black
                        )
                        Text(
                            text = "${uiState.tracks.size} músicas • ${uiState.artists.size} artistas • ${uiState.albums.size} álbuns • ${uiState.shows.size} shows • ${uiState.clips.size} clipes",
                            color = TvColors.TextSecondary,
                            fontSize = 13.sp
                        )
                        Spacer(Modifier.height(4.dp))
                        Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                            if (uiState.tracks.isNotEmpty()) {
                                TvActionButton(
                                    label = "Tocar Aleatório (20)",
                                    icon = Icons.Default.Shuffle,
                                    accent = TvColors.Cyan,
                                    onClick = { viewModel.playShuffledTracks(uiState.tracks, 20) }
                                )
                            }
                            if (uiState.shows.isNotEmpty()) {
                                TvActionButton(
                                    label = "Assistir Shows (${uiState.shows.size})",
                                    icon = Icons.Default.Movie,
                                    accent = TvColors.Violet,
                                    onClick = { viewModel.selectTab(TvNavTab.SHOWS) }
                                )
                            }
                            TvActionButton(
                                label = "Atualizar",
                                icon = Icons.Default.Refresh,
                                accent = TvColors.Emerald,
                                onClick = { viewModel.refreshAllData() }
                            )
                        }
                    }
                }
            }
        }

        // Shows com Capítulos em Destaque
        if (uiState.shows.isNotEmpty()) {
            item {
                SectionHeader(title = "Shows com Capítulos", accent = TvColors.Violet)
                Spacer(Modifier.height(10.dp))
                val featuredShows = remember(uiState.shows) { uiState.shows.take(12) }
                LazyRow(horizontalArrangement = Arrangement.spacedBy(16.dp)) {
                    itemsIndexed(featuredShows) { idx, show ->
                        VideoPosterCard(
                            video = show,
                            accent = TvColors.Violet,
                            isWatched = uiState.watchedVideoKeys.contains(show.watchedKey),
                            modifier = Modifier.width(270.dp),
                            onClick = { viewModel.openVideo(featuredShows, idx) }
                        )
                    }
                }
            }
        }

        // Clipes Recentes
        if (uiState.clips.isNotEmpty()) {
            item {
                SectionHeader(title = "Videoclipes", accent = TvColors.Rose)
                Spacer(Modifier.height(10.dp))
                val featuredClips = remember(uiState.clips) { uiState.clips.take(12) }
                LazyRow(horizontalArrangement = Arrangement.spacedBy(16.dp)) {
                    itemsIndexed(featuredClips) { idx, clip ->
                        VideoPosterCard(
                            video = clip,
                            accent = TvColors.Rose,
                            isWatched = uiState.watchedVideoKeys.contains(clip.watchedKey),
                            modifier = Modifier.width(250.dp),
                            onClick = { viewModel.openVideo(featuredClips, idx) }
                        )
                    }
                }
            }
        }

        // Artistas
        if (uiState.artists.isNotEmpty()) {
            item {
                SectionHeader(title = "Artistas", accent = TvColors.Cyan)
                Spacer(Modifier.height(10.dp))
                LazyRow(horizontalArrangement = Arrangement.spacedBy(14.dp)) {
                    items(uiState.artists.take(16)) { artist ->
                        ArtistSquareCard(
                            artist = artist,
                            modifier = Modifier.width(164.dp),
                            onClick = { viewModel.openArtist(artist.name) }
                        )
                    }
                }
            }
        }

        // Álbuns
        if (uiState.albums.isNotEmpty()) {
            item {
                SectionHeader(title = "Álbuns", accent = TvColors.Emerald)
                Spacer(Modifier.height(10.dp))
                LazyRow(horizontalArrangement = Arrangement.spacedBy(14.dp)) {
                    items(uiState.albums.take(16)) { album ->
                        AlbumSquareCard(
                            album = album,
                            modifier = Modifier.width(168.dp),
                            onClick = { viewModel.openAlbum(album.artist, album.name) }
                        )
                    }
                }
            }
        }

        // Últimas Músicas
        if (uiState.tracks.isNotEmpty()) {
            item {
                SectionHeader(title = "Músicas Recentes", accent = TvColors.Cyan)
            }
            val recentTracks = uiState.tracks.take(15)
            itemsIndexed(recentTracks) { idx, track ->
                TrackListRow(
                    index = idx,
                    track = track,
                    isPlaying = audioState.currentTrack?.id == track.id,
                    isFavorite = uiState.favoriteIds.contains(track.id),
                    onClick = { viewModel.playTracks(recentTracks, idx) },
                    onToggleFavorite = { viewModel.toggleFavorite(track.id) }
                )
            }
        }
    }
}

@Composable
private fun ArtistsTab(
    uiState: TvAppUiState,
    viewModel: MainViewModel
) {
    val filteredArtists = remember(uiState.artists, uiState.artistLetterFilter) {
        val letter = uiState.artistLetterFilter
        if (letter == null) uiState.artists
        else uiState.artists.filter { artist ->
            val first = normalizedFirstChar(artist.name)
            if (letter == "#") !first.isLetter() else first.uppercaseChar().toString() == letter
        }
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(horizontal = 28.dp, vertical = 20.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        PageHeader(
            title = "Artistas",
            subtitle = "${filteredArtists.size} de ${uiState.artists.size} artistas"
        )

        TvAlphabetBar(
            selectedLetter = uiState.artistLetterFilter,
            onSelectLetter = { viewModel.setArtistLetterFilter(it) },
            modifier = Modifier.fillMaxWidth()
        )

        if (filteredArtists.isEmpty()) {
            EmptyStateBox("Nenhum artista encontrado para o filtro selecionado.")
        } else {
            LazyVerticalGrid(
                columns = GridCells.Adaptive(minSize = 172.dp),
                horizontalArrangement = Arrangement.spacedBy(14.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp),
                contentPadding = PaddingValues(bottom = 24.dp),
                modifier = Modifier.weight(1f)
            ) {
                items(filteredArtists) { artist ->
                    ArtistSquareCard(
                        artist = artist,
                        onClick = { viewModel.openArtist(artist.name) }
                    )
                }
            }
        }
    }
}

@Composable
private fun ArtistDetailView(
    artist: ArtistGroup,
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    viewModel: MainViewModel
) {
    var showTop10Only by remember(artist.name) { mutableStateOf(false) }
    val displayedTracks = if (showTop10Only) artist.top10Tracks else artist.tracks

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(28.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        item {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(18.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                TvCoverImage(
                    url = artist.photoUrl,
                    contentDescription = artist.name,
                    fallbackIcon = Icons.Default.Person,
                    accent = TvColors.Cyan,
                    modifier = Modifier.size(136.dp)
                )
                Column(
                    modifier = Modifier.weight(1f),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    Text(
                        text = "ARTISTA",
                        color = TvColors.Cyan,
                        fontSize = 11.sp,
                        fontWeight = FontWeight.Black
                    )
                    Text(
                        text = artist.name,
                        color = TvColors.TextPrimary,
                        fontSize = 30.sp,
                        fontWeight = FontWeight.Black,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis
                    )
                    Text(
                        text = "${artist.albums.size} álbuns • ${artist.tracks.size} músicas",
                        color = TvColors.TextSecondary,
                        fontSize = 14.sp
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        TvActionButton(
                            label = "Voltar",
                            icon = Icons.Default.ArrowBack,
                            accent = TvColors.TextSecondary,
                            compact = true,
                            onClick = { viewModel.closeDetailView() }
                        )
                        TvActionButton(
                            label = "Tocar Tudo",
                            icon = Icons.Default.PlayArrow,
                            accent = TvColors.Cyan,
                            compact = true,
                            onClick = { viewModel.playTracks(artist.tracks, 0) }
                        )
                        TvActionButton(
                            label = "Top 10 Músicas",
                            icon = Icons.Default.Star,
                            accent = TvColors.Amber,
                            active = showTop10Only,
                            compact = true,
                            onClick = {
                                showTop10Only = !showTop10Only
                                if (showTop10Only && artist.top10Tracks.isNotEmpty()) {
                                    viewModel.playTracks(artist.top10Tracks, 0)
                                }
                            }
                        )
                        TvActionButton(
                            label = "Aleatório",
                            icon = Icons.Default.Shuffle,
                            accent = TvColors.Violet,
                            compact = true,
                            onClick = { viewModel.playShuffledTracks(artist.tracks, 20) }
                        )
                    }
                }
            }
        }

        if (artist.albums.isNotEmpty()) {
            item {
                SectionHeader(title = "Álbuns de ${artist.name}", accent = TvColors.Emerald)
                Spacer(Modifier.height(10.dp))
                LazyRow(horizontalArrangement = Arrangement.spacedBy(14.dp)) {
                    items(artist.albums) { album ->
                        AlbumSquareCard(
                            album = album,
                            modifier = Modifier.width(166.dp),
                            onClick = { viewModel.openAlbum(album.artist, album.name) }
                        )
                    }
                }
            }
        }

        item {
            SectionHeader(
                title = if (showTop10Only) "Top 10 Músicas de ${artist.name}" else "Todas as Músicas (${artist.tracks.size})",
                accent = if (showTop10Only) TvColors.Amber else TvColors.Cyan
            )
        }

        itemsIndexed(displayedTracks) { idx, track ->
            TrackListRow(
                index = idx,
                track = track,
                isPlaying = audioState.currentTrack?.id == track.id,
                isFavorite = uiState.favoriteIds.contains(track.id),
                onClick = { viewModel.playTracks(displayedTracks, idx) },
                onToggleFavorite = { viewModel.toggleFavorite(track.id) }
            )
        }
    }
}

@Composable
private fun AlbumsTab(
    uiState: TvAppUiState,
    viewModel: MainViewModel
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(horizontal = 28.dp, vertical = 20.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        PageHeader(title = "Álbuns", subtitle = "${uiState.albums.size} álbuns na biblioteca")
        if (uiState.albums.isEmpty()) {
            EmptyStateBox("Nenhum álbum encontrado.")
        } else {
            LazyVerticalGrid(
                columns = GridCells.Adaptive(minSize = 176.dp),
                horizontalArrangement = Arrangement.spacedBy(14.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp),
                contentPadding = PaddingValues(bottom = 24.dp),
                modifier = Modifier.weight(1f)
            ) {
                items(uiState.albums) { album ->
                    AlbumSquareCard(
                        album = album,
                        onClick = { viewModel.openAlbum(album.artist, album.name) }
                    )
                }
            }
        }
    }
}

@Composable
private fun AlbumDetailView(
    album: AlbumGroup,
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    viewModel: MainViewModel
) {
    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(28.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        item {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(20.dp),
                modifier = Modifier.padding(bottom = 8.dp)
            ) {
                TvCoverImage(
                    url = album.coverUrl,
                    contentDescription = album.name,
                    fallbackIcon = Icons.Default.Album,
                    accent = TvColors.Emerald,
                    modifier = Modifier.size(144.dp)
                )
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text("ÁLBUM", color = TvColors.Emerald, fontSize = 11.sp, fontWeight = FontWeight.Black)
                    Text(
                        text = album.name,
                        color = TvColors.TextPrimary,
                        fontSize = 28.sp,
                        fontWeight = FontWeight.Black,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis
                    )
                    Text(
                        text = buildString {
                            append(album.artist)
                            if (album.year.isNotBlank()) append(" • ${album.year}")
                            append(" • ${album.tracks.size} faixas")
                        },
                        color = TvColors.TextSecondary,
                        fontSize = 14.sp
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        TvActionButton(
                            label = "Voltar",
                            icon = Icons.Default.ArrowBack,
                            accent = TvColors.TextSecondary,
                            compact = true,
                            onClick = { viewModel.closeDetailView() }
                        )
                        TvActionButton(
                            label = "Tocar Álbum",
                            icon = Icons.Default.PlayArrow,
                            accent = TvColors.Emerald,
                            compact = true,
                            onClick = { viewModel.playTracks(album.tracks, 0) }
                        )
                        TvActionButton(
                            label = "Aleatório",
                            icon = Icons.Default.Shuffle,
                            accent = TvColors.Cyan,
                            compact = true,
                            onClick = { viewModel.playShuffledTracks(album.tracks, 20) }
                        )
                    }
                }
            }
        }

        itemsIndexed(album.tracks) { idx, track ->
            TrackListRow(
                index = idx,
                track = track,
                isPlaying = audioState.currentTrack?.id == track.id,
                isFavorite = uiState.favoriteIds.contains(track.id),
                onClick = { viewModel.playTracks(album.tracks, idx) },
                onToggleFavorite = { viewModel.toggleFavorite(track.id) }
            )
        }
    }
}

@Composable
private fun TracksTab(
    title: String,
    subtitle: String,
    tracks: List<Track>,
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    viewModel: MainViewModel
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(horizontal = 28.dp, vertical = 20.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            PageHeader(title = title, subtitle = subtitle)
            if (tracks.isNotEmpty()) {
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    TvActionButton(
                        label = "Tocar Tudo",
                        icon = Icons.Default.PlayArrow,
                        accent = TvColors.Cyan,
                        compact = true,
                        onClick = { viewModel.playTracks(tracks, 0) }
                    )
                    TvActionButton(
                        label = "Aleatório",
                        icon = Icons.Default.Shuffle,
                        accent = TvColors.Violet,
                        compact = true,
                        onClick = { viewModel.playShuffledTracks(tracks, 20) }
                    )
                }
            }
        }

        if (tracks.isEmpty()) {
            EmptyStateBox("Nenhuma música disponível nesta lista.")
        } else {
            LazyColumn(
                modifier = Modifier.weight(1f),
                verticalArrangement = Arrangement.spacedBy(8.dp),
                contentPadding = PaddingValues(bottom = 24.dp)
            ) {
                itemsIndexed(tracks) { idx, track ->
                    TrackListRow(
                        index = idx,
                        track = track,
                        isPlaying = audioState.currentTrack?.id == track.id,
                        isFavorite = uiState.favoriteIds.contains(track.id),
                        onClick = { viewModel.playTracks(tracks, idx) },
                        onToggleFavorite = { viewModel.toggleFavorite(track.id) }
                    )
                }
            }
        }
    }
}

@Composable
private fun PlaylistsTab(
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    viewModel: MainViewModel
) {
    val selected = uiState.playlists.firstOrNull { it.id == uiState.selectedPlaylistId }
    if (selected != null) {
        val tracksById = remember(uiState.tracks) { uiState.tracks.associateBy { it.id } }
        val playlistTracks = remember(selected, tracksById) {
            selected.trackIds.mapNotNull { tracksById[it] }
        }
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(horizontal = 28.dp, vertical = 20.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp)
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                TvActionButton(
                    label = "Voltar",
                    icon = Icons.Default.ArrowBack,
                    accent = TvColors.TextSecondary,
                    compact = true,
                    onClick = { viewModel.selectPlaylist(null) }
                )
                PageHeader(
                    title = selected.name,
                    subtitle = "${playlistTracks.size} faixas • Playlist de ${selected.username.ifBlank { "usuário" }}"
                )
                Spacer(Modifier.weight(1f))
                if (playlistTracks.isNotEmpty()) {
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        TvActionButton(
                            label = "Tocar Playlist",
                            icon = Icons.Default.PlayArrow,
                            accent = TvColors.Cyan,
                            compact = true,
                            onClick = { viewModel.playTracks(playlistTracks, 0) }
                        )
                        TvActionButton(
                            label = "Aleatório",
                            icon = Icons.Default.Shuffle,
                            accent = TvColors.Violet,
                            compact = true,
                            onClick = { viewModel.playShuffledTracks(playlistTracks, 20) }
                        )
                    }
                }
            }
            if (playlistTracks.isEmpty()) {
                EmptyStateBox("Esta playlist está vazia.")
            } else {
                LazyColumn(
                    modifier = Modifier.weight(1f),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    itemsIndexed(playlistTracks) { idx, track ->
                        TrackListRow(
                            index = idx,
                            track = track,
                            isPlaying = audioState.currentTrack?.id == track.id,
                            isFavorite = uiState.favoriteIds.contains(track.id),
                            onClick = { viewModel.playTracks(playlistTracks, idx) },
                            onToggleFavorite = { viewModel.toggleFavorite(track.id) }
                        )
                    }
                }
            }
        }
        return
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(horizontal = 28.dp, vertical = 20.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        PageHeader(title = "Playlists", subtitle = "${uiState.playlists.size} playlists disponíveis")
        if (uiState.playlists.isEmpty()) {
            EmptyStateBox("Nenhuma playlist cadastrada para esta conta.")
        } else {
            LazyVerticalGrid(
                columns = GridCells.Adaptive(minSize = 220.dp),
                horizontalArrangement = Arrangement.spacedBy(14.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp),
                modifier = Modifier.weight(1f)
            ) {
                items(uiState.playlists) { playlist: Playlist ->
                    TvFocusableCard(
                        onClick = { viewModel.selectPlaylist(playlist.id) },
                        focusColor = TvColors.Cyan,
                        modifier = Modifier.height(110.dp)
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxSize()
                                .padding(16.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(14.dp)
                        ) {
                            Box(
                                modifier = Modifier
                                    .size(54.dp)
                                    .clip(RoundedCornerShape(12.dp))
                                    .background(TvColors.Cyan.copy(alpha = 0.16f)),
                                contentAlignment = Alignment.Center
                            ) {
                                Icon(Icons.Default.QueueMusic, contentDescription = null, tint = TvColors.Cyan, modifier = Modifier.size(28.dp))
                            }
                            Column(modifier = Modifier.weight(1f)) {
                                Text(
                                    text = playlist.name,
                                    color = TvColors.TextPrimary,
                                    fontSize = 15.sp,
                                    fontWeight = FontWeight.Bold,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis
                                )
                                Text(
                                    text = "${playlist.trackIds.size} músicas",
                                    color = TvColors.TextSecondary,
                                    fontSize = 12.sp
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun VideosTab(
    title: String,
    subtitle: String,
    videos: List<VideoItem>,
    watchedVideoKeys: Set<String>,
    accent: Color,
    selectedArtist: String?,
    onSelectArtist: (String?) -> Unit,
    onPlayVideo: (List<VideoItem>, Int) -> Unit
) {
    val artists = remember(videos) {
        videos.map { it.artist }.filter { it.isNotBlank() }.distinct().sortedBy { it.lowercase() }
    }
    val filteredVideos = remember(videos, selectedArtist) {
        if (selectedArtist == null) videos
        else videos.filter { it.artist.equals(selectedArtist, ignoreCase = true) }
    }
    val watchedCount = remember(filteredVideos, watchedVideoKeys) {
        filteredVideos.count { watchedVideoKeys.contains(it.watchedKey) }
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(horizontal = 28.dp, vertical = 20.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        val watchedSummary = if (watchedCount > 0) " • $watchedCount visto(s)" else ""
        PageHeader(
            title = title,
            subtitle = "${filteredVideos.size} vídeos$watchedSummary • $subtitle"
        )

        if (artists.size > 1) {
            LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                item {
                    TvActionButton(
                        label = "Todos (${videos.size})",
                        accent = accent,
                        active = selectedArtist == null,
                        compact = true,
                        onClick = { onSelectArtist(null) }
                    )
                }
                items(artists) { artistName ->
                    TvActionButton(
                        label = artistName,
                        accent = accent,
                        active = selectedArtist.equals(artistName, ignoreCase = true),
                        compact = true,
                        onClick = { onSelectArtist(artistName) }
                    )
                }
            }
        }

        if (filteredVideos.isEmpty()) {
            EmptyStateBox("Nenhum vídeo encontrado. Verifique se o módulo Vídeos está ativado no servidor PHP.")
        } else {
            LazyVerticalGrid(
                columns = GridCells.Adaptive(minSize = 270.dp),
                horizontalArrangement = Arrangement.spacedBy(16.dp),
                verticalArrangement = Arrangement.spacedBy(16.dp),
                contentPadding = PaddingValues(bottom = 24.dp),
                modifier = Modifier.weight(1f)
            ) {
                itemsIndexed(filteredVideos) { idx, item ->
                    VideoPosterCard(
                        video = item,
                        accent = accent,
                        isWatched = watchedVideoKeys.contains(item.watchedKey),
                        onClick = { onPlayVideo(filteredVideos, idx) }
                    )
                }
            }
        }
    }
}

@Composable
private fun RadiosTab(
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    viewModel: MainViewModel
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(horizontal = 28.dp, vertical = 20.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        PageHeader(title = "Rádios Online", subtitle = "${uiState.radios.size} estações ao vivo")
        if (uiState.radios.isEmpty()) {
            EmptyStateBox("Nenhuma rádio cadastrada no servidor.")
        } else {
            LazyVerticalGrid(
                columns = GridCells.Adaptive(minSize = 240.dp),
                horizontalArrangement = Arrangement.spacedBy(14.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp),
                modifier = Modifier.weight(1f)
            ) {
                items(uiState.radios) { radio: RadioStation ->
                    val isCurrent = audioState.activeRadio?.id == radio.id
                    TvFocusableCard(
                        onClick = { viewModel.playRadio(radio) },
                        focusColor = TvColors.Emerald,
                        containerColor = if (isCurrent) TvColors.Emerald.copy(alpha = 0.16f) else TvColors.Surface,
                        modifier = Modifier.height(104.dp)
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxSize()
                                .padding(16.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(14.dp)
                        ) {
                            Box(
                                modifier = Modifier
                                    .size(48.dp)
                                    .clip(CircleShape)
                                    .background(TvColors.Emerald.copy(alpha = 0.2f)),
                                contentAlignment = Alignment.Center
                            ) {
                                Icon(
                                    imageVector = if (isCurrent) Icons.Default.GraphicEq else Icons.Default.Radio,
                                    contentDescription = null,
                                    tint = TvColors.Emerald,
                                    modifier = Modifier.size(26.dp)
                                )
                            }
                            Column(modifier = Modifier.weight(1f)) {
                                Text(
                                    text = radio.name,
                                    color = TvColors.TextPrimary,
                                    fontSize = 15.sp,
                                    fontWeight = FontWeight.Bold,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis
                                )
                                Text(
                                    text = if (isCurrent) "AO VIVO • TOCANDO AGORA" else "Streaming ao vivo",
                                    color = if (isCurrent) TvColors.Emerald else TvColors.TextSecondary,
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.SemiBold
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun PodcastsTab(
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    viewModel: MainViewModel
) {
    val selected = uiState.podcasts.firstOrNull { it.name == uiState.selectedPodcastName }
    if (selected != null) {
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(horizontal = 28.dp, vertical = 20.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp)
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                TvActionButton(
                    label = "Voltar",
                    icon = Icons.Default.ArrowBack,
                    accent = TvColors.TextSecondary,
                    compact = true,
                    onClick = { viewModel.selectPodcast(null) }
                )
                PageHeader(
                    title = selected.name,
                    subtitle = "${selected.artist} • ${selected.episodes.size} episódios"
                )
            }
            LazyColumn(
                modifier = Modifier.weight(1f),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                itemsIndexed(selected.episodes) { idx, ep ->
                    TrackListRow(
                        index = idx,
                        track = ep,
                        isPlaying = audioState.currentTrack?.id == ep.id,
                        isFavorite = uiState.favoriteIds.contains(ep.id),
                        onClick = { viewModel.playTracks(selected.episodes, idx) },
                        onToggleFavorite = { viewModel.toggleFavorite(ep.id) }
                    )
                }
            }
        }
        return
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(horizontal = 28.dp, vertical = 20.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        PageHeader(title = "Podcasts", subtitle = "${uiState.podcasts.size} programas disponíveis")
        if (uiState.podcasts.isEmpty()) {
            EmptyStateBox("Nenhum podcast encontrado no servidor.")
        } else {
            LazyVerticalGrid(
                columns = GridCells.Adaptive(minSize = 190.dp),
                horizontalArrangement = Arrangement.spacedBy(14.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp),
                modifier = Modifier.weight(1f)
            ) {
                items(uiState.podcasts) { pod: PodcastShow ->
                    TvFocusableCard(
                        onClick = { viewModel.selectPodcast(pod.name) },
                        focusColor = TvColors.Amber
                    ) {
                        Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            TvCoverImage(
                                url = pod.coverUrl,
                                contentDescription = pod.name,
                                fallbackIcon = Icons.Default.Podcasts,
                                accent = TvColors.Amber,
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .aspectRatio(1f)
                            )
                            Text(
                                text = pod.name,
                                color = TvColors.TextPrimary,
                                fontSize = 14.sp,
                                fontWeight = FontWeight.Bold,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                            Text(
                                text = "${pod.episodes.size} episódios",
                                color = TvColors.TextSecondary,
                                fontSize = 12.sp
                            )
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun SearchTab(
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    viewModel: MainViewModel
) {
    val q = uiState.searchQuery.trim().lowercase()
    val matchedTracks = remember(uiState.tracks, q) {
        if (q.isBlank()) emptyList()
        else uiState.tracks.filter {
            it.title.lowercase().contains(q) || it.artist.lowercase().contains(q) || it.album.lowercase().contains(q)
        }.take(30)
    }
    val matchedArtists = remember(uiState.artists, q) {
        if (q.isBlank()) emptyList()
        else uiState.artists.filter { it.name.lowercase().contains(q) }.take(12)
    }
    val matchedVideos = remember(uiState.shows, uiState.clips, q) {
        if (q.isBlank()) emptyList()
        else (uiState.shows + uiState.clips).filter {
            it.title.lowercase().contains(q) || it.artist.lowercase().contains(q)
        }.take(16)
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(horizontal = 28.dp, vertical = 20.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        PageHeader(title = "Busca Global", subtitle = "Pesquise músicas, artistas, álbuns, shows e clipes")

        OutlinedTextField(
            value = uiState.searchQuery,
            onValueChange = { viewModel.setSearchQuery(it) },
            singleLine = true,
            label = { Text("Digite o nome da música, artista ou show...") },
            leadingIcon = { Icon(Icons.Default.Search, contentDescription = null, tint = TvColors.Cyan) },
            colors = tvTextFieldColors(),
            modifier = Modifier.fillMaxWidth()
        )

        if (q.isBlank()) {
            EmptyStateBox("Digite acima para buscar em todo o catálogo de músicas e vídeos.")
        } else if (matchedTracks.isEmpty() && matchedArtists.isEmpty() && matchedVideos.isEmpty()) {
            EmptyStateBox("Nenhum resultado encontrado para \"${uiState.searchQuery}\".")
        } else {
            LazyColumn(
                modifier = Modifier.weight(1f),
                verticalArrangement = Arrangement.spacedBy(16.dp),
                contentPadding = PaddingValues(bottom = 24.dp)
            ) {
                if (matchedVideos.isNotEmpty()) {
                    item {
                        SectionHeader("Shows & Clipes (${matchedVideos.size})", TvColors.Violet)
                        Spacer(Modifier.height(8.dp))
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(14.dp)) {
                            itemsIndexed(matchedVideos) { idx, vid ->
                                VideoPosterCard(
                                    video = vid,
                                    accent = if (vid.type == "shows") TvColors.Violet else TvColors.Rose,
                                    isWatched = uiState.watchedVideoKeys.contains(vid.watchedKey),
                                    modifier = Modifier.width(250.dp),
                                    onClick = { viewModel.openVideo(matchedVideos, idx) }
                                )
                            }
                        }
                    }
                }

                if (matchedArtists.isNotEmpty()) {
                    item {
                        SectionHeader("Artistas (${matchedArtists.size})", TvColors.Cyan)
                        Spacer(Modifier.height(8.dp))
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                            items(matchedArtists) { artist ->
                                ArtistSquareCard(
                                    artist = artist,
                                    modifier = Modifier.width(156.dp),
                                    onClick = { viewModel.openArtist(artist.name) }
                                )
                            }
                        }
                    }
                }

                if (matchedTracks.isNotEmpty()) {
                    item {
                        SectionHeader("Músicas (${matchedTracks.size})", TvColors.Emerald)
                    }
                    itemsIndexed(matchedTracks) { idx, track ->
                        TrackListRow(
                            index = idx,
                            track = track,
                            isPlaying = audioState.currentTrack?.id == track.id,
                            isFavorite = uiState.favoriteIds.contains(track.id),
                            onClick = { viewModel.playTracks(matchedTracks, idx) },
                            onToggleFavorite = { viewModel.toggleFavorite(track.id) }
                        )
                    }
                }
            }
        }
    }
}

private enum class TvSettingsSection(val label: String) {
    THEMES("Temas"),
    SCREENSAVER("Proteção de Tela"),
    SERVER("Servidor & Menu"),
    UPDATE("Atualização & Atalhos")
}

@Composable
private fun SettingsTab(
    uiState: TvAppUiState,
    viewModel: MainViewModel
) {
    var activeSection by remember { mutableStateOf(TvSettingsSection.THEMES) }
    val activeUserLabel = uiState.user?.username?.ifBlank { "visitante" } ?: "visitante"
    val upd = uiState.updateInfo

    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(horizontal = 24.dp, vertical = 16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        // Cabeçalho compacto + barra de botões para caber cada painel em uma única tela da TV
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column {
                Text(
                    text = "Configurações",
                    color = TvColors.TextPrimary,
                    fontSize = 24.sp,
                    fontWeight = FontWeight.Black
                )
                Text(
                    text = "Preferências salvas para o perfil: $activeUserLabel",
                    color = TvColors.TextSecondary,
                    fontSize = 12.sp
                )
            }
            Text(
                text = "PHPlayer TV v${uiState.appVersion}",
                color = TvColors.Cyan,
                fontSize = 12.sp,
                fontWeight = FontWeight.Bold,
                fontFamily = FontFamily.Monospace
            )
        }

        // Botões dedicados de acesso rápido: Temas, Proteção de Tela, Servidor & Menu, Atualização
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            TvActionButton(
                label = "Temas (${uiState.appTheme.label})",
                icon = Icons.Default.Palette,
                accent = TvColors.Cyan,
                active = activeSection == TvSettingsSection.THEMES,
                compact = true,
                modifier = Modifier
                    .weight(1f)
                    .height(42.dp),
                onClick = { activeSection = TvSettingsSection.THEMES }
            )
            TvActionButton(
                label = if (uiState.screensaverTimeoutMinutes <= 0) "Proteção: OFF" else "Proteção (${uiState.screensaverTimeoutMinutes}m)",
                icon = Icons.Default.Tv,
                accent = TvColors.Violet,
                active = activeSection == TvSettingsSection.SCREENSAVER,
                compact = true,
                modifier = Modifier
                    .weight(1f)
                    .height(42.dp),
                onClick = { activeSection = TvSettingsSection.SCREENSAVER }
            )
            TvActionButton(
                label = "Servidor & Menu",
                icon = Icons.Default.Settings,
                accent = TvColors.Emerald,
                active = activeSection == TvSettingsSection.SERVER,
                compact = true,
                modifier = Modifier
                    .weight(1f)
                    .height(42.dp),
                onClick = { activeSection = TvSettingsSection.SERVER }
            )
            TvActionButton(
                label = if (upd?.hasUpdate == true) "Atualizar (v${upd.latestVersion})" else "Atualização",
                icon = Icons.Default.Download,
                accent = if (upd?.hasUpdate == true) TvColors.Emerald else TvColors.Amber,
                active = activeSection == TvSettingsSection.UPDATE || upd?.hasUpdate == true,
                compact = true,
                modifier = Modifier
                    .weight(1f)
                    .height(42.dp),
                onClick = { activeSection = TvSettingsSection.UPDATE }
            )
        }

        when (activeSection) {
            TvSettingsSection.THEMES -> {
                // Todos os 6 temas em grade 3x2 — cabe 100% em uma única tela sem rolagem
                Surface(
                    color = TvColors.Surface,
                    border = BorderStroke(1.dp, TvColors.CardBorder),
                    shape = RoundedCornerShape(16.dp),
                    modifier = Modifier
                        .fillMaxWidth()
                        .weight(1f)
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxSize()
                            .padding(18.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp)
                    ) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Text(
                                text = "TEMAS DO PLAYER DE TV • PERFIL ${activeUserLabel.uppercase()}",
                                color = TvColors.Cyan,
                                fontSize = 11.sp,
                                fontWeight = FontWeight.Black
                            )
                            Text(
                                text = "Ativo: ${uiState.appTheme.label}",
                                color = TvColors.TextSecondary,
                                fontSize = 12.sp,
                                fontWeight = FontWeight.Bold
                            )
                        }

                        val themeRows = remember { TvAppTheme.entries.chunked(3) }
                        Column(
                            modifier = Modifier
                                .fillMaxWidth()
                                .weight(1f),
                            verticalArrangement = Arrangement.spacedBy(10.dp)
                        ) {
                            themeRows.forEach { rowThemes ->
                                Row(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .weight(1f),
                                    horizontalArrangement = Arrangement.spacedBy(12.dp)
                                ) {
                                    rowThemes.forEach { theme ->
                                        val isSelected = uiState.appTheme == theme
                                        TvFocusableCard(
                                            onClick = { viewModel.setAppTheme(theme) },
                                            focusColor = theme.primaryAccent,
                                            containerColor = theme.surfaceElevated,
                                            cornerRadius = 14.dp,
                                            scaleOnFocus = 1.03f,
                                            modifier = Modifier
                                                .weight(1f)
                                                .fillMaxHeight()
                                        ) {
                                            Column(
                                                modifier = Modifier
                                                    .fillMaxSize()
                                                    .padding(14.dp),
                                                verticalArrangement = Arrangement.SpaceBetween
                                            ) {
                                                Row(
                                                    verticalAlignment = Alignment.CenterVertically,
                                                    horizontalArrangement = Arrangement.spacedBy(6.dp),
                                                    modifier = Modifier.fillMaxWidth()
                                                ) {
                                                    Box(
                                                        modifier = Modifier
                                                            .size(18.dp)
                                                            .clip(CircleShape)
                                                            .background(theme.primaryAccent)
                                                    )
                                                    Box(
                                                        modifier = Modifier
                                                            .size(15.dp)
                                                            .clip(CircleShape)
                                                            .background(theme.secondaryAccent)
                                                    )
                                                    Box(
                                                        modifier = Modifier
                                                            .size(13.dp)
                                                            .clip(CircleShape)
                                                            .background(theme.tertiaryAccent)
                                                    )
                                                    Spacer(Modifier.weight(1f))
                                                    if (isSelected) {
                                                        Icon(
                                                            imageVector = Icons.Default.CheckCircle,
                                                            contentDescription = "Tema ativo",
                                                            tint = theme.primaryAccent,
                                                            modifier = Modifier.size(18.dp)
                                                        )
                                                    }
                                                }
                                                Column(verticalArrangement = Arrangement.spacedBy(3.dp)) {
                                                    Text(
                                                        text = theme.label,
                                                        color = theme.textPrimary,
                                                        fontSize = 15.sp,
                                                        fontWeight = FontWeight.Black,
                                                        maxLines = 1,
                                                        overflow = TextOverflow.Ellipsis
                                                    )
                                                    Text(
                                                        text = theme.description,
                                                        color = theme.textSecondary,
                                                        fontSize = 11.sp,
                                                        maxLines = 2,
                                                        overflow = TextOverflow.Ellipsis
                                                    )
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            TvSettingsSection.SCREENSAVER -> {
                // Todas as opções de Proteção de Tela (tempos + 4 estilos + testar) cabem em 1 única tela
                Surface(
                    color = TvColors.Surface,
                    border = BorderStroke(1.dp, TvColors.CardBorder),
                    shape = RoundedCornerShape(16.dp),
                    modifier = Modifier
                        .fillMaxWidth()
                        .weight(1f)
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxSize()
                            .padding(18.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp)
                    ) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Column(modifier = Modifier.weight(1f)) {
                                Text(
                                    text = "PROTEÇÃO DE TELA (ANTI BURN-IN) • PERFIL ${activeUserLabel.uppercase()}",
                                    color = TvColors.Violet,
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Black
                                )
                                Text(
                                    text = "Exibe artista e música após o tempo sem uso. Nunca aparece durante Shows ou Clipes.",
                                    color = TvColors.TextSecondary,
                                    fontSize = 12.sp,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis
                                )
                            }
                            Spacer(Modifier.width(12.dp))
                            TvActionButton(
                                label = "Testar Agora",
                                icon = Icons.Default.Tv,
                                accent = TvColors.Violet,
                                compact = true,
                                modifier = Modifier.height(38.dp),
                                onClick = { viewModel.activateScreensaver(force = true) }
                            )
                        }

                        Text(
                            text = "TEMPO DE INATIVIDADE",
                            color = TvColors.TextMuted,
                            fontSize = 10.sp,
                            fontWeight = FontWeight.Black
                        )
                        val timeoutOptions = remember {
                            listOf(
                                0 to "Desativada",
                                1 to "1 min",
                                2 to "2 min",
                                5 to "5 min",
                                10 to "10 min",
                                15 to "15 min"
                            )
                        }
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            timeoutOptions.forEach { (minutes, label) ->
                                val active = uiState.screensaverTimeoutMinutes == minutes
                                TvActionButton(
                                    label = label,
                                    icon = if (active) Icons.Default.Check else Icons.Default.Visibility,
                                    accent = if (minutes == 0) TvColors.Rose else TvColors.Cyan,
                                    active = active,
                                    compact = true,
                                    modifier = Modifier
                                        .weight(1f)
                                        .height(38.dp),
                                    onClick = { viewModel.setScreensaverTimeout(minutes) }
                                )
                            }
                        }

                        Text(
                            text = "ESTILO DA PROTEÇÃO DE TELA",
                            color = TvColors.TextMuted,
                            fontSize = 10.sp,
                            fontWeight = FontWeight.Black
                        )
                        val styleRows = remember { TvScreensaverStyle.entries.chunked(2) }
                        Column(
                            modifier = Modifier
                                .fillMaxWidth()
                                .weight(1f),
                            verticalArrangement = Arrangement.spacedBy(10.dp)
                        ) {
                            styleRows.forEach { rowStyles ->
                                Row(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .weight(1f),
                                    horizontalArrangement = Arrangement.spacedBy(12.dp)
                                ) {
                                    rowStyles.forEach { style ->
                                        val isSelected = uiState.screensaverStyle == style
                                        TvFocusableCard(
                                            onClick = { viewModel.setScreensaverStyle(style) },
                                            focusColor = TvColors.Violet,
                                            containerColor = if (isSelected) TvColors.Violet.copy(alpha = 0.22f) else TvColors.SurfaceElevated,
                                            cornerRadius = 12.dp,
                                            scaleOnFocus = 1.02f,
                                            modifier = Modifier
                                                .weight(1f)
                                                .fillMaxHeight()
                                        ) {
                                            Column(
                                                modifier = Modifier
                                                    .fillMaxSize()
                                                    .padding(horizontal = 14.dp, vertical = 10.dp),
                                                verticalArrangement = Arrangement.Center
                                            ) {
                                                Row(
                                                    verticalAlignment = Alignment.CenterVertically,
                                                    horizontalArrangement = Arrangement.SpaceBetween,
                                                    modifier = Modifier.fillMaxWidth()
                                                ) {
                                                    Text(
                                                        text = style.label,
                                                        color = if (isSelected) TvColors.Cyan else TvColors.TextPrimary,
                                                        fontSize = 14.sp,
                                                        fontWeight = FontWeight.Black,
                                                        maxLines = 1,
                                                        overflow = TextOverflow.Ellipsis
                                                    )
                                                    if (isSelected) {
                                                        Icon(
                                                            imageVector = Icons.Default.CheckCircle,
                                                            contentDescription = "Selecionado",
                                                            tint = TvColors.Cyan,
                                                            modifier = Modifier.size(17.dp)
                                                        )
                                                    }
                                                }
                                                Spacer(Modifier.height(4.dp))
                                                Text(
                                                    text = style.description,
                                                    color = TvColors.TextSecondary,
                                                    fontSize = 11.sp,
                                                    maxLines = 2,
                                                    overflow = TextOverflow.Ellipsis
                                                )
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            TvSettingsSection.SERVER -> {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .weight(1f)
                        .verticalScroll(rememberScrollState()),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Surface(
                        color = TvColors.Surface,
                        border = BorderStroke(1.dp, TvColors.CardBorder),
                        shape = RoundedCornerShape(16.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(
                            modifier = Modifier.padding(18.dp),
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            Text("MENU LATERAL ESQUERDO", color = TvColors.Cyan, fontSize = 11.sp, fontWeight = FontWeight.Black)
                            Text(
                                text = if (uiState.sidebarAlwaysCollapsed) {
                                    "Modo compacto ativo: o menu à esquerda fica sempre recolhido exibindo somente os ícones."
                                } else {
                                    "Menu expansível: você pode recolher ou expandir manualmente pelo botão no topo do menu esquerdo."
                                },
                                color = TvColors.TextSecondary,
                                fontSize = 13.sp
                            )
                            TvActionButton(
                                label = if (uiState.sidebarAlwaysCollapsed) "Sempre recolhido (Ícones): ATIVADO" else "Sempre recolhido (Ícones): DESATIVADO",
                                icon = if (uiState.sidebarAlwaysCollapsed) Icons.Default.ChevronRight else Icons.Default.ChevronLeft,
                                accent = TvColors.Cyan,
                                active = uiState.sidebarAlwaysCollapsed,
                                compact = true,
                                modifier = Modifier.height(42.dp),
                                onClick = { viewModel.setSidebarAlwaysCollapsed(!uiState.sidebarAlwaysCollapsed) }
                            )
                        }
                    }

                    Surface(
                        color = TvColors.Surface,
                        border = BorderStroke(1.dp, TvColors.CardBorder),
                        shape = RoundedCornerShape(16.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(
                            modifier = Modifier.padding(18.dp),
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            Text("SERVIDOR CONECTADO", color = TvColors.Cyan, fontSize = 11.sp, fontWeight = FontWeight.Black)
                            Text(uiState.serverUrl, color = TvColors.TextPrimary, fontSize = 15.sp, fontFamily = FontFamily.Monospace)
                            Text(
                                text = "Usuário: ${uiState.user?.username ?: "visitante"} (${uiState.user?.role ?: "ouvinte"}) • API v${uiState.pingResult?.version ?: "2.2.8"}",
                                color = TvColors.TextSecondary,
                                fontSize = 13.sp
                            )
                            Text(
                                text = "Biblioteca: ${uiState.tracks.size} músicas • ${uiState.artists.size} artistas • ${uiState.albums.size} álbuns • ${uiState.shows.size} shows • ${uiState.clips.size} clipes",
                                color = TvColors.TextSecondary,
                                fontSize = 13.sp
                            )
                            Spacer(Modifier.height(4.dp))
                            Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                                TvActionButton(
                                    label = "Recarregar Biblioteca",
                                    icon = Icons.Default.Refresh,
                                    accent = TvColors.Cyan,
                                    compact = true,
                                    modifier = Modifier.height(42.dp),
                                    onClick = { viewModel.refreshAllData() }
                                )
                                if (uiState.savedProfiles.isNotEmpty()) {
                                    TvActionButton(
                                        label = "Trocar Perfil",
                                        icon = Icons.Default.Person,
                                        accent = TvColors.Emerald,
                                        compact = true,
                                        modifier = Modifier.height(42.dp),
                                        onClick = { viewModel.switchProfile() }
                                    )
                                }
                                TvActionButton(
                                    label = "Adicionar Conta / Servidor",
                                    icon = Icons.Default.Logout,
                                    accent = TvColors.Rose,
                                    compact = true,
                                    modifier = Modifier.height(42.dp),
                                    onClick = { viewModel.logout() }
                                )
                            }
                        }
                    }
                }
            }

            TvSettingsSection.UPDATE -> {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .weight(1f)
                        .verticalScroll(rememberScrollState()),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Surface(
                        color = TvColors.Surface,
                        border = BorderStroke(
                            width = if (upd?.hasUpdate == true) 1.5.dp else 1.dp,
                            color = if (upd?.hasUpdate == true) TvColors.Emerald.copy(alpha = 0.7f) else TvColors.CardBorder
                        ),
                        shape = RoundedCornerShape(16.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(
                            modifier = Modifier.padding(18.dp),
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            Text("ATUALIZAÇÃO DO APLICATIVO (GITHUB)", color = TvColors.Emerald, fontSize = 11.sp, fontWeight = FontWeight.Black)
                            Text(
                                text = buildString {
                                    append("Instalado: v${uiState.appVersion}")
                                    if (upd != null && upd.currentVersionCode > 0L) append(" (build ${upd.currentVersionCode})")
                                    if (upd != null) {
                                        append("  •  GitHub: v${upd.latestVersion}")
                                        if (upd.latestVersionCode > 0L) append(" (build ${upd.latestVersionCode})")
                                        if (upd.hasUpdate) append(" — Nova versão!") else append(" — Atualizado")
                                    }
                                },
                                color = TvColors.TextPrimary,
                                fontSize = 14.sp,
                                fontWeight = FontWeight.Bold
                            )
                            Text(
                                text = "Origem oficial: github.com/leirson/phplayer (PackageInstaller — substitui arquivos mantendo dados)",
                                color = TvColors.TextMuted,
                                fontSize = 11.sp,
                                fontFamily = FontFamily.Monospace
                            )
                            if (!upd?.changelog.isNullOrBlank()) {
                                Text(
                                    text = "Novidades: ${upd?.changelog}",
                                    color = TvColors.TextSecondary,
                                    fontSize = 12.sp
                                )
                            }
                            if (!uiState.updateStatusMsg.isNullOrBlank()) {
                                Text(
                                    text = uiState.updateStatusMsg,
                                    color = if (upd?.hasUpdate == true || uiState.isDownloadingUpdate) TvColors.Emerald else TvColors.Cyan,
                                    fontSize = 13.sp,
                                    fontWeight = FontWeight.SemiBold
                                )
                            }
                            if (uiState.isDownloadingUpdate) {
                                LinearProgressIndicator(
                                    progress = { (uiState.updateProgress / 100f).coerceIn(0f, 1f) },
                                    color = TvColors.Emerald,
                                    trackColor = TvColors.CardBorder,
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .height(8.dp)
                                        .clip(RoundedCornerShape(4.dp))
                                )
                            }
                            Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                                TvActionButton(
                                    label = if (uiState.isCheckingUpdate) "Verificando..." else "Verificar Atualização",
                                    icon = Icons.Default.Refresh,
                                    accent = TvColors.Cyan,
                                    compact = true,
                                    modifier = Modifier.height(42.dp),
                                    onClick = { viewModel.checkForAppUpdate(manual = true) }
                                )
                                TvActionButton(
                                    label = when {
                                        uiState.isDownloadingUpdate -> "Baixando ${uiState.updateProgress}%..."
                                        upd?.hasUpdate == true -> "Atualizar para v${upd.latestVersion}"
                                        else -> "Baixar e Reinstalar APK"
                                    },
                                    icon = Icons.Default.Download,
                                    accent = TvColors.Emerald,
                                    active = upd?.hasUpdate == true,
                                    compact = true,
                                    modifier = Modifier.height(42.dp),
                                    onClick = { viewModel.downloadAndInstallUpdate() }
                                )
                            }
                        }
                    }

                    Surface(
                        color = TvColors.Surface,
                        border = BorderStroke(1.dp, TvColors.CardBorder),
                        shape = RoundedCornerShape(16.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.padding(18.dp), verticalArrangement = Arrangement.spacedBy(5.dp)) {
                            Text("ATALHOS DO CONTROLE REMOTO NO PLAYER DE VÍDEO", color = TvColors.Violet, fontSize = 11.sp, fontWeight = FontWeight.Black)
                            Text("• OK / Enter / Play-Pause: Pausar ou retomar vídeo", color = TvColors.TextSecondary, fontSize = 12.sp)
                            Text("• Seta Esquerda / Direita (com controles ocultos): Retroceder / Avançar 15 segundos", color = TvColors.TextSecondary, fontSize = 12.sp)
                            Text("• Botão Capítulos / CH+ / CH-: Abrir lista de capítulos e saltar entre músicas do show", color = TvColors.TextSecondary, fontSize = 12.sp)
                            Text("• Botão CC: Ativar ou desativar legendas sincronizadas (show inteiro e por capítulo)", color = TvColors.TextSecondary, fontSize = 12.sp)
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun TvMiniPlayerBar(
    audioState: AudioPlaybackState,
    navRailFocusRequester: FocusRequester,
    onOpenFull: () -> Unit,
    onPlayPause: () -> Unit,
    onPrev: () -> Unit,
    onNext: () -> Unit
) {
    val track = audioState.currentTrack
    val radio = audioState.activeRadio
    val title = radio?.name ?: track?.title.orEmpty()
    val subtitle = if (radio != null) "Rádio ao vivo" else "${track?.artist.orEmpty()} • ${track?.album.orEmpty()}"
    val progress = if (audioState.durationSec > 0.0 && radio == null) {
        (audioState.positionSec / audioState.durationSec).toFloat().coerceIn(0f, 1f)
    } else 0f
    var infoFocused by remember { mutableStateOf(false) }

    Surface(
        color = TvColors.RailBackground,
        border = BorderStroke(1.dp, TvColors.CardBorder),
        modifier = Modifier.fillMaxWidth()
    ) {
        Column {
            if (radio == null) {
                LinearProgressIndicator(
                    progress = { progress },
                    color = TvColors.Cyan,
                    trackColor = TvColors.CardBorder,
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(3.dp)
                )
            }
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 16.dp, vertical = 8.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                // Área da capa + título focável: OK abre Tocando Agora, Esquerda retorna direto ao menu lateral ativo
                Surface(
                    modifier = Modifier
                        .weight(1f)
                        .focusProperties { left = navRailFocusRequester }
                        .onFocusChanged { infoFocused = it.isFocused }
                        .clickable(onClick = onOpenFull),
                    shape = RoundedCornerShape(10.dp),
                    color = if (infoFocused) TvColors.Cyan.copy(alpha = 0.2f) else Color.Transparent,
                    border = if (infoFocused) BorderStroke(2.dp, TvColors.Cyan) else null
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 6.dp, vertical = 4.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(10.dp)
                    ) {
                        TvCoverImage(
                            url = track?.coverUrl.orEmpty(),
                            contentDescription = title,
                            fallbackIcon = if (radio != null) Icons.Default.Radio else Icons.Default.MusicNote,
                            accent = if (radio != null) TvColors.Emerald else TvColors.Cyan,
                            modifier = Modifier.size(42.dp)
                        )
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                text = title,
                                color = if (infoFocused) TvColors.Cyan else TvColors.TextPrimary,
                                fontSize = 13.sp,
                                fontWeight = FontWeight.Bold,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                            Text(
                                text = audioState.error ?: if (audioState.isBuffering) "Carregando áudio..." else subtitle,
                                color = if (audioState.error != null) Color(0xFFFDA4AF) else TvColors.TextSecondary,
                                fontSize = 11.sp,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                        }
                        if (radio == null) {
                            Text(
                                text = "${formatTimeSeconds(audioState.positionSec)} / ${formatTimeSeconds(audioState.durationSec)}",
                                color = TvColors.TextMuted,
                                fontSize = 11.sp,
                                fontFamily = FontFamily.Monospace
                            )
                        }
                    }
                }

                if (radio == null) {
                    TvActionButton(
                        label = "",
                        icon = Icons.Default.SkipPrevious,
                        compact = true,
                        modifier = Modifier
                            .width(44.dp)
                            .height(38.dp),
                        onClick = onPrev
                    )
                }
                TvActionButton(
                    label = if (audioState.isPlaying) "Pausar" else "Tocar",
                    icon = if (audioState.isPlaying) Icons.Default.Pause else Icons.Default.PlayArrow,
                    accent = TvColors.Cyan,
                    active = true,
                    compact = true,
                    modifier = Modifier.height(38.dp),
                    onClick = onPlayPause
                )
                if (radio == null) {
                    TvActionButton(
                        label = "",
                        icon = Icons.Default.SkipNext,
                        compact = true,
                        modifier = Modifier
                            .width(44.dp)
                            .height(38.dp),
                        onClick = onNext
                    )
                }
                TvActionButton(
                    label = "Expandir",
                    icon = Icons.Default.LibraryMusic,
                    accent = TvColors.Violet,
                    compact = true,
                    modifier = Modifier.height(38.dp),
                    onClick = onOpenFull
                )
            }
        }
    }
}

@Composable
private fun TvNowPlayingOverlay(
    uiState: TvAppUiState,
    audioState: AudioPlaybackState,
    viewModel: MainViewModel,
    onNavigateTab: (TvNavTab) -> Unit,
    onClose: () -> Unit
) {
    val track = audioState.currentTrack
    val radio = audioState.activeRadio
    val isFav = track != null && uiState.favoriteIds.contains(track.id)
    val spectrumBands by viewModel.mediaManager.spectrumBands.collectAsState()
    val progress = if (audioState.durationSec > 0.0 && radio == null) {
        (audioState.positionSec / audioState.durationSec).toFloat().coerceIn(0f, 1f)
    } else 0f

    val playPauseFocus = remember { FocusRequester() }
    val topMenuFocus = remember { FocusRequester() }
    val queueFocus = remember { FocusRequester() }
    val secondaryRowFocus = remember { FocusRequester() }
    val queueListState = rememberLazyListState()
    val hasRightFocusTarget = (uiState.showLyricsPanel && !uiState.lyricsLoading) ||
        (!uiState.showLyricsPanel && audioState.queue.isNotEmpty())

    LaunchedEffect(Unit) {
        runCatching { playPauseFocus.requestFocus() }
    }

    LaunchedEffect(audioState.currentIndex, uiState.showLyricsPanel, audioState.queue.size) {
        if (!uiState.showLyricsPanel && audioState.currentIndex in audioState.queue.indices) {
            runCatching { queueListState.animateScrollToItem(audioState.currentIndex) }
        }
    }

    val quickMenuTabs = remember {
        listOf(
            TvNavTab.HOME to Icons.Default.Home,
            TvNavTab.ARTISTS to Icons.Default.Person,
            TvNavTab.ALBUMS to Icons.Default.Album,
            TvNavTab.FAVORITES to Icons.Default.Favorite,
            TvNavTab.PLAYLISTS to Icons.Default.PlaylistPlay,
            TvNavTab.SEARCH to Icons.Default.Search
        )
    }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(
                Brush.verticalGradient(listOf(TvColors.SurfaceElevated, TvColors.Background))
            )
            .padding(horizontal = 22.dp, vertical = 14.dp)
    ) {
        Column(modifier = Modifier.fillMaxSize(), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            // Barra superior com acesso direto aos menus sem interromper a música
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                TvActionButton(
                    label = "Voltar",
                    icon = Icons.Default.ArrowBack,
                    accent = TvColors.Cyan,
                    compact = true,
                    modifier = Modifier
                        .height(36.dp)
                        .focusRequester(topMenuFocus)
                        .focusProperties { down = playPauseFocus },
                    onClick = onClose
                )
                quickMenuTabs.forEach { (tab, icon) ->
                    val isCurrentTab = uiState.activeTab == tab
                    TvActionButton(
                        label = tab.title,
                        icon = icon,
                        accent = TvColors.Cyan,
                        active = isCurrentTab,
                        compact = true,
                        modifier = Modifier
                            .weight(1f)
                            .height(36.dp)
                            .focusProperties { down = playPauseFocus },
                        onClick = { onNavigateTab(tab) }
                    )
                }
                TvActionButton(
                    label = "Fechar",
                    icon = Icons.Default.Close,
                    accent = TvColors.Rose,
                    compact = true,
                    modifier = Modifier
                        .height(36.dp)
                        .focusProperties {
                            down = if (hasRightFocusTarget) queueFocus else playPauseFocus
                        },
                    onClick = onClose
                )
            }

            Row(
                modifier = Modifier.weight(1f),
                horizontalArrangement = Arrangement.spacedBy(22.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                // Esquerda: Capa + Espectro de Áudio + Controles uniformemente dimensionados
                Column(
                    modifier = Modifier.weight(1.12f),
                    horizontalAlignment = Alignment.CenterHorizontally,
                    verticalArrangement = Arrangement.spacedBy(9.dp)
                ) {
                    TvCoverImage(
                        url = track?.coverUrl.orEmpty(),
                        contentDescription = track?.title ?: radio?.name.orEmpty(),
                        fallbackIcon = if (radio != null) Icons.Default.Radio else Icons.Default.MusicNote,
                        accent = TvColors.Cyan,
                        modifier = Modifier.size(160.dp)
                    )
                    Text(
                        text = radio?.name ?: track?.title.orEmpty(),
                        color = TvColors.TextPrimary,
                        fontSize = 21.sp,
                        fontWeight = FontWeight.Black,
                        textAlign = TextAlign.Center,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                    Text(
                        text = audioState.error ?: if (audioState.isBuffering) "Carregando transmissão..." else if (radio != null) "Transmissão online" else "${track?.artist.orEmpty()} • ${track?.album.orEmpty()}",
                        color = if (audioState.error != null) Color(0xFFFDA4AF) else TvColors.TextSecondary,
                        fontSize = 13.sp,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )

                    // Efeito visualizador de espectro em barras reagindo em tempo real à música
                    TvAudioSpectrumBars(
                        bands = spectrumBands,
                        isPlaying = audioState.isPlaying && !audioState.isBuffering,
                        modifier = Modifier
                            .fillMaxWidth()
                            .height(50.dp)
                    )

                    if (radio == null) {
                        Column(modifier = Modifier.fillMaxWidth(), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            LinearProgressIndicator(
                                progress = { progress },
                                color = TvColors.Cyan,
                                trackColor = TvColors.CardBorder,
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .height(6.dp)
                                    .clip(RoundedCornerShape(4.dp))
                            )
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween
                            ) {
                                Text(formatTimeSeconds(audioState.positionSec), color = TvColors.TextSecondary, fontSize = 12.sp, fontFamily = FontFamily.Monospace)
                                Text(formatTimeSeconds(audioState.durationSec), color = TvColors.TextSecondary, fontSize = 12.sp, fontFamily = FontFamily.Monospace)
                            }
                        }
                    }

                    // Linha 1: Controles principais com altura uniforme (44dp) e navegação D-pad previsível
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(8.dp, Alignment.CenterHorizontally),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        if (radio == null) {
                            TvActionButton(
                                label = "-10s",
                                icon = Icons.Default.FastRewind,
                                compact = true,
                                modifier = Modifier
                                    .width(76.dp)
                                    .height(44.dp)
                                    .focusProperties {
                                        up = topMenuFocus
                                        down = secondaryRowFocus
                                    },
                                onClick = { viewModel.mediaManager.seekAudioBy(-10.0) }
                            )
                            TvActionButton(
                                label = "",
                                icon = Icons.Default.SkipPrevious,
                                compact = true,
                                modifier = Modifier
                                    .width(54.dp)
                                    .height(44.dp)
                                    .focusProperties {
                                        up = topMenuFocus
                                        down = secondaryRowFocus
                                    },
                                onClick = { viewModel.mediaManager.previousTrack(uiState.user?.username.orEmpty()) }
                            )
                        }
                        TvActionButton(
                            label = if (audioState.isPlaying) "Pausar" else "Tocar",
                            icon = if (audioState.isPlaying) Icons.Default.Pause else Icons.Default.PlayArrow,
                            accent = TvColors.Cyan,
                            active = true,
                            compact = true,
                            modifier = Modifier
                                .weight(1f)
                                .height(44.dp)
                                .focusRequester(playPauseFocus)
                                .focusProperties {
                                    up = topMenuFocus
                                    if (radio == null && track != null) down = secondaryRowFocus
                                    if (radio != null && hasRightFocusTarget) right = queueFocus
                                },
                            onClick = { viewModel.mediaManager.toggleAudioPlayPause() }
                        )
                        if (radio == null) {
                            TvActionButton(
                                label = "",
                                icon = Icons.Default.SkipNext,
                                compact = true,
                                modifier = Modifier
                                    .width(54.dp)
                                    .height(44.dp)
                                    .focusProperties {
                                        up = topMenuFocus
                                        down = secondaryRowFocus
                                    },
                                onClick = { viewModel.mediaManager.nextTrack(uiState.user?.username.orEmpty()) }
                            )
                            TvActionButton(
                                label = "+10s",
                                icon = Icons.Default.FastForward,
                                compact = true,
                                modifier = Modifier
                                    .width(76.dp)
                                    .height(44.dp)
                                    .focusProperties {
                                        up = topMenuFocus
                                        down = secondaryRowFocus
                                        if (hasRightFocusTarget) right = queueFocus
                                    },
                                onClick = { viewModel.mediaManager.seekAudioBy(10.0) }
                            )
                        }
                    }

                    // Linha 2: Ações secundárias com largura igual e altura uniforme (40dp)
                    if (radio == null && track != null) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            TvActionButton(
                                label = "Aleatório",
                                icon = Icons.Default.Shuffle,
                                accent = TvColors.Cyan,
                                active = audioState.shuffle,
                                compact = true,
                                modifier = Modifier
                                    .weight(1f)
                                    .height(40.dp)
                                    .focusRequester(secondaryRowFocus)
                                    .focusProperties { up = playPauseFocus },
                                onClick = { viewModel.mediaManager.toggleShuffle() }
                            )
                            TvActionButton(
                                label = when (audioState.repeatMode) {
                                    RepeatModeTv.OFF -> "Repetir"
                                    RepeatModeTv.ALL -> "Rep. Tudo"
                                    RepeatModeTv.ONE -> "Rep. 1"
                                },
                                icon = if (audioState.repeatMode == RepeatModeTv.ONE) Icons.Default.RepeatOne else Icons.Default.Repeat,
                                accent = TvColors.Emerald,
                                active = audioState.repeatMode != RepeatModeTv.OFF,
                                compact = true,
                                modifier = Modifier
                                    .weight(1f)
                                    .height(40.dp)
                                    .focusProperties { up = playPauseFocus },
                                onClick = { viewModel.mediaManager.cycleRepeatMode() }
                            )
                            TvActionButton(
                                label = if (isFav) "Favorita" else "Favoritar",
                                icon = if (isFav) Icons.Default.Favorite else Icons.Default.FavoriteBorder,
                                accent = TvColors.Rose,
                                active = isFav,
                                compact = true,
                                modifier = Modifier
                                    .weight(1f)
                                    .height(40.dp)
                                    .focusProperties { up = playPauseFocus },
                                onClick = { viewModel.toggleFavorite(track.id) }
                            )
                            TvActionButton(
                                label = "Letra",
                                icon = Icons.Default.Lyrics,
                                accent = TvColors.Violet,
                                active = uiState.showLyricsPanel,
                                compact = true,
                                modifier = Modifier
                                    .weight(1f)
                                    .height(40.dp)
                                    .focusProperties {
                                        up = playPauseFocus
                                        if (hasRightFocusTarget) right = queueFocus
                                    },
                                onClick = { viewModel.toggleLyricsForCurrentTrack() }
                            )
                        }
                    }
                }

                // Direita: Letra ou Fila de Reprodução (pressionar Esquerda volta direto aos controles)
                Surface(
                    color = TvColors.Surface,
                    border = BorderStroke(1.dp, TvColors.CardBorder),
                    shape = RoundedCornerShape(16.dp),
                    modifier = Modifier
                        .weight(1f)
                        .fillMaxHeight()
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Text(
                                text = if (uiState.showLyricsPanel) "LETRA DA MÚSICA" else "FILA DE REPRODUÇÃO (${audioState.queue.size})",
                                color = if (uiState.showLyricsPanel) TvColors.Violet else TvColors.Cyan,
                                fontSize = 12.sp,
                                fontWeight = FontWeight.Black
                            )
                            Text(
                                text = "← Controles • ↑ Menus",
                                color = TvColors.TextMuted,
                                fontSize = 10.sp
                            )
                        }
                        HorizontalDivider(color = TvColors.CardBorder)

                        if (uiState.showLyricsPanel) {
                            if (uiState.lyricsLoading) {
                                Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                                    CircularProgressIndicator(color = TvColors.Violet)
                                }
                            } else {
                                Column(
                                    modifier = Modifier
                                        .weight(1f)
                                        .focusRequester(queueFocus)
                                        .focusProperties {
                                            left = playPauseFocus
                                            up = topMenuFocus
                                        }
                                        .focusable()
                                        .verticalScroll(rememberScrollState())
                                ) {
                                    Text(
                                        text = uiState.currentLyrics.ifBlank { "Letra não disponível." },
                                        color = TvColors.TextPrimary,
                                        fontSize = 15.sp,
                                        lineHeight = 24.sp
                                    )
                                }
                            }
                        } else {
                            LazyColumn(
                                state = queueListState,
                                modifier = Modifier
                                    .weight(1f)
                                    .then(if (audioState.queue.isNotEmpty()) Modifier.focusRequester(queueFocus) else Modifier),
                                verticalArrangement = Arrangement.spacedBy(6.dp)
                            ) {
                                itemsIndexed(audioState.queue) { idx, qTrack ->
                                    val isCurrent = idx == audioState.currentIndex
                                    TvFocusableCard(
                                        onClick = { viewModel.playTracks(audioState.queue, idx) },
                                        focusColor = TvColors.Cyan,
                                        containerColor = if (isCurrent) TvColors.Cyan.copy(alpha = 0.16f) else TvColors.SurfaceElevated,
                                        cornerRadius = 10.dp,
                                        scaleOnFocus = 1.02f,
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .focusProperties {
                                                left = playPauseFocus
                                                if (idx == 0) up = topMenuFocus
                                            }
                                    ) {
                                        Row(
                                            modifier = Modifier
                                                .fillMaxWidth()
                                                .padding(horizontal = 12.dp, vertical = 9.dp),
                                            verticalAlignment = Alignment.CenterVertically,
                                            horizontalArrangement = Arrangement.spacedBy(10.dp)
                                        ) {
                                            Text(
                                                text = (idx + 1).toString().padStart(2, '0'),
                                                color = if (isCurrent) TvColors.Cyan else TvColors.TextMuted,
                                                fontSize = 12.sp,
                                                fontFamily = FontFamily.Monospace
                                            )
                                            Column(modifier = Modifier.weight(1f)) {
                                                Text(
                                                    text = qTrack.title,
                                                    color = if (isCurrent) TvColors.Cyan else TvColors.TextPrimary,
                                                    fontSize = 13.sp,
                                                    fontWeight = FontWeight.Bold,
                                                    maxLines = 1,
                                                    overflow = TextOverflow.Ellipsis
                                                )
                                                Text(
                                                    text = qTrack.artist,
                                                    color = TvColors.TextSecondary,
                                                    fontSize = 11.sp,
                                                    maxLines = 1,
                                                    overflow = TextOverflow.Ellipsis
                                                )
                                            }
                                            Text(
                                                text = formatTimeSeconds(qTrack.duration),
                                                color = TvColors.TextMuted,
                                                fontSize = 11.sp,
                                                fontFamily = FontFamily.Monospace
                                            )
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
internal fun TvAudioSpectrumBars(
    bands: FloatArray,
    isPlaying: Boolean,
    modifier: Modifier = Modifier
) {
    val barCount = bands.size.coerceAtLeast(16)
    val displayLevels = remember(barCount) { FloatArray(barCount) { 0.08f } }
    val peakLevels = remember(barCount) { FloatArray(barCount) { 0.08f } }
    var frameTick by remember { mutableLongStateOf(0L) }
    val topColor = TvColors.Violet
    val midColor = TvColors.Cyan
    val baseColor = TvColors.Emerald
    val peakColor = TvColors.TextPrimary

    val latestBands by rememberUpdatedState(bands)
    val latestIsPlaying by rememberUpdatedState(isPlaying)

    LaunchedEffect(barCount) {
        while (true) {
            withFrameNanos { frameNanos ->
                val t = frameNanos / 1_000_000_000.0
                val curBands = latestBands
                val playing = latestIsPlaying
                var hasSignal = false
                for (i in 0 until barCount) {
                    if (i < curBands.size && curBands[i] > 0.015f) {
                        hasSignal = true
                        break
                    }
                }
                for (i in 0 until barCount) {
                    val target = when {
                        !playing -> 0.06f
                        hasSignal && i < curBands.size -> (0.08f + curBands[i] * 0.92f).coerceIn(0.08f, 1f)
                        else -> {
                            val wave = (kotlin.math.sin(t * (3.2 + (i % 5) * 0.65) + i * 0.55) + 1.0) * 0.5
                            val pulse = (kotlin.math.cos(t * 2.1 + i * 0.25) + 1.0) * 0.5
                            (0.10f + (wave * 0.45 + pulse * 0.25).toFloat()).coerceIn(0.08f, 0.85f)
                        }
                    }
                    val cur = displayLevels[i]
                    val next = if (target > cur) {
                        cur + (target - cur) * 0.42f
                    } else {
                        cur + (target - cur) * 0.16f
                    }
                    displayLevels[i] = next.coerceIn(0.06f, 1f)

                    if (displayLevels[i] >= peakLevels[i]) {
                        peakLevels[i] = displayLevels[i]
                    } else {
                        peakLevels[i] = (peakLevels[i] - 0.012f).coerceAtLeast(displayLevels[i])
                    }
                }
                frameTick = frameNanos
            }
        }
    }

    Surface(
        shape = RoundedCornerShape(14.dp),
        color = TvColors.Background.copy(alpha = 0.68f),
        border = BorderStroke(1.dp, TvColors.Cyan.copy(alpha = 0.26f)),
        modifier = modifier
    ) {
        Canvas(
            modifier = Modifier
                .fillMaxSize()
                .padding(horizontal = 14.dp, vertical = 10.dp)
        ) {
            val _tick = frameTick
            if (_tick < 0L) return@Canvas

            val totalW = size.width
            val totalH = size.height
            val gap = 5.dp.toPx()
            val barW = ((totalW - gap * (barCount - 1)) / barCount).coerceAtLeast(3f)
            val corner = CornerRadius(barW * 0.45f, barW * 0.45f)

            val barBrush = Brush.verticalGradient(
                0.0f to topColor,
                0.45f to midColor,
                1.0f to baseColor
            )

            for (i in 0 until barCount) {
                val lvl = displayLevels[i]
                val peak = peakLevels[i]
                val barH = (totalH * lvl).coerceAtLeast(4f)
                val x = i * (barW + gap)
                val y = totalH - barH

                drawRoundRect(
                    color = Color.White.copy(alpha = 0.05f),
                    topLeft = Offset(x, 0f),
                    size = Size(barW, totalH),
                    cornerRadius = corner
                )

                drawRoundRect(
                    brush = barBrush,
                    topLeft = Offset(x, y),
                    size = Size(barW, barH),
                    cornerRadius = corner
                )

                val peakY = (totalH - (totalH * peak).coerceAtLeast(4f) - 4.dp.toPx()).coerceAtLeast(0f)
                drawRoundRect(
                    color = peakColor.copy(alpha = if (isPlaying) 0.92f else 0.35f),
                    topLeft = Offset(x, peakY),
                    size = Size(barW, 2.5.dp.toPx()),
                    cornerRadius = CornerRadius(2f, 2f)
                )
            }
        }
    }
}

// ==================== COMPONENTES REUTILIZÁVEIS DE CARDS & LISTAS ====================

@Composable
private fun VideoPosterCard(
    video: VideoItem,
    accent: Color,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    isWatched: Boolean = false
) {
    TvFocusableCard(
        onClick = onClick,
        focusColor = accent,
        modifier = modifier
    ) {
        Column(modifier = Modifier.padding(10.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .aspectRatio(16f / 9f)
            ) {
                TvCoverImage(
                    url = video.bestPoster,
                    contentDescription = video.title,
                    fallbackIcon = if (video.type == "shows") Icons.Default.Movie else Icons.Default.MusicVideo,
                    accent = accent,
                    modifier = Modifier.fillMaxSize()
                )
                // Selo Checked (Vídeo já visto) no canto superior esquerdo
                if (isWatched) {
                    Surface(
                        color = TvColors.Emerald,
                        shape = RoundedCornerShape(999.dp),
                        border = BorderStroke(1.5.dp, Color(0xFF060A13)),
                        shadowElevation = 4.dp,
                        modifier = Modifier
                            .align(Alignment.TopStart)
                            .padding(8.dp)
                    ) {
                        Row(
                            modifier = Modifier.padding(horizontal = 7.dp, vertical = 3.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(3.dp)
                        ) {
                            Icon(
                                imageVector = Icons.Default.Check,
                                contentDescription = "Vídeo já visto",
                                tint = Color(0xFF03111F),
                                modifier = Modifier.size(13.dp)
                            )
                            Text(
                                text = "VISTO",
                                color = Color(0xFF03111F),
                                fontSize = 9.sp,
                                fontWeight = FontWeight.Black
                            )
                        }
                    }
                }
                // Badges no canto superior direito
                Row(
                    modifier = Modifier
                        .align(Alignment.TopEnd)
                        .padding(8.dp),
                    horizontalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    if (video.subtitle.isNotBlank()) {
                        Surface(
                            color = Color(0xCC060A13),
                            shape = RoundedCornerShape(6.dp),
                            border = BorderStroke(1.dp, TvColors.Emerald.copy(alpha = 0.7f))
                        ) {
                            Row(
                                modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(3.dp)
                            ) {
                                Icon(Icons.Default.ClosedCaption, contentDescription = null, tint = TvColors.Emerald, modifier = Modifier.size(12.dp))
                                Text("CC", color = TvColors.Emerald, fontSize = 10.sp, fontWeight = FontWeight.Black)
                            }
                        }
                    }
                    if (video.chaptersCount > 0) {
                        Surface(
                            color = Color(0xDD060A13),
                            shape = RoundedCornerShape(6.dp),
                            border = BorderStroke(1.dp, accent.copy(alpha = 0.8f))
                        ) {
                            Row(
                                modifier = Modifier.padding(horizontal = 7.dp, vertical = 2.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(3.dp)
                            ) {
                                Icon(Icons.Default.Bookmark, contentDescription = null, tint = accent, modifier = Modifier.size(12.dp))
                                Text("${video.chaptersCount} cap.", color = TvColors.TextPrimary, fontSize = 10.sp, fontWeight = FontWeight.Bold)
                            }
                        }
                    }
                }
                // Formato + tamanho no canto inferior esquerdo
                Surface(
                    color = Color(0xCC060A13),
                    shape = RoundedCornerShape(6.dp),
                    modifier = Modifier
                        .align(Alignment.BottomStart)
                        .padding(8.dp)
                ) {
                    val info = buildString {
                        append(video.ext.uppercase().ifBlank { "VIDEO" })
                        val sz = formatFileSizeBytes(video.size)
                        if (sz.isNotBlank()) append(" • $sz")
                    }
                    Text(
                        text = info,
                        color = TvColors.TextSecondary,
                        fontSize = 10.sp,
                        fontWeight = FontWeight.Bold,
                        modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp)
                    )
                }
            }
            Column(verticalArrangement = Arrangement.spacedBy(2.dp)) {
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    Text(
                        text = video.title,
                        color = TvColors.TextPrimary,
                        fontSize = 14.sp,
                        fontWeight = FontWeight.Bold,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                        modifier = Modifier.weight(1f)
                    )
                    if (isWatched) {
                        Icon(
                            imageVector = Icons.Default.CheckCircle,
                            contentDescription = "Já visto",
                            tint = TvColors.Emerald,
                            modifier = Modifier.size(16.dp)
                        )
                    }
                }
                Text(
                    text = video.artist.ifBlank { if (video.type == "shows") "Show" else "Clipe" },
                    color = accent,
                    fontSize = 12.sp,
                    fontWeight = FontWeight.SemiBold,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
            }
        }
    }
}

@Composable
private fun ArtistSquareCard(
    artist: ArtistGroup,
    onClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    TvFocusableCard(onClick = onClick, focusColor = TvColors.Cyan, modifier = modifier) {
        Column(modifier = Modifier.padding(10.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            TvCoverImage(
                url = artist.photoUrl,
                contentDescription = artist.name,
                fallbackIcon = Icons.Default.Person,
                accent = TvColors.Cyan,
                modifier = Modifier
                    .fillMaxWidth()
                    .aspectRatio(1f)
            )
            Text(
                text = artist.name,
                color = TvColors.TextPrimary,
                fontSize = 14.sp,
                fontWeight = FontWeight.Bold,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
            Text(
                text = "${artist.albums.size} álbuns • ${artist.tracks.size} músicas",
                color = TvColors.TextSecondary,
                fontSize = 11.sp,
                maxLines = 1
            )
        }
    }
}

@Composable
private fun AlbumSquareCard(
    album: AlbumGroup,
    onClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    TvFocusableCard(onClick = onClick, focusColor = TvColors.Emerald, modifier = modifier) {
        Column(modifier = Modifier.padding(10.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            TvCoverImage(
                url = album.coverUrl,
                contentDescription = album.name,
                fallbackIcon = Icons.Default.Album,
                accent = TvColors.Emerald,
                modifier = Modifier
                    .fillMaxWidth()
                    .aspectRatio(1f)
            )
            Text(
                text = album.name,
                color = TvColors.TextPrimary,
                fontSize = 14.sp,
                fontWeight = FontWeight.Bold,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
            Text(
                text = album.artist,
                color = TvColors.TextSecondary,
                fontSize = 11.sp,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
        }
    }
}

@Composable
private fun TrackListRow(
    index: Int,
    track: Track,
    isPlaying: Boolean,
    isFavorite: Boolean,
    onClick: () -> Unit,
    onToggleFavorite: () -> Unit
) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(8.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        TvFocusableCard(
            onClick = onClick,
            focusColor = TvColors.Cyan,
            containerColor = if (isPlaying) TvColors.Cyan.copy(alpha = 0.14f) else TvColors.Surface,
            cornerRadius = 12.dp,
            scaleOnFocus = 1.015f,
            modifier = Modifier.weight(1f)
        ) {
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 14.dp, vertical = 10.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Text(
                    text = (index + 1).toString().padStart(2, '0'),
                    color = if (isPlaying) TvColors.Cyan else TvColors.TextMuted,
                    fontSize = 12.sp,
                    fontFamily = FontFamily.Monospace,
                    modifier = Modifier.width(26.dp)
                )
                TvCoverImage(
                    url = track.coverUrl,
                    contentDescription = track.title,
                    fallbackIcon = Icons.Default.MusicNote,
                    accent = TvColors.Cyan,
                    modifier = Modifier.size(42.dp)
                )
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = track.title,
                        color = if (isPlaying) TvColors.Cyan else TvColors.TextPrimary,
                        fontSize = 14.sp,
                        fontWeight = FontWeight.Bold,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                    Text(
                        text = "${track.artist} • ${track.album}",
                        color = TvColors.TextSecondary,
                        fontSize = 12.sp,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                }
                if (track.playCount > 0) {
                    Text(
                        text = "${track.playCount}x",
                        color = TvColors.TextMuted,
                        fontSize = 11.sp
                    )
                }
                Text(
                    text = formatTimeSeconds(track.duration),
                    color = TvColors.TextSecondary,
                    fontSize = 12.sp,
                    fontFamily = FontFamily.Monospace
                )
            }
        }

        TvActionButton(
            label = "",
            icon = if (isFavorite) Icons.Default.Favorite else Icons.Default.FavoriteBorder,
            accent = TvColors.Rose,
            active = isFavorite,
            compact = true,
            onClick = onToggleFavorite
        )
    }
}

@Composable
private fun PageHeader(title: String, subtitle: String) {
    Column(verticalArrangement = Arrangement.spacedBy(3.dp)) {
        Text(
            text = title,
            color = TvColors.TextPrimary,
            fontSize = 24.sp,
            fontWeight = FontWeight.Black
        )
        Text(
            text = subtitle,
            color = TvColors.TextSecondary,
            fontSize = 13.sp
        )
    }
}

@Composable
private fun SectionHeader(title: String, accent: Color) {
    Row(
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(8.dp)
    ) {
        Box(
            modifier = Modifier
                .width(4.dp)
                .height(18.dp)
                .clip(RoundedCornerShape(4.dp))
                .background(accent)
        )
        Text(
            text = title,
            color = TvColors.TextPrimary,
            fontSize = 18.sp,
            fontWeight = FontWeight.Black
        )
    }
}

@Composable
private fun EmptyStateBox(message: String) {
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .padding(vertical = 48.dp),
        contentAlignment = Alignment.Center
    ) {
        Text(
            text = message,
            color = TvColors.TextSecondary,
            fontSize = 15.sp,
            textAlign = TextAlign.Center
        )
    }
}

@Composable
private fun tvTextFieldColors() = OutlinedTextFieldDefaults.colors(
    focusedBorderColor = TvColors.Cyan,
    unfocusedBorderColor = TvColors.CardBorder,
    focusedLabelColor = TvColors.Cyan,
    unfocusedLabelColor = TvColors.TextSecondary,
    focusedTextColor = TvColors.TextPrimary,
    unfocusedTextColor = TvColors.TextPrimary,
    cursorColor = TvColors.Cyan
)

private fun normalizedFirstChar(name: String): Char {
    val clean = Normalizer.normalize(name.trim(), Normalizer.Form.NFD)
        .replace(Regex("\\p{InCombiningDiacriticalMarks}+"), "")
    return clean.firstOrNull() ?: '#'
}
