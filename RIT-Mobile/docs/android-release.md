# Android build and release (RIT Staff)

Application: **RIT Staff**, ID `com.rit.staff`, version `1.0.0+1` (see `android-versioning.md`). All commands run in `RIT-Mobile/rit_staff`.

> **The current AAB is NOT Play Store production-ready.** Until official RIT release signing is configured (`android-signing.md`), release builds are debug-signed and suitable for internal testing only. Nothing here publishes to Google Play.

## Commands
| Purpose | Command |
|---|---|
| Development run | `flutter run` (use `--dart-define=RIT_ORIGIN=<test server>` only for debug/profile builds) |
| Checks before any build | `flutter analyze` and `flutter test` (also in `../rit_core`) |
| Internal APK | `flutter build apk --release` |
| Internal AAB | `flutter build appbundle --release` |

## Outputs
- APK: `build/app/outputs/flutter-apk/app-release.apk`
- AAB: `build/app/outputs/bundle/release/app-release.aab`

## Configuration
Release builds always use the production origin `https://cis.ritchennai.edu.in` (compiled in); `RIT_ORIGIN` is ignored in release, and cleartext HTTP is disabled. Never ship `*-LOCAL-TLS-TEST-debug.apk`.

## Stale artifacts in `dist/`
`RIT-Mobile/dist/` holds builds from 4 Oct 2026 (staff and admin, debug, LOCAL-TLS-TEST, release APK and AAB). They predate the 6 Oct Help and attendance work and are debug-signed. `dist/` is git-ignored, so there is no tracked artifact policy; these files are left in place, not deleted, and should not be distributed.

## Release checklist (summary)
1. Raise the version/build in `pubspec.yaml`; analyze and test pass.
2. Official RIT keystore configured; signature verified as not debug.
3. Build the AAB; check package ID, label (`RIT Staff`), version, permissions (INTERNET only).
4. Upload to the Play **Internal testing** track first; test on real devices against production.
5. Promote to production only after approval. Tag the release commit (`v1.0.0`).
