package com.bajajiconnect.app

import android.Manifest
import android.os.Looper
import com.getcapacitor.JSObject
import com.getcapacitor.PermissionState
import com.getcapacitor.Plugin
import com.getcapacitor.PluginCall
import com.getcapacitor.PluginMethod
import com.getcapacitor.annotation.CapacitorPlugin
import com.getcapacitor.annotation.Permission
import com.getcapacitor.annotation.PermissionCallback
import com.google.android.gms.location.LocationCallback
import com.google.android.gms.location.LocationRequest
import com.google.android.gms.location.LocationResult
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.Priority
import java.util.UUID

@CapacitorPlugin(
    name = "NativeLocation",
    permissions = [
        Permission(
            alias = "location",
            strings = [Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION]
        )
    ]
)
class LocationPlugin : Plugin() {
    private var activeCallback: LocationCallback? = null
    private var activeWatchId: String? = null

    @PluginMethod
    fun startWatch(call: PluginCall) {
        if (getPermissionState("location") != PermissionState.GRANTED) {
            requestPermissionForAlias("location", call, "locationPermissionCallback")
            return
        }
        beginLocationUpdates(call)
    }

    @PermissionCallback
    private fun locationPermissionCallback(call: PluginCall) {
        if (getPermissionState("location") != PermissionState.GRANTED) {
            call.reject("Ruhusa ya GPS haijatolewa. Ruhusu Precise location kwa BajajiConnect.")
            return
        }
        beginLocationUpdates(call)
    }

    private fun beginLocationUpdates(call: PluginCall) {
        stopUpdates()
        val watchId = UUID.randomUUID().toString()
        val client = LocationServices.getFusedLocationProviderClient(activity)
        val request = LocationRequest.Builder(Priority.PRIORITY_HIGH_ACCURACY, 1000L)
            .setMinUpdateIntervalMillis(750L)
            .setMinUpdateDistanceMeters(2f)
            .setWaitForAccurateLocation(true)
            .build()

        val callback = object : LocationCallback() {
            override fun onLocationResult(result: LocationResult) {
                val location = result.lastLocation ?: return
                val payload = JSObject()
                payload.put("latitude", location.latitude)
                payload.put("longitude", location.longitude)
                payload.put("accuracy", location.accuracy.toDouble())
                payload.put("heading", if (location.hasBearing()) location.bearing.toDouble() else null)
                payload.put("speed", if (location.hasSpeed()) location.speed.toDouble() else null)
                payload.put("timestamp", location.time)
                payload.put("provider", location.provider ?: "fused")
                notifyListeners("location", payload)
            }
        }

        activeCallback = callback
        activeWatchId = watchId
        try {
            client.requestLocationUpdates(request, callback, Looper.getMainLooper())
                .addOnSuccessListener {
                    val result = JSObject()
                    result.put("watchId", watchId)
                    call.resolve(result)
                }
                .addOnFailureListener { error ->
                    stopUpdates()
                    call.reject("Android Fused Location haikuanzisha: ${error.message}", error)
                }
        } catch (error: SecurityException) {
            stopUpdates()
            call.reject("Ruhusa ya location haipo. Washa Precise location.", error)
        }
    }

    @PluginMethod
    fun stopWatch(call: PluginCall) {
        val requestedId = call.getString("watchId")
        if (requestedId == null || requestedId == activeWatchId) stopUpdates()
        call.resolve()
    }

    private fun stopUpdates() {
        val callback = activeCallback
        if (callback != null) {
            try {
                LocationServices.getFusedLocationProviderClient(activity).removeLocationUpdates(callback)
            } catch (_: Exception) {
            }
        }
        activeCallback = null
        activeWatchId = null
    }
}
