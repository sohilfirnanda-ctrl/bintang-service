// Menyiapkan folder android/ setelah "flutter create":
// izin internet, koneksi ke laptop, tautan WhatsApp, nama, ikon, dan layar awal hitam.
// Aman dijalankan berkali-kali. Jalankan dari folder mobile: dart run tool/siapkan_android.dart
import 'dart:io';

const _utama = 'android/app/src/main';

void main() {
  final manifest = File('$_utama/AndroidManifest.xml');
  if (!manifest.existsSync()) {
    stderr.writeln('Folder android belum ada. Jalankan SETUP-FLUTTER.bat terlebih dahulu.');
    exit(1);
  }
  manifest.writeAsStringSync(siapkanManifest(manifest.readAsStringSync()));

  // Pemeriksaan lint rilis dilewati: gagal di Java 17 karena salah satu library Android
  final gradle = File('android/app/build.gradle.kts');
  if (gradle.existsSync() && !gradle.readAsStringSync().contains('checkReleaseBuilds')) {
    gradle.writeAsStringSync(gradle.readAsStringSync().replaceFirst(
        RegExp(r'^android \{', multiLine: true), 'android {\n    lint {\n        checkReleaseBuilds = false\n    }'));
  }

  // Layar awal hitam supaya tidak ada kedipan putih sebelum logo muncul
  for (final folder in ['drawable', 'drawable-v21']) {
    final f = File('$_utama/res/$folder/launch_background.xml');
    if (!f.existsSync()) continue;
    f.writeAsStringSync(f
        .readAsStringSync()
        .replaceAll('@android:color/white', '@android:color/black')
        .replaceAll('?android:colorBackground', '@android:color/black'));
  }

  for (final ukuran in ['mdpi', 'hdpi', 'xhdpi', 'xxhdpi', 'xxxhdpi']) {
    final tujuan = File('$_utama/res/mipmap-$ukuran/ic_launcher.png');
    tujuan.parent.createSync(recursive: true);
    File('assets/ikon/$ukuran.png').copySync(tujuan.path);
  }
  stdout.writeln('Folder android sudah disiapkan.');
}

String siapkanManifest(String isi) {
  var s = isi;
  if (!s.contains('android.permission.INTERNET')) {
    s = s.replaceFirst('<application', '<uses-permission android:name="android.permission.INTERNET"/>\n    <application');
  }
  if (!s.contains('usesCleartextTraffic')) {
    s = s.replaceFirst('<application', '<application\n        android:usesCleartextTraffic="true"');
  }
  if (!s.contains('android:scheme="https"')) {
    const tautan = '<intent>\n            <action android:name="android.intent.action.VIEW"/>\n'
        '            <data android:scheme="https"/>\n        </intent>';
    s = s.contains('<queries>')
        ? s.replaceFirst('<queries>', '<queries>\n        $tautan')
        : s.replaceFirst('</manifest>', '    <queries>\n        $tautan\n    </queries>\n</manifest>');
  }
  return s.replaceFirst('android:label="bintang_service"', 'android:label="Bintang Service"');
}
