# BajajiConnect Android location shell

This Capacitor Android app opens the existing HTTPS BajajiConnect website and exposes Android's Google Play services Fused Location Provider to the website as `Capacitor.Plugins.NativeLocation`.

- Requests Android precise/coarse location permission at runtime.
- Streams fresh coordinates, reported accuracy, timestamp, heading and speed.
- The website keeps the existing browser geolocation fallback.
- The website only accepts a position as verified when the reported accuracy is 100 metres or better.

The debug APK is built by the GitHub Actions workflow **Build BajajiConnect Android APK**. It is not a Play Store release and is not signed for production distribution. Location streaming in this first APK is while the app is active; continuous background tracking needs a separately implemented Android foreground service and persistent notification.
