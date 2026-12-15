package com.bajajiconnect.app;

import android.Manifest;
import android.content.Intent;
import android.os.Looper;

import com.getcapacitor.JSObject;
import com.getcapacitor.PermissionState;
import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;
import com.getcapacitor.annotation.CapacitorPlugin;
import com.getcapacitor.annotation.Permission;
import com.getcapacitor.annotation.PermissionCallback;
import com.google.android.gms.location.LocationCallback;
import com.google.android.gms.location.LocationRequest;
import com.google.android.gms.location.LocationResult;
import com.google.android.gms.location.LocationServices;
import com.google.android.gms.location.Priority;

import java.util.UUID;

@CapacitorPlugin(
    name = "NativeLocation",
    permissions = {
        @Permission(
            alias = "location",
            strings = {
                Manifest.permission.ACCESS_FINE_LOCATION,
                Manifest.permission.ACCESS_COARSE_LOCATION
            }
        )
    }
)
public class LocationPlugin extends Plugin {
    private LocationCallback activeCallback;
    private String activeWatchId;

    @PluginMethod
    public void startWatch(PluginCall call) {
        if (getPermissionState("location") != PermissionState.GRANTED) {
            requestPermissionForAlias("location", call, "locationPermissionCallback");
            return;
        }
        beginLocationUpdates(call);
    }

    @PermissionCallback
    private void locationPermissionCallback(PluginCall call) {
        if (getPermissionState("location") != PermissionState.GRANTED) {
            call.reject("Ruhusa ya GPS haijatolewa. Ruhusu Precise location kwa BajajiConnect.");
            return;
        }
        beginLocationUpdates(call);
    }

    @PluginMethod
    public void startWorkMode(PluginCall call) {
        String token = call.getString("deviceToken", "");
        if (token == null || !token.matches("[a-f0-9]{64}")) {
            call.reject("Utambulisho wa kifaa si sahihi.");
            return;
        }
        if (getPermissionState("location") != PermissionState.GRANTED) {
            call.reject("Ruhusu Precise Location kwanza ili Active iendelee app ikiwa imefungwa.");
            return;
        }
        Intent intent = new Intent(getContext(), DriverLocationService.class);
        intent.setAction(DriverLocationService.ACTION_START);
        intent.putExtra(DriverLocationService.EXTRA_DEVICE_TOKEN, token);
        try {
            androidx.core.content.ContextCompat.startForegroundService(getContext(), intent);
            JSObject result = new JSObject();
            result.put("active", true);
            call.resolve(result);
        } catch (Exception error) {
            call.reject("Android imeshindwa kuanzisha background location: " + error.getMessage(), error);
        }
    }

    @PluginMethod
    public void stopWorkMode(PluginCall call) {
        String token = call.getString("deviceToken", "");
        DriverLocationService.stop(getContext(), token == null ? "" : token);
        call.resolve();
    }

    @PluginMethod
    public void isWorkModeActive(PluginCall call) {
        boolean active = getContext().getSharedPreferences(DriverLocationService.PREFS, 0)
            .getBoolean(DriverLocationService.KEY_ACTIVE, false);
        JSObject result = new JSObject();
        result.put("active", active);
        call.resolve(result);
    }

    private void beginLocationUpdates(PluginCall call) {
        stopUpdates();
        final String watchId = UUID.randomUUID().toString();
        final LocationRequest request = new LocationRequest.Builder(
            Priority.PRIORITY_HIGH_ACCURACY, 1000L
        )
            .setMinUpdateIntervalMillis(750L)
            .setMinUpdateDistanceMeters(2f)
            .setWaitForAccurateLocation(true)
            .build();

        LocationCallback callback = new LocationCallback() {
            @Override
            public void onLocationResult(LocationResult result) {
                if (result == null || result.getLastLocation() == null) return;
                android.location.Location location = result.getLastLocation();
                JSObject payload = new JSObject();
                payload.put("latitude", location.getLatitude());
                payload.put("longitude", location.getLongitude());
                payload.put("accuracy", (double) location.getAccuracy());
                payload.put("heading", location.hasBearing() ? (double) location.getBearing() : null);
                payload.put("speed", location.hasSpeed() ? (double) location.getSpeed() : null);
                payload.put("timestamp", location.getTime());
                payload.put("provider", location.getProvider() == null ? "fused" : location.getProvider());
                notifyListeners("location", payload);
            }
        };

        activeCallback = callback;
        activeWatchId = watchId;
        try {
            LocationServices.getFusedLocationProviderClient(getActivity())
                .requestLocationUpdates(request, callback, Looper.getMainLooper())
                .addOnSuccessListener(unused -> {
                    JSObject result = new JSObject();
                    result.put("watchId", watchId);
                    call.resolve(result);
                })
                .addOnFailureListener(error -> {
                    stopUpdates();
                    call.reject("Android Fused Location haikuanzisha: " + error.getMessage(), error);
                });
        } catch (SecurityException error) {
            stopUpdates();
            call.reject("Ruhusa ya location haipo. Washa Precise location.", error);
        }
    }

    @PluginMethod
    public void stopWatch(PluginCall call) {
        String requestedId = call.getString("watchId");
        if (requestedId == null || requestedId.equals(activeWatchId)) stopUpdates();
        call.resolve();
    }

    private void stopUpdates() {
        if (activeCallback != null) {
            try {
                LocationServices.getFusedLocationProviderClient(getActivity())
                    .removeLocationUpdates(activeCallback);
            } catch (Exception ignored) {
            }
        }
        activeCallback = null;
        activeWatchId = null;
    }
}
