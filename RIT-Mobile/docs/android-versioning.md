# Android versioning (RIT Staff)

Current version: **1.0.0+1** (version name `1.0.0`, build number `1`). Application ID: `com.rit.staff`.

## Single source of truth
The version is set in one place: `version:` in `rit_staff/pubspec.yaml`. Flutter derives both Android values from it at build time, so do not edit them in Gradle or the manifest.

| Field | Where it comes from | Meaning |
|---|---|---|
| `version:` `MAJOR.MINOR.PATCH+BUILD` | `rit_staff/pubspec.yaml` | the only place to edit |
| Android `versionName` | the part before `+` | shown to users in Play Store and settings |
| Android `versionCode` | the part after `+` | integer Google Play uses to order releases |
| AAB / APK | built from the above | the bundle carries both values |

(`build.gradle.kts` uses `flutter.versionName` / `flutter.versionCode`; the app also shows the version on the login screen and About card.)

## Rules
- **Version name** is user-visible: `MAJOR` for incompatible or large changes, `MINOR` for new features, `PATCH` for fixes.
- **Build number** must increase with every build uploaded to Google Play, even if the version name does not change.
- **Never reuse** a build number that was uploaded to any Play track (Google rejects it, and it cannot be recovered).
- Do not keep a second copy of the version anywhere. `rit_admin` has its own `pubspec.yaml` version and is versioned separately.

## Examples
`1.0.0+1` first release, `1.0.1+2` fix, `1.1.0+3` new feature, `2.0.0+4` major change.

## Release steps (versioning part)
1. Edit `version:` in `rit_staff/pubspec.yaml` (raise the build number).
2. Run `flutter analyze` and `flutter test`.
3. Build (see `android-release.md`).
4. Commit the version change, then tag the commit.

## Git tags
Format `vMAJOR.MINOR.PATCH`: `v1.0.0`, `v1.0.1`, `v1.1.0`. If two builds share a version name, make the tag unambiguous by adding the build, for example `v1.0.0+2`. Staff and admin apps are versioned separately; prefix admin tags with `admin-` if they are ever tagged.
