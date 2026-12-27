#!/bin/bash
# Archive the iPhone app and export the file App Store Connect gets. Stops if Sign in with Apple is missing from it.
# Usage: ios/archive.sh <output folder>      (does not upload anything)
set -euo pipefail
cd "$(dirname "$0")"
OUT="${1:?output folder}"; TEAM=33VUS67SXX; ID=com.nakilab.sipaw.app
BUILD=$(sed -n 's/.*CURRENT_PROJECT_VERSION = \([0-9]*\);.*/\1/p' SIPAW.xcodeproj/project.pbxproj | head -1)
ARCHIVE="$HOME/Library/Developer/Xcode/Archives/$(date +%F)/SIPAW build$BUILD.xcarchive"
mkdir -p "$OUT"
xcodebuild -project SIPAW.xcodeproj -scheme SIPAW -configuration Release -destination 'generic/platform=iOS' \
  -derivedDataPath "$OUT/dd" -archivePath "$ARCHIVE" archive CODE_SIGNING_ALLOWED=NO -quiet
# The team has no device for development signing, so the permissions are put in by hand; the export signs for the store.
P=/usr/libexec/PlistBuddy; ENT="$OUT/entitlements.plist"; cp SIPAW.entitlements "$ENT"
$P -c "Add :application-identifier string $TEAM.$ID" -c "Add :com.apple.developer.team-identifier string $TEAM" "$ENT"
codesign -f -s - --entitlements "$ENT" "$ARCHIVE/Products/Applications/SIPAW.app"
OPT="$OUT/options.plist"; rm -f "$OPT"
$P -c "Add :method string app-store-connect" -c "Add :destination string export" -c "Add :teamID string $TEAM" -c "Add :signingStyle string automatic" "$OPT" >/dev/null
rm -rf "$OUT/ipa" "$OUT/check"
xcodebuild -exportArchive -archivePath "$ARCHIVE" -exportOptionsPlist "$OPT" -exportPath "$OUT/ipa" -allowProvisioningUpdates -quiet
unzip -q "$OUT"/ipa/*.ipa -d "$OUT/check"
codesign -d --entitlements - --xml "$OUT/check/Payload/SIPAW.app" 2>/dev/null | grep -q com.apple.developer.applesignin \
  || { echo "STOP: the build has no Sign in with Apple permission. Do not upload it."; exit 1; }
echo "OK: build $BUILD has Sign in with Apple. Archive: $ARCHIVE"
