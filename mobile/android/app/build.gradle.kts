import java.util.Properties

plugins {
    id("com.android.application")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

// Release signing: android/key.properties (never committed) or the CI environment.
val keyProps = Properties().apply {
    val f = rootProject.file("key.properties")
    if (f.exists()) f.inputStream().use { load(it) }
}
fun signing(name: String, env: String): String? = keyProps.getProperty(name) ?: System.getenv(env)

// Firebase (phone alerts) without google-services.json: the IDs come from the CI variables.
// They are written as the same Android resources the Google plugin would make, so alerts also work while the app is closed.
fun env(name: String): String = System.getenv(name) ?: ""
fun com.android.build.api.dsl.ProductFlavor.firebase(appIdVar: String) {
    val appId = env(appIdVar)
    if (env("FB_API_KEY").isEmpty() || appId.isEmpty()) return
    resValue("string", "google_api_key", env("FB_API_KEY"))
    resValue("string", "google_app_id", appId)
    resValue("string", "gcm_defaultSenderId", env("FB_SENDER_ID"))
    resValue("string", "project_id", env("FB_PROJECT_ID"))
}

android {
    namespace = "com.unicorntravelandtourism.unigo"
    // 37+: needed by flutter_local_notifications / androidx.core (phone alerts). Phones supported are set by minSdk.
    compileSdk = maxOf(flutter.compileSdkVersion, 37)
    ndkVersion = flutter.ndkVersion

    compileOptions {
        // Needed by flutter_local_notifications (phone alerts).
        isCoreLibraryDesugaringEnabled = true
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    buildFeatures {
        resValues = true
    }

    defaultConfig {
        applicationId = "com.unicorntravelandtourism.unigo"
        minSdk = maxOf(flutter.minSdkVersion, 23)
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    // One codebase, two Play Store apps.
    flavorDimensions += "app"
    productFlavors {
        create("passenger") {
            dimension = "app"
            applicationId = "com.unicorntravelandtourism.unigo"
            resValue("string", "app_name", "UniGo")
            firebase("FB_APP_ID_PASSENGER")
        }
        create("pilot") {
            dimension = "app"
            applicationId = "com.unicorntravelandtourism.unigo.pilot"
            resValue("string", "app_name", "UniGo Pilot")
            firebase("FB_APP_ID_PILOT")
        }
    }

    signingConfigs {
        create("release") {
            val store = signing("storeFile", "UNIGO_KEYSTORE_PATH")
            if (store != null) {
                storeFile = file(store)
                storePassword = signing("storePassword", "UNIGO_KEYSTORE_PASSWORD")
                keyAlias = signing("keyAlias", "UNIGO_KEY_ALIAS")
                keyPassword = signing("keyPassword", "UNIGO_KEY_PASSWORD")
            }
        }
    }

    buildTypes {
        release {
            val rel = signingConfigs.getByName("release")
            // Without a keystore (e.g. a quick local test) fall back to debug keys; Play uploads need the real key.
            signingConfig = if (rel.storeFile != null) rel else signingConfigs.getByName("debug")
            isMinifyEnabled = true
            isShrinkResources = true
            proguardFiles(getDefaultProguardFile("proguard-android-optimize.txt"), "proguard-rules.pro")
        }
    }
}

kotlin {
    compilerOptions {
        jvmTarget = org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17
    }
}

flutter {
    source = "../.."
}

dependencies {
    coreLibraryDesugaring("com.android.tools:desugar_jdk_libs:2.1.4")
}
