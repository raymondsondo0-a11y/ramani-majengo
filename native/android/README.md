# PRIMONIZER BAJAJI Android location service

The Capacitor Android app opens the hosted PRIMONIZER BAJAJI website and exposes Android Fused Location through `Capacitor.Plugins.NativeLocation`.

## Driver Active Mode

- When the driver turns Active ON from the Android app, the website starts `DriverLocationService` as an Android location foreground service.
- The service displays an ongoing Android notification and uploads fresh, accurate driver locations while the WebView/browser screen is backgrounded or the app task is swiped away.
- The service uses `START_STICKY` so Android may recreate it after reclaiming the app process.
- Switching the website UI to the passenger screen must not stop this service.
- Active Mode is stopped only when the driver explicitly switches OFFLINE in the driver controls.
- Android force-stop, revoked location permission, disabled device location, or vendor battery restrictions can still stop background work. Android does not allow an app to override a user force-stop.

## Permissions and notifications

The driver must grant precise location and allow notifications for the ongoing foreground-service indicator. Web push notifications also require the driver to enable notifications and grant Android notification permission.

The debug APK is built by the GitHub Actions workflow **Build BajajiConnect Android APK**. It is a debug build, not a Play Store production-signed release.
