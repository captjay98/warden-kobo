# Make the upload keystore (owner only)

An agent must never create or see this password. Run this yourself, once, on your own machine.

```
keytool -genkeypair -v -keystore ~/maigida-upload.jks -storetype JKS -keyalg RSA -keysize 2048 \
  -validity 10000 -alias maigida-upload
```

`keytool` asks for the passwords and your name. Choose strong passwords and keep the `.jks` and the passwords in a password manager, with a backup. Losing this key means you can no longer update the app on Google Play.

Then create `mai-gida/mobile/android/key.properties` (it is gitignored, so it stays on your machine):

```
storeFile=/Users/you/maigida-upload.jks
storePassword=<the store password>
keyAlias=maigida-upload
keyPassword=<the key password>
```

Build with `mai-gida/mobile/tool/build-release.sh https://your-host/api/v1`.

Never commit the `.jks`, `key.properties` or a password. Never paste them into a chat.

iOS: `ios/Runner/Info.plist` keeps App Transport Security at its default (HTTPS only). No iOS build exists yet; signing there needs your Apple team in Xcode.
