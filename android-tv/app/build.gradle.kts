plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

android {
    namespace = "com.musicplayer.phptv"
    compileSdk = 34

    defaultConfig {
        applicationId = "com.musicplayer.phptv"
        minSdk = 24
        targetSdk = 34
        versionCode = 228
        val ciVersionCode = System.getenv("PHPLAYER_VERSION_CODE")?.toIntOrNull()
            ?: (findProperty("phplayer.versionCode") as String?)?.toIntOrNull()
        if (ciVersionCode != null && ciVersionCode > (versionCode ?: 0)) {
            versionCode = ciVersionCode
        }
        versionName = "2.2.8"

        vectorDrawables {
            useSupportLibrary = true
        }
    }

    val keystoreFilePath = System.getenv("PHPLAYER_KEYSTORE_FILE")
        ?: (findProperty("phplayer.keystore.file") as String?)
        ?: "phplayertv-update.keystore"
    val keystoreFileCandidate = file(keystoreFilePath)
    val envStorePass = System.getenv("PHPLAYER_KEYSTORE_PASSWORD")
        ?: (findProperty("phplayer.keystore.password") as String?)
    val envKeyAlias = System.getenv("PHPLAYER_KEY_ALIAS")
        ?: (findProperty("phplayer.key.alias") as String?)
    val envKeyPass = System.getenv("PHPLAYER_KEY_PASSWORD")
        ?: (findProperty("phplayer.key.password") as String?)
    val hasCustomReleaseKeystore = keystoreFileCandidate.exists() &&
        !envStorePass.isNullOrBlank() &&
        !envKeyAlias.isNullOrBlank() &&
        !envKeyPass.isNullOrBlank()

    signingConfigs {
        if (hasCustomReleaseKeystore) {
            create("release") {
                storeFile = keystoreFileCandidate
                storePassword = envStorePass
                keyAlias = envKeyAlias
                keyPassword = envKeyPass
                enableV1Signing = true
                enableV2Signing = true
            }
        }
    }

    buildTypes {
        debug {
            isMinifyEnabled = false
        }
        release {
            isMinifyEnabled = false
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
            signingConfig = if (hasCustomReleaseKeystore) {
                signingConfigs.getByName("release")
            } else {
                signingConfigs.getByName("debug")
            }
        }
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = "17"
    }

    buildFeatures {
        compose = true
    }

    composeOptions {
        kotlinCompilerExtensionVersion = "1.5.10"
    }

    packaging {
        resources {
            excludes += "/META-INF/{AL2.0,LGPL2.1}"
        }
    }
}

dependencies {
    implementation("androidx.core:core-ktx:1.12.0")
    implementation("androidx.activity:activity-compose:1.8.2")
    implementation("androidx.lifecycle:lifecycle-runtime-ktx:2.7.0")
    implementation("androidx.lifecycle:lifecycle-viewmodel-compose:2.7.0")

    val composeBom = platform("androidx.compose:compose-bom:2024.02.02")
    implementation(composeBom)
    implementation("androidx.compose.ui:ui")
    implementation("androidx.compose.ui:ui-graphics")
    implementation("androidx.compose.foundation:foundation")
    implementation("androidx.compose.material3:material3")
    implementation("androidx.compose.material:material-icons-extended")

    // Media3 ExoPlayer (áudio + vídeo HD + HLS + sessões de mídia)
    val media3Version = "1.3.1"
    implementation("androidx.media3:media3-exoplayer:$media3Version")
    implementation("androidx.media3:media3-exoplayer-hls:$media3Version")
    implementation("androidx.media3:media3-ui:$media3Version")
    implementation("androidx.media3:media3-session:$media3Version")

    // Rede e imagens assíncronas
    implementation("com.squareup.okhttp3:okhttp:4.12.0")
    implementation("io.coil-kt:coil-compose:2.6.0")
    implementation("org.jetbrains.kotlinx:kotlinx-coroutines-android:1.7.3")
}
