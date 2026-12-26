import 'package:flutter_test/flutter_test.dart';

import 'package:bintang_service/core/format.dart';

void main() {
  test('format rupiah', () {
    expect(rupiah(150000), 'Rp 150.000');
    expect(rupiah(0), 'Rp 0');
  });
}
