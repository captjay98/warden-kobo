import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/config/app_config.dart';

String base({
  String defined = '',
  bool web = false,
  bool release = true,
  bool local = false,
}) => AppConfig.resolveApiBase(
  defined: defined,
  web: web,
  release: release,
  allowCleartextLocal: local,
);

void main() {
  test('release refuses http, in plain words', () {
    expect(
      () => base(defined: 'http://api.example.com/api/v1'),
      throwsA(
        isA<StateError>().having((e) => e.message, 'message', contains('plain http')),
      ),
    );
    expect(() => base(), throwsStateError, reason: 'the 127.0.0.1 default');
  });

  test('loopback http needs the explicit local flag', () {
    expect(() => base(defined: 'http://localhost:8210/api/v1'), throwsStateError);
    expect(
      base(defined: 'http://localhost:8210/api/v1', local: true),
      'http://localhost:8210/api/v1',
    );
    expect(
      () => base(defined: 'http://api.example.com/api/v1', local: true),
      throwsStateError,
    );
  });

  test('https, the relative web base, and debug builds pass', () {
    expect(base(defined: 'https://x.invalid/api/v1'), 'https://x.invalid/api/v1');
    expect(base(web: true), '/api/v1');
    expect(base(release: false), 'http://127.0.0.1:8000/api/v1');
  });
}
