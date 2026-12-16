package com.musicplayer.phptv.data

import android.app.PendingIntent
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.pm.PackageInfo
import android.content.pm.PackageInstaller
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import android.provider.Settings
import androidx.core.content.FileProvider
import androidx.core.content.pm.PackageInfoCompat
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.MutableSharedFlow
import kotlinx.coroutines.flow.SharedFlow
import kotlinx.coroutines.flow.asSharedFlow
import kotlinx.coroutines.withContext
import okhttp3.OkHttpClient
import okhttp3.Request
import org.json.JSONObject
import java.io.File
import java.io.FileInputStream
import java.io.FileOutputStream
import java.security.MessageDigest
import java.util.concurrent.TimeUnit

data class ApkInspectionResult(
    val packageName: String,
    val versionName: String,
    val versionCode: Long,
    val signatureMatchesInstalled: Boolean?
)

class TvUpdateInstallReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action != TvAppUpdater.ACTION_INSTALL_COMMIT) return
        val status = intent.getIntExtra(PackageInstaller.EXTRA_STATUS, PackageInstaller.STATUS_FAILURE)
        val rawMsg = intent.getStringExtra(PackageInstaller.EXTRA_STATUS_MESSAGE).orEmpty()

        when (status) {
            PackageInstaller.STATUS_PENDING_USER_ACTION -> {
                val confirmIntent = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                    intent.getParcelableExtra(Intent.EXTRA_INTENT, Intent::class.java)
                } else {
                    @Suppress("DEPRECATION")
                    intent.getParcelableExtra(Intent.EXTRA_INTENT)
                }
                if (confirmIntent != null) {
                    runCatching {
                        confirmIntent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                        context.startActivity(confirmIntent)
                        TvAppUpdater.emitInstallStatus("Confirme a atualização do sistema na tela da TV (seus dados serão preservados).")
                    }.onFailure { err ->
                        TvAppUpdater.emitInstallStatus("Erro ao abrir confirmação do instalador: ${err.message ?: "desconhecido"}")
                    }
                }
            }
            PackageInstaller.STATUS_SUCCESS -> {
                TvAppUpdater.emitInstallStatus("Atualização concluída com sucesso! Arquivos substituídos.")
            }
            PackageInstaller.STATUS_FAILURE_ABORTED -> {
                TvAppUpdater.emitInstallStatus("Atualização cancelada.")
            }
            PackageInstaller.STATUS_FAILURE_CONFLICT -> {
                TvAppUpdater.emitInstallStatus(
                    "Conflito de assinatura detectado pelo Android. Se estiver migrando de um APK antigo, desinstale a versão anterior uma única vez e instale a nova."
                )
            }
            PackageInstaller.STATUS_FAILURE_STORAGE -> {
                TvAppUpdater.emitInstallStatus("Espaço insuficiente na TV para concluir a atualização.")
            }
            PackageInstaller.STATUS_FAILURE_INCOMPATIBLE -> {
                TvAppUpdater.emitInstallStatus("Pacote APK incompatível com esta versão do Android TV.")
            }
            else -> {
                val detail = rawMsg.ifBlank { "código $status" }
                TvAppUpdater.emitInstallStatus("Não foi possível concluir a atualização ($detail).")
            }
        }
    }
}

object TvAppUpdater {

    const val ACTION_INSTALL_COMMIT = "com.musicplayer.phptv.ACTION_INSTALL_COMMIT"
    private const val GITHUB_RAW_BASE = "https://raw.githubusercontent.com/leirson/phplayer/main"
    private const val GITHUB_REPO_URL = "https://github.com/leirson/phplayer"
    private const val GITHUB_API_LATEST_RELEASE = "https://api.github.com/repos/leirson/phplayer/releases/latest"
    private const val APK_FILENAME = "phplayertv.apk"
    private const val MIN_VALID_APK_BYTES = 100 * 1024L

    private val _installStatusEvents = MutableSharedFlow<String>(extraBufferCapacity = 8)
    val installStatusEvents: SharedFlow<String> = _installStatusEvents.asSharedFlow()

    internal fun emitInstallStatus(message: String) {
        _installStatusEvents.tryEmit(message)
    }

    private val client = OkHttpClient.Builder()
        .connectTimeout(12, TimeUnit.SECONDS)
        .readTimeout(60, TimeUnit.SECONDS)
        .followRedirects(true)
        .followSslRedirects(true)
        .build()

    fun getCurrentVersion(context: Context): String {
        return try {
            val info = context.packageManager.getPackageInfo(context.packageName, 0)
            info.versionName?.trim()?.ifBlank { "2.2.8" } ?: "2.2.8"
        } catch (_: Exception) {
            "2.2.8"
        }
    }

    fun getCurrentVersionCode(context: Context): Long {
        return try {
            val info = context.packageManager.getPackageInfo(context.packageName, 0)
            PackageInfoCompat.getLongVersionCode(info)
        } catch (_: Exception) {
            0L
        }
    }

    fun compareVersions(v1: String, v2: String): Int {
        val p1 = v1.trim().removePrefix("v").removePrefix("V").split(".").map {
            it.takeWhile { c -> c.isDigit() }.toIntOrNull() ?: 0
        }
        val p2 = v2.trim().removePrefix("v").removePrefix("V").split(".").map {
            it.takeWhile { c -> c.isDigit() }.toIntOrNull() ?: 0
        }
        val maxLen = maxOf(p1.size, p2.size)
        for (i in 0 until maxLen) {
            val a = p1.getOrElse(i) { 0 }
            val b = p2.getOrElse(i) { 0 }
            if (a != b) return a.compareTo(b)
        }
        return 0
    }

    suspend fun checkForUpdate(context: Context, serverUrl: String): Result<AppUpdateInfo> = withContext(Dispatchers.IO) {
        val currentVersion = getCurrentVersion(context)
        val currentVersionCode = getCurrentVersionCode(context)
        val ts = System.currentTimeMillis()

        var latestVersion = ""
        var latestVersionCode = 0L
        var changelogNotes = ""
        var releaseAssetUrl = ""

        // 1. Verificar manifesto publicado junto ao APK compilado no GitHub (evita baixar APK antigo em cache)
        val manifestRaw = fetchText("$GITHUB_RAW_BASE/phplayertv-version.json?t=$ts")
        if (manifestRaw != null) {
            runCatching {
                val obj = JSONObject(manifestRaw)
                val vName = obj.optString("versionName", "").trim()
                val vCode = obj.optLong("versionCode", 0L)
                val relUrl = obj.optString("releaseUrl", "").trim()
                if (vName.isNotBlank()) latestVersion = vName
                if (vCode > 0L) latestVersionCode = vCode
                if (relUrl.isNotBlank() && isAllowedDownloadUrl(relUrl)) releaseAssetUrl = relUrl
            }
        }

        // 2. Consultar GitHub Releases (download direto sem cache de CDN do raw)
        val releaseRaw = fetchText("$GITHUB_API_LATEST_RELEASE?t=$ts")
        if (releaseRaw != null) {
            runCatching {
                val obj = JSONObject(releaseRaw)
                val tagVer = obj.optString("tag_name", "").trim().removePrefix("v").removePrefix("V")
                val assets = obj.optJSONArray("assets")
                if (assets != null) {
                    for (i in 0 until assets.length()) {
                        val a = assets.optJSONObject(i) ?: continue
                        val name = a.optString("name", "")
                        val dl = a.optString("browser_download_url", "").trim()
                        if (name.equals(APK_FILENAME, ignoreCase = true) && dl.isNotBlank() && isAllowedDownloadUrl(dl)) {
                            releaseAssetUrl = dl
                            break
                        }
                    }
                }
                if (tagVer.isNotBlank() && (latestVersion.isBlank() || compareVersions(tagVer, latestVersion) > 0)) {
                    latestVersion = tagVer
                }
            }
        }

        // 3. Fallback direto para build.gradle.kts e version.php no repositório
        if (latestVersion.isBlank()) {
            val gradleRaw = fetchText("$GITHUB_RAW_BASE/android-tv/app/build.gradle.kts?t=$ts")
            if (gradleRaw != null) {
                val m = Regex("""versionName\s*=\s*["']([0-9]+(?:\.[0-9]+)*)["']""").find(gradleRaw)
                val parsed = m?.groupValues?.getOrNull(1).orEmpty()
                if (parsed.isNotBlank()) latestVersion = parsed
                val mCode = Regex("""versionCode\s*=\s*(\d+)""").find(gradleRaw)
                val parsedCode = mCode?.groupValues?.getOrNull(1)?.toLongOrNull() ?: 0L
                if (parsedCode > latestVersionCode) latestVersionCode = parsedCode
            }

            val versionPhpRaw = fetchText("$GITHUB_RAW_BASE/version.php?t=$ts")
            if (versionPhpRaw != null) {
                val m = Regex("""PHPLAYER_VERSION['"]\s*,\s*['"]([0-9]+(?:\.[0-9]+)*)['"]""").find(versionPhpRaw)
                val parsed = m?.groupValues?.getOrNull(1).orEmpty()
                if (parsed.isNotBlank() && (latestVersion.isBlank() || compareVersions(parsed, latestVersion) > 0)) {
                    latestVersion = parsed
                }
            }
        }

        if (latestVersion.isNotBlank()) {
            val changelogRaw = fetchText("$GITHUB_RAW_BASE/changelog.php?t=$ts")
            if (changelogRaw != null) {
                changelogNotes = extractFirstChangelogSummary(changelogRaw)
            }
        } else {
            // 4. Fallback via servidor PHP local (api.php?route=check_app_update&platform=android_tv)
            val cleanBase = serverUrl.trim().trimEnd('/')
            if (cleanBase.startsWith("http://") || cleanBase.startsWith("https://")) {
                val apiJson = fetchText("$cleanBase/api.php?route=check_app_update&platform=android_tv&current=$currentVersion&t=$ts")
                if (apiJson != null) {
                    runCatching {
                        val obj = JSONObject(apiJson)
                        if (obj.optBoolean("ok", false)) {
                            latestVersion = obj.optString("latest_version", "").trim()
                            changelogNotes = obj.optString("changelog", "").trim()
                        }
                    }
                }
            }
        }

        if (latestVersion.isBlank()) {
            return@withContext Result.failure(
                Exception("Não foi possível consultar a versão no GitHub. Verifique a conexão com a internet.")
            )
        }

        val downloadUrls = buildDownloadUrls(serverUrl, releaseAssetUrl)
        val hasNewerName = compareVersions(latestVersion, currentVersion) > 0
        val hasNewerCode = latestVersionCode > 0L && currentVersionCode > 0L && latestVersionCode > currentVersionCode
        val hasUpdate = hasNewerName || hasNewerCode

        Result.success(
            AppUpdateInfo(
                currentVersion = currentVersion,
                latestVersion = latestVersion,
                hasUpdate = hasUpdate,
                downloadUrl = downloadUrls.first(),
                fallbackUrls = downloadUrls,
                changelog = changelogNotes,
                repoUrl = "$GITHUB_REPO_URL/$APK_FILENAME",
                currentVersionCode = currentVersionCode,
                latestVersionCode = latestVersionCode
            )
        )
    }

    suspend fun downloadApk(
        context: Context,
        urls: List<String>,
        expectNewerThanInstalled: Boolean = false,
        onProgress: (percent: Int, status: String) -> Unit
    ): Result<File> = withContext(Dispatchers.IO) {
        val updatesDir = File(context.cacheDir, "updates").apply { mkdirs() }
        val targetFile = File(updatesDir, APK_FILENAME)
        val tempFile = File(updatesDir, "$APK_FILENAME.part")
        val installedCode = getCurrentVersionCode(context)
        val installedVer = getCurrentVersion(context)
        var lastError = "Falha ao baixar $APK_FILENAME."
        var staleSameVersionFile: File? = null

        for ((index, url) in urls.withIndex()) {
            if (!isAllowedDownloadUrl(url)) continue
            try {
                onProgress(0, if (index == 0) "Conectando ao GitHub..." else "Tentando origem alternativa (${index + 1})...")
                val req = Request.Builder()
                    .url(if (url.contains("?")) "$url&t=${System.currentTimeMillis()}" else "$url?t=${System.currentTimeMillis()}")
                    .header("User-Agent", "PHPlayerTV-Updater/2.2.8")
                    .header("Cache-Control", "no-cache, no-store")
                    .header("Pragma", "no-cache")
                    .header("Accept", "application/vnd.android.package-archive, application/octet-stream, */*")
                    .build()

                client.newCall(req).execute().use { resp ->
                    if (!resp.isSuccessful) {
                        lastError = "HTTP ${resp.code} ao baixar de ${Uri.parse(url).host ?: "origem"}"
                        return@use
                    }
                    val body = resp.body ?: run {
                        lastError = "Resposta vazia ao baixar atualização."
                        return@use
                    }

                    val totalBytes = body.contentLength()
                    var downloaded = 0L
                    var lastReportedPct = -1

                    if (tempFile.exists()) tempFile.delete()
                    FileOutputStream(tempFile).use { fos ->
                        body.byteStream().use { input ->
                            val buf = ByteArray(16 * 1024)
                            while (true) {
                                val read = input.read(buf)
                                if (read == -1) break
                                fos.write(buf, 0, read)
                                downloaded += read
                                val pct = if (totalBytes > 0L) {
                                    ((downloaded * 100L) / totalBytes).toInt().coerceIn(1, 99)
                                } else {
                                    ((downloaded / (128 * 1024L)).toInt() % 90).coerceIn(5, 95)
                                }
                                if (pct != lastReportedPct) {
                                    lastReportedPct = pct
                                    val mb = String.format("%.1f MB", downloaded / (1024.0 * 1024.0))
                                    val label = if (totalBytes > 0L) {
                                        val totalMb = String.format("%.1f MB", totalBytes / (1024.0 * 1024.0))
                                        "Baixando $APK_FILENAME ($mb / $totalMb)..."
                                    } else {
                                        "Baixando $APK_FILENAME ($mb)..."
                                    }
                                    onProgress(pct, label)
                                }
                            }
                            fos.flush()
                        }
                    }

                    if (!isValidApkFile(tempFile)) {
                        tempFile.delete()
                        lastError = "Arquivo recebido de ${Uri.parse(url).host ?: "GitHub"} não é um APK válido."
                        return@use
                    }

                    onProgress(99, "Validando pacote e assinatura do APK...")
                    val inspection = inspectApk(context, tempFile)
                    if (inspection != null) {
                        if (inspection.packageName != context.packageName) {
                            tempFile.delete()
                            lastError = "APK inválido: pacote ${inspection.packageName} diferente de ${context.packageName}."
                            return@use
                        }
                        if (installedCode > 0L && inspection.versionCode > 0L && inspection.versionCode < installedCode) {
                            tempFile.delete()
                            lastError = "O APK encontrado (v${inspection.versionName}, build ${inspection.versionCode}) é mais antigo que o instalado (v$installedVer, build $installedCode). Aguarde o GitHub concluir a compilação."
                            return@use
                        }
                        if (inspection.signatureMatchesInstalled == false) {
                            tempFile.delete()
                            lastError = "Assinatura diferente da versão antiga instalada. Desinstale a versão antiga uma única vez e instale o novo phplayertv.apk; a partir dele todas as atualizações serão automáticas."
                            return@use
                        }
                        if (expectNewerThanInstalled && installedCode > 0L && inspection.versionCode == installedCode) {
                            // Pode ser cache do CDN ou GitHub Actions ainda compilando — guarda fallback e tenta próxima URL
                            val backup = File(updatesDir, "stale_$APK_FILENAME")
                            if (backup.exists()) backup.delete()
                            tempFile.renameTo(backup)
                            staleSameVersionFile = backup
                            lastError = "O GitHub ainda está servindo a mesma build (v${inspection.versionName} • code ${inspection.versionCode}). Aguarde ~2 min pela compilação do GitHub Actions e tente novamente."
                            return@use
                        }
                    }

                    if (targetFile.exists()) targetFile.delete()
                    tempFile.renameTo(targetFile)
                    staleSameVersionFile?.delete()
                    onProgress(100, "APK validado! Iniciando atualização do sistema...")
                    return@withContext Result.success(targetFile)
                }
            } catch (e: Exception) {
                if (tempFile.exists()) tempFile.delete()
                lastError = e.message ?: "Erro de rede ao baixar atualização."
            }
        }

        // Se o usuário pediu reinstalação da mesma versão (não exigindo versão maior), permite usar o APK válido
        if (!expectNewerThanInstalled && staleSameVersionFile != null && staleSameVersionFile!!.exists()) {
            if (targetFile.exists()) targetFile.delete()
            staleSameVersionFile!!.renameTo(targetFile)
            onProgress(100, "APK validado! Iniciando atualização do sistema...")
            return@withContext Result.success(targetFile)
        }
        staleSameVersionFile?.delete()

        Result.failure(Exception(lastError))
    }

    fun launchApkInstall(context: Context, apkFile: File): Result<String> {
        return try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O && !context.packageManager.canRequestPackageInstalls()) {
                val settingsIntent = Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES).apply {
                    data = Uri.parse("package:${context.packageName}")
                    addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                }
                context.startActivity(settingsIntent)
                return Result.success("Autorize \"Instalar apps desconhecidos\" para o PHPlayer TV e clique em Atualizar Agora novamente.")
            }

            // Usa a API oficial PackageInstaller (MODE_FULL_INSTALL + setAppPackageName)
            // para o Android reconhecer nativamente como atualização do aplicativo existente
            // substituindo apenas os arquivos necessários e mantendo os dados do usuário.
            val sessionResult = runCatching { installViaPackageInstallerSession(context, apkFile) }
            if (sessionResult.isSuccess) {
                Result.success("Atualização do sistema iniciada. Confirme na tela da TV para substituir os arquivos.")
            } else {
                // Fallback seguro via FileProvider para TV Boxes com ROM customizada
                launchLegacyViewInstall(context, apkFile)
                Result.success("Instalador aberto. Confirme a atualização na tela da TV.")
            }
        } catch (e: Exception) {
            Result.failure(Exception("Não foi possível iniciar a instalação: ${e.message ?: "erro desconhecido"}"))
        }
    }

    private fun installViaPackageInstallerSession(context: Context, apkFile: File) {
        val packageInstaller = context.packageManager.packageInstaller
        val params = PackageInstaller.SessionParams(PackageInstaller.SessionParams.MODE_FULL_INSTALL).apply {
            setAppPackageName(context.packageName)
            setSize(apkFile.length())
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                setRequireUserAction(PackageInstaller.SessionParams.USER_ACTION_NOT_REQUIRED)
            }
        }

        val sessionId = packageInstaller.createSession(params)
        var session: PackageInstaller.Session? = null
        try {
            session = packageInstaller.openSession(sessionId)
            FileInputStream(apkFile).use { input ->
                session.openWrite("phplayertv_update.apk", 0L, apkFile.length()).use { out ->
                    val buffer = ByteArray(64 * 1024)
                    while (true) {
                        val read = input.read(buffer)
                        if (read == -1) break
                        out.write(buffer, 0, read)
                    }
                    session.fsync(out)
                }
            }

            val callbackIntent = Intent(context, TvUpdateInstallReceiver::class.java).apply {
                action = ACTION_INSTALL_COMMIT
            }
            val pendingFlags = PendingIntent.FLAG_UPDATE_CURRENT or
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) PendingIntent.FLAG_MUTABLE else 0
            val pendingIntent = PendingIntent.getBroadcast(
                context,
                sessionId,
                callbackIntent,
                pendingFlags
            )
            session.commit(pendingIntent.intentSender)
        } catch (e: Exception) {
            runCatching { session?.abandon() }
            throw e
        } finally {
            runCatching { session?.close() }
        }
    }

    private fun launchLegacyViewInstall(context: Context, apkFile: File) {
        val apkUri = FileProvider.getUriForFile(
            context,
            "${context.packageName}.fileprovider",
            apkFile
        )
        val installIntent = Intent(Intent.ACTION_VIEW).apply {
            setDataAndType(apkUri, "application/vnd.android.package-archive")
            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
        }
        context.startActivity(installIntent)
    }

    private fun inspectApk(context: Context, apkFile: File): ApkInspectionResult? {
        return try {
            val pm = context.packageManager
            val flags = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
                PackageManager.GET_SIGNING_CERTIFICATES
            } else {
                @Suppress("DEPRECATION")
                PackageManager.GET_SIGNATURES
            }
            val archiveInfo = pm.getPackageArchiveInfo(apkFile.absolutePath, flags) ?: return null
            val installedInfo = runCatching { pm.getPackageInfo(context.packageName, flags) }.getOrNull()

            val archiveSigs = extractCertDigests(archiveInfo)
            val installedSigs = installedInfo?.let { extractCertDigests(it) }.orEmpty()
            val sigMatch = if (archiveSigs.isNotEmpty() && installedSigs.isNotEmpty()) {
                archiveSigs.any { installedSigs.contains(it) }
            } else {
                null
            }

            ApkInspectionResult(
                packageName = archiveInfo.packageName.orEmpty(),
                versionName = archiveInfo.versionName.orEmpty(),
                versionCode = PackageInfoCompat.getLongVersionCode(archiveInfo),
                signatureMatchesInstalled = sigMatch
            )
        } catch (_: Exception) {
            null
        }
    }

    private fun extractCertDigests(info: PackageInfo): Set<String> {
        val rawSigs = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            val signingInfo = info.signingInfo ?: return emptySet()
            if (signingInfo.hasMultipleSigners()) {
                signingInfo.apkContentsSigners
            } else {
                signingInfo.signingCertificateHistory
            }
        } else {
            @Suppress("DEPRECATION")
            info.signatures
        } ?: return emptySet()

        val md = MessageDigest.getInstance("SHA-256")
        return rawSigs.mapNotNull { sig ->
            runCatching {
                md.digest(sig.toByteArray()).joinToString("") { "%02x".format(it) }
            }.getOrNull()
        }.toSet()
    }

    private fun buildDownloadUrls(serverUrl: String, releaseAssetUrl: String = ""): List<String> {
        val urls = mutableListOf<String>()
        if (releaseAssetUrl.isNotBlank() && isAllowedDownloadUrl(releaseAssetUrl)) {
            urls.add(releaseAssetUrl)
        }
        urls.add("$GITHUB_REPO_URL/releases/latest/download/$APK_FILENAME")
        urls.add("$GITHUB_REPO_URL/raw/main/$APK_FILENAME")
        urls.add("$GITHUB_RAW_BASE/$APK_FILENAME")
        val cleanBase = serverUrl.trim().trimEnd('/')
        if (cleanBase.startsWith("http://") || cleanBase.startsWith("https://")) {
            urls.add("$cleanBase/$APK_FILENAME")
        }
        return urls.distinct()
    }

    private fun isAllowedDownloadUrl(url: String): Boolean {
        val clean = url.substringBefore("?")
        return clean.startsWith("https://raw.githubusercontent.com/leirson/phplayer/") ||
            clean.startsWith("https://github.com/leirson/phplayer/") ||
            clean.startsWith("https://objects.githubusercontent.com/") ||
            clean.endsWith("/$APK_FILENAME")
    }

    private fun isValidApkFile(file: File): Boolean {
        if (!file.exists() || file.length() < MIN_VALID_APK_BYTES) return false
        return try {
            val header = ByteArray(4)
            file.inputStream().use { it.read(header) }
            header[0] == 0x50.toByte() &&
                header[1] == 0x4B.toByte() &&
                header[2] == 0x03.toByte() &&
                header[3] == 0x04.toByte()
        } catch (_: Exception) {
            false
        }
    }

    private fun fetchText(url: String): String? {
        return try {
            val req = Request.Builder()
                .url(url)
                .header("User-Agent", "PHPlayerTV-Updater/2.2.8")
                .header("Cache-Control", "no-cache")
                .build()
            client.newCall(req).execute().use { resp ->
                if (!resp.isSuccessful) null else resp.body?.string()
            }
        } catch (_: Exception) {
            null
        }
    }

    private fun extractFirstChangelogSummary(phpSource: String): String {
        val m = Regex("""-\s*\*\*([^*]+)\*\*""").find(phpSource)
        return m?.groupValues?.getOrNull(1)?.trim().orEmpty()
    }
}
