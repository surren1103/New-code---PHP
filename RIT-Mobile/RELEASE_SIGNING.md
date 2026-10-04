# Android release signing

**Current state: NOT SIGNED FOR RELEASE.** No production keystore exists. `app/build.gradle.kts` signs release builds with the DEBUG key when `android/key.properties` is absent, so the current `*-release.apk` / `*-release.aab` in `dist/` are NOT store-ready and must not be uploaded. No keystore or password has been created or invented.

## What is required
1. Decide who owns the upload key (RIT IT). Generate a keystore per app on a secure machine (never in the repository), e.g.
   `keytool -genkeypair -v -keystore rit-staff-upload.jks -alias <alias> -keyalg RSA -keysize 2048 -validity 10000`
   (same for `rit-admin-upload.jks`). Choose the passwords yourself; store the keystore and passwords in a password manager and back them up (losing the key means losing the ability to update the app, unless Play App Signing is used).
2. Prefer Play App Signing (Google holds the app signing key; you keep an upload key).
3. In each app copy `android/key.properties.example` to `android/key.properties` and fill in the real values (`storeFile`, `storePassword`, `keyAlias`, `keyPassword`).
4. Build: `flutter build appbundle --release` in `rit_staff` and `rit_admin`. Verify the signature: `apksigner verify --print-certs app-release.apk` (must not show "Android Debug").
5. Record the certificate SHA-256 fingerprints in an internal document.

## Git safety
`key.properties`, `*.jks`, `*.keystore` are ignored by `RIT-Mobile/.gitignore`. Only `key.properties.example` (placeholders) is committed.

## Still blocked
Signed release validation against production is BLOCKED until production is available and a real keystore exists.
