#!/usr/bin/env bash
# Usage: tool/build-release.sh https://your-host/api/v1
# Builds a signed release APK. Needs android/key.properties (see tool/make-upload-keystore.md).
# A throwaway rehearsal with the debug key: MAIGIDA_ALLOW_DEBUG_SIGNED_RELEASE=true tool/build-release.sh <https url>
set -euo pipefail
base="${1:-}"
case "$base" in
  https://*) ;;
  *) echo "Give the https API base, for example https://your-host/api/v1" >&2; exit 2 ;;
esac
cd "$(dirname "$0")/.."
flutter build apk --release --dart-define=MAIGIDA_API_BASE="$base"
echo "APK: build/app/outputs/flutter-apk/app-release.apk"
