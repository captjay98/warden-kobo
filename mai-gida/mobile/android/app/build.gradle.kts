import java.util.Properties

plugins {
    id("com.android.application")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

// Release signing: android/key.properties (gitignored) holds storeFile, storePassword, keyAlias, keyPassword.
// Without it a release build fails, unless MAIGIDA_ALLOW_DEBUG_SIGNED_RELEASE=true is set (rehearsal only).
val keyProps = Properties()
val keyPropsFile = rootProject.file("key.properties")
if (keyPropsFile.exists()) {
    keyPropsFile.inputStream().use { keyProps.load(it) }
}
val allowDebugSigned = System.getenv("MAIGIDA_ALLOW_DEBUG_SIGNED_RELEASE") == "true" ||
    project.findProperty("MAIGIDA_ALLOW_DEBUG_SIGNED_RELEASE") == "true"

android {
    namespace = "ng.maigida.maigida_mobile"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    defaultConfig {
        applicationId = "ng.maigida.maigida_mobile"
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    signingConfigs {
        if (keyPropsFile.exists()) {
            create("release") {
                keyAlias = keyProps.getProperty("keyAlias")
                keyPassword = keyProps.getProperty("keyPassword")
                storeFile = file(keyProps.getProperty("storeFile"))
                storePassword = keyProps.getProperty("storePassword")
            }
        }
    }

    buildTypes {
        release {
            signingConfig = when {
                keyPropsFile.exists() -> signingConfigs.getByName("release")
                allowDebugSigned -> signingConfigs.getByName("debug")
                else -> null
            }
        }
    }
}

// Fail a release build with a clear message when there is no signing key and no explicit debug-key opt-in.
gradle.taskGraph.whenReady {
    val releasing = allTasks.any { it.name.contains("Release", ignoreCase = true) && it.project == project }
    if (releasing && !keyPropsFile.exists() && !allowDebugSigned) {
        throw GradleException(
            "No release signing key. Create android/key.properties (see mai-gida/mobile/tool/make-upload-keystore.md). " +
                "For a throwaway rehearsal only, set MAIGIDA_ALLOW_DEBUG_SIGNED_RELEASE=true to sign with the debug key."
        )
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
