package com.bajajiconnect.app;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Intent;
import android.content.Context;
import android.location.Location;
import android.os.Build;
import android.os.IBinder;
import android.os.Looper;
import android.util.Log;
import androidx.core.app.NotificationCompat;
import com.google.android.gms.location.*;
import org.json.JSONObject;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class DriverLocationService extends Service {
    public static final String ACTION_START="com.bajajiconnect.app.START_DRIVER_WORK";
    public static final String ACTION_STOP="com.bajajiconnect.app.STOP_DRIVER_WORK";
    public static final String EXTRA_DEVICE_TOKEN="device_token";
    public static final String PREFS="bajajiconnect_work_mode";
    public static final String KEY_ACTIVE="active";
    private static final String KEY_TOKEN="device_token";
    private static final String CHANNEL="bajajiconnect_driver_active";
    private static final int NOTIFICATION_ID=4102;
    private static final String API_URL="https://aicah.kesug.com/api/live.php";
    private final ExecutorService network=Executors.newSingleThreadExecutor();
    private FusedLocationProviderClient fused;
    private LocationCallback callback;
    private String token="";
    private long lastPostAt=0L;

    @Override public void onCreate(){super.onCreate();fused=LocationServices.getFusedLocationProviderClient(this);createChannel();}

    @Override public int onStartCommand(Intent intent,int flags,int startId){
        String action=intent==null?ACTION_START:intent.getAction();
        if(ACTION_STOP.equals(action)){
            String supplied=intent==null?"":intent.getStringExtra(EXTRA_DEVICE_TOKEN);
            stopMode(supplied);
            return START_NOT_STICKY;
        }
        if(intent!=null){
            String supplied=intent.getStringExtra(EXTRA_DEVICE_TOKEN);
            if(supplied!=null&&supplied.matches("[a-f0-9]{64}"))token=supplied;
        }
        if(token.isEmpty())token=getSharedPreferences(PREFS,MODE_PRIVATE).getString(KEY_TOKEN,"");
        if(!token.matches("[a-f0-9]{64}")){stopSelf();return START_NOT_STICKY;}
        getSharedPreferences(PREFS,MODE_PRIVATE).edit().putBoolean(KEY_ACTIVE,true).putString(KEY_TOKEN,token).apply();
        startForeground(NOTIFICATION_ID,notification("Location inafuatiliwa hata app ikiwa imefungwa."));
        startUpdates();
        return START_STICKY;
    }

    private void startUpdates(){
        if(callback!=null)return;
        LocationRequest request=new LocationRequest.Builder(Priority.PRIORITY_HIGH_ACCURACY,2000L)
            .setMinUpdateIntervalMillis(1500L).setMinUpdateDistanceMeters(3f).setWaitForAccurateLocation(true).build();
        callback=new LocationCallback(){
            @Override public void onLocationResult(LocationResult result){
                if(result==null||result.getLastLocation()==null)return;
                Location loc=result.getLastLocation();
                if(!loc.hasAccuracy()||loc.getAccuracy()>100f)return;
                long now=System.currentTimeMillis();if(now-lastPostAt<5000L)return;lastPostAt=now;
                final double lat=loc.getLatitude(),lng=loc.getLongitude(),acc=loc.getAccuracy();
                final double bearing=loc.hasBearing()?loc.getBearing():-1;
                network.execute(()->send(token,lat,lng,acc,bearing,true));
                NotificationManager nm=getSystemService(NotificationManager.class);
                if(nm!=null)nm.notify(NOTIFICATION_ID,notification("Location live · Usahihi ±"+Math.round(acc)+"m"));
            }
        };
        try{fused.requestLocationUpdates(request,callback,Looper.getMainLooper()).addOnFailureListener(e->Log.e("BajajiConnect","GPS update failed",e));}
        catch(SecurityException e){Log.e("BajajiConnect","Location permission missing",e);stopSelf();}
    }

    private void send(String deviceToken,double lat,double lng,double accuracy,double heading,boolean online){
        HttpURLConnection c=null;
        try{
            c=(HttpURLConnection)new URL(API_URL).openConnection();
            c.setRequestMethod("POST");c.setConnectTimeout(10000);c.setReadTimeout(10000);c.setDoOutput(true);
            c.setRequestProperty("Content-Type","application/json; charset=utf-8");
            JSONObject data=new JSONObject();
            data.put("device_token",deviceToken);data.put("role","driver");data.put("action","location");data.put("online",online);
            if(online){data.put("lat",lat);data.put("lng",lng);data.put("accuracy",accuracy);if(heading>=0)data.put("heading",heading);}
            byte[] bytes=data.toString().getBytes(StandardCharsets.UTF_8);
            try(OutputStream out=c.getOutputStream()){out.write(bytes);}
            int status=c.getResponseCode();if(status<200||status>=300)Log.w("BajajiConnect","Location API HTTP "+status);
        }catch(Exception e){Log.w("BajajiConnect","Background location upload failed",e);}
        finally{if(c!=null)c.disconnect();}
    }

    private Notification notification(String message){
        Intent launch=getPackageManager().getLaunchIntentForPackage(getPackageName());
        PendingIntent pi=PendingIntent.getActivity(this,4102,launch,PendingIntent.FLAG_UPDATE_CURRENT|(Build.VERSION.SDK_INT>=23?PendingIntent.FLAG_IMMUTABLE:0));
        return new NotificationCompat.Builder(this,CHANNEL).setSmallIcon(getApplicationInfo().icon)
            .setContentTitle("BajajiConnect · ACTIVE").setContentText(message).setOngoing(true)
            .setCategory(NotificationCompat.CATEGORY_SERVICE).setPriority(NotificationCompat.PRIORITY_LOW).setContentIntent(pi).build();
    }

    private void createChannel(){
        if(Build.VERSION.SDK_INT>=Build.VERSION_CODES.O){
            NotificationChannel ch=new NotificationChannel(CHANNEL,"Dereva yuko Active",NotificationManager.IMPORTANCE_LOW);
            ch.setDescription("Location inaendelea kutumwa wakati app imefungwa.");
            getSystemService(NotificationManager.class).createNotificationChannel(ch);
        }
    }

    private void stopMode(String supplied){
        String actual=supplied!=null&&supplied.matches("[a-f0-9]{64}")?supplied:getSharedPreferences(PREFS,MODE_PRIVATE).getString(KEY_TOKEN,"");
        getSharedPreferences(PREFS,MODE_PRIVATE).edit().putBoolean(KEY_ACTIVE,false).remove(KEY_TOKEN).apply();
        if(actual.matches("[a-f0-9]{64}"))network.execute(()->send(actual,0,0,0,-1,false));
        stopUpdates();stopForeground(true);stopSelf();
    }
    private void stopUpdates(){if(callback!=null){try{fused.removeLocationUpdates(callback);}catch(Exception ignored){}callback=null;}}
    @Override public void onTaskRemoved(Intent rootIntent){super.onTaskRemoved(rootIntent);}
    @Override public void onDestroy(){stopUpdates();network.shutdown();super.onDestroy();}
    @Override public IBinder onBind(Intent intent){return null;}

    public static void stop(Context context,String token){
        Intent intent=new Intent(context,DriverLocationService.class);
        intent.setAction(ACTION_STOP);
        intent.putExtra(EXTRA_DEVICE_TOKEN,token);
        context.startService(intent);
    }
}