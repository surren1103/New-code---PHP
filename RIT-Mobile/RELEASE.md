# Release

STATUS: PRE-PRODUCTION. Not store-ready: no release keystore exists; production API not deployed.

1. Set up real signing first: see `RELEASE_SIGNING.md`.
2. `flutter build appbundle --release` (Play Store) or `flutter build apk --release --split-per-abi`.
3. Production origin is the compiled default; release builds ignore `RIT_ORIGIN`. Never ship `*-LOCAL-TLS-TEST-debug.apk`.
4. Before shipping: deploy the HRMS release and `mobile_api/`, then test a real staff and admin sign-in on production.

Outputs: `*/build/app/outputs/flutter-apk/app-release.apk`, `*/build/app/outputs/bundle/release/app-release.aab`; copies in `dist/` (git-ignored) with `SHA256SUMS.txt`.
