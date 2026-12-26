import 'package:bintang_service/screens/pengaturan_server_screen.dart';
import 'package:bintang_service/server_store.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../tool/siapkan_android.dart';

void main() {
  test('alamat server dirapikan otomatis', () {
    expect(ServerStore.normalisasi('192.168.1.5'), 'http://192.168.1.5:8000');
    expect(ServerStore.normalisasi(' http://192.168.1.5:8000/api/ '), 'http://192.168.1.5:8000');
    expect(ServerStore.normalisasi('10.0.2.2:8000'), 'http://10.0.2.2:8000');
    expect(ServerStore.normalisasi('https://bengkel.example.com/'), 'https://bengkel.example.com');
  });

  test('manifest Android mendapat izin internet satu kali saja', () {
    const asli = '<manifest>\n    <application android:label="bintang_service">\n    </application>\n</manifest>';
    final hasil = siapkanManifest(asli);
    expect(hasil, contains('android.permission.INTERNET'));
    expect(hasil, contains('android:label="Bintang Service"'));
    expect(siapkanManifest(hasil), hasil);
  });

  testWidgets('layar alamat server menampilkan tombol utama', (tester) async {
    tester.view.physicalSize = const Size(800, 1600);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const MaterialApp(home: PengaturanServerScreen(pertamaKali: true)));
    await tester.pumpAndSettle();
    expect(find.text('Tes Koneksi'), findsOneWidget);
    expect(find.text('Simpan & Buka Aplikasi'), findsOneWidget);
  });
}
