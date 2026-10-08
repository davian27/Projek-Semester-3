plugins {
    id("com.android.application")
}

android {
    namespace = "id.sifara.attendance"
    compileSdk = 36

    defaultConfig {
        applicationId = "id.sifara.attendance"
        minSdk = 23
        targetSdk = 35
        versionCode = 1
        versionName = "1.2.1"
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
}

dependencies {
    val cameraX = "1.6.2"
    implementation("androidx.appcompat:appcompat:1.8.0")
    implementation("androidx.camera:camera-camera2:$cameraX")
    implementation("androidx.camera:camera-lifecycle:$cameraX")
    implementation("androidx.camera:camera-view:$cameraX")
    implementation("androidx.exifinterface:exifinterface:1.4.2")
}
