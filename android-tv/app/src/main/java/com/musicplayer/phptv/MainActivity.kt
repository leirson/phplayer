package com.musicplayer.phptv

import android.os.Bundle
import android.view.KeyEvent
import android.view.WindowManager
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.lifecycle.ViewModelProvider
import com.musicplayer.phptv.data.PhPlayerApi
import com.musicplayer.phptv.player.TvMediaManager
import com.musicplayer.phptv.ui.MainViewModel
import com.musicplayer.phptv.ui.PhPlayerTvTheme
import com.musicplayer.phptv.ui.TvMainShell

class MainActivity : ComponentActivity() {

    private lateinit var api: PhPlayerApi
    private lateinit var mediaManager: TvMediaManager
    private lateinit var viewModel: MainViewModel

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        api = PhPlayerApi()
        mediaManager = TvMediaManager(applicationContext, api)
        viewModel = ViewModelProvider(
            this,
            MainViewModel.Factory(applicationContext, api, mediaManager)
        )[MainViewModel::class.java]

        setContent {
            val uiState by viewModel.uiState.collectAsState()
            val videoState by mediaManager.videoState.collectAsState()
            val audioState by mediaManager.audioState.collectAsState()

            LaunchedEffect(videoState.isOpen, audioState.isPlaying, uiState.screensaverActive) {
                if (videoState.isOpen || audioState.isPlaying || uiState.screensaverActive) {
                    window.addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)
                } else {
                    window.clearFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)
                }
            }

            PhPlayerTvTheme(theme = uiState.appTheme) {
                TvMainShell(viewModel = viewModel)
            }
        }
    }

    override fun dispatchKeyEvent(event: KeyEvent): Boolean {
        if (::viewModel.isInitialized && event.action == KeyEvent.ACTION_DOWN) {
            val code = event.keyCode
            val isVolumeKey = code == KeyEvent.KEYCODE_VOLUME_UP ||
                code == KeyEvent.KEYCODE_VOLUME_DOWN ||
                code == KeyEvent.KEYCODE_VOLUME_MUTE
            if (!isVolumeKey) {
                if (viewModel.uiState.value.screensaverActive) {
                    viewModel.dismissScreensaver()
                    return true
                }
                viewModel.notifyUserInteraction()
            }

            // Atalhos globais do controle remoto para controlar a música enquanto navega nos menus
            val ui = viewModel.uiState.value
            val audio = mediaManager.audioState.value
            val videoOpen = mediaManager.videoState.value.isOpen
            if (ui.isConnected && !videoOpen && audio.hasActiveMedia) {
                val uName = ui.user?.username.orEmpty()
                when (code) {
                    KeyEvent.KEYCODE_MEDIA_PLAY_PAUSE -> {
                        mediaManager.toggleAudioPlayPause()
                        return true
                    }
                    KeyEvent.KEYCODE_MEDIA_PLAY -> {
                        if (!audio.isPlaying) mediaManager.toggleAudioPlayPause()
                        return true
                    }
                    KeyEvent.KEYCODE_MEDIA_PAUSE -> {
                        if (audio.isPlaying) mediaManager.toggleAudioPlayPause()
                        return true
                    }
                    KeyEvent.KEYCODE_MEDIA_NEXT -> {
                        if (audio.activeRadio == null) {
                            mediaManager.nextTrack(uName)
                            return true
                        }
                    }
                    KeyEvent.KEYCODE_MEDIA_PREVIOUS -> {
                        if (audio.activeRadio == null) {
                            mediaManager.previousTrack(uName)
                            return true
                        }
                    }
                    KeyEvent.KEYCODE_MEDIA_FAST_FORWARD -> {
                        if (audio.activeRadio == null) {
                            mediaManager.seekAudioBy(10.0)
                            return true
                        }
                    }
                    KeyEvent.KEYCODE_MEDIA_REWIND -> {
                        if (audio.activeRadio == null) {
                            mediaManager.seekAudioBy(-10.0)
                            return true
                        }
                    }
                    KeyEvent.KEYCODE_MENU -> {
                        viewModel.setNowPlayingOverlay(!ui.showNowPlayingOverlay)
                        return true
                    }
                }
            }
        }
        return super.dispatchKeyEvent(event)
    }

    override fun onUserInteraction() {
        super.onUserInteraction()
        if (::viewModel.isInitialized) {
            viewModel.notifyUserInteraction()
        }
    }

    override fun onDestroy() {
        super.onDestroy()
        if (::mediaManager.isInitialized) {
            mediaManager.release()
        }
    }
}
