package id.sch.binainsanpalu.eportal;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.content.ContentResolver;
import android.media.AudioAttributes;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import com.getcapacitor.BridgeActivity;

public class MainActivity extends BridgeActivity {
    public static final String GROW_ONE_CHANNEL_ID = "grow_one_channel";
    public static final String SILENT_CHANNEL_ID = "silent_channel";

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        createNotificationChannels();
    }

    private void createNotificationChannels() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) {
            return;
        }
        NotificationManager manager = getSystemService(NotificationManager.class);
        if (manager == null) {
            return;
        }

        Uri soundUri = Uri.parse(ContentResolver.SCHEME_ANDROID_RESOURCE + "://" + getPackageName() + "/raw/grow_one");
        AudioAttributes audioAttributes = new AudioAttributes.Builder()
            .setUsage(AudioAttributes.USAGE_NOTIFICATION)
            .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
            .build();

        NotificationChannel growOneChannel = new NotificationChannel(
            GROW_ONE_CHANNEL_ID,
            "Notifikasi Portal BIP",
            NotificationManager.IMPORTANCE_HIGH
        );
        growOneChannel.setDescription("Notifikasi real-time Portal BIP dengan suara Grow One");
        growOneChannel.setSound(soundUri, audioAttributes);
        growOneChannel.enableVibration(true);
        growOneChannel.setVibrationPattern(new long[]{0, 200, 100, 200});
        growOneChannel.setLockscreenVisibility(Notification.VISIBILITY_PUBLIC);
        manager.createNotificationChannel(growOneChannel);

        NotificationChannel silentChannel = new NotificationChannel(
            SILENT_CHANNEL_ID,
            "Notifikasi Senyap Portal BIP",
            NotificationManager.IMPORTANCE_LOW
        );
        silentChannel.setSound(null, null);
        silentChannel.enableVibration(false);
        manager.createNotificationChannel(silentChannel);
    }
}
