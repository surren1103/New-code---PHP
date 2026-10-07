# Android release signing (RIT Staff)

**Current state: NOT SIGNED FOR RELEASE.** No production keystore exists. When `rit_staff/android/key.properties` is absent, `app/build.gradle.kts` signs the `release` build type with the **debug key**.

> A debug-signed APK or AAB is for internal testing only. It must NOT be described as Play Store production-ready and must not be uploaded as a production release.

## Who owns the key
**RIT IT must create and control the production keystore.** This repository and its tooling never generate, hold or commit production keys or passwords.

## What RIT IT must provide
- the upload keystore file (`.jks`)
- key alias
- keystore password
- key password
- the secure place it is stored and backed up (password manager / vault), with named owners

Losing the upload key makes updates difficult. Prefer **Play App Signing**: Google holds the app signing key and RIT keeps only an upload key, which can be reset through Play support.

## How a keystore is created (done by RIT IT, outside this repository)
```
keytool -genkeypair -v -keystore <file>.jks -alias <alias> -keyalg RSA -keysize 2048 -validity 10000
```
Choose and store the passwords yourself. Record the certificate SHA-256 fingerprint in an internal document.

## Local release build with the real key
Copy `rit_staff/android/key.properties.example` to `rit_staff/android/key.properties` (git-ignored) and fill `storeFile`, `storePassword`, `keyAlias`, `keyPassword`. Then `flutter build appbundle --release`. Verify with `apksigner verify --print-certs` that the certificate is not "Android Debug".

## Jenkins / CI (future)
- Store the keystore as a Jenkins "Secret file" credential and the passwords as "Secret text" credentials.
- In the build step, write `key.properties` into the workspace from those credentials, build, then delete the file; never echo secrets.
- Mask credentials in logs and do not archive `key.properties` or the keystore as build artifacts.
- Upload to Google Play stays a manual or separately approved step.

## Git safety
`RIT-Mobile/.gitignore` already ignores `key.properties`, `*.jks`, `*.keystore`, `*.pem`, `*.key` and `dist/`. Only `key.properties.example` (placeholders) is committed. Never put passwords, tokens or keys in documentation.
