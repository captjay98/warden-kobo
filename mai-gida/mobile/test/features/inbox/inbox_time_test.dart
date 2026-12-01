import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_message.dart';

InboxMessage _at(String deliveredAt) => InboxMessage.fromJson({
  'id': 1,
  'kind': 'arrival_ask',
  'body': 'x',
  'delivered_at': deliveredAt,
  'unread': false,
});

void main() {
  test('a notice from today reads in Lagos time, whatever zone the parser uses', () {
    final lagos = DateTime.now().toUtc().add(const Duration(hours: 1));
    final utc = DateTime.utc(
      lagos.year,
      lagos.month,
      lagos.day,
      lagos.hour,
      lagos.minute,
    ).subtract(const Duration(hours: 1));
    final h = lagos.hour.toString().padLeft(2, '0');
    final m = lagos.minute.toString().padLeft(2, '0');

    expect(_at(utc.toIso8601String()).timeLabel, '$h:$m');
    // The server sends "+01" with a space; the same instant must read the same.
    final server =
        '${lagos.year.toString().padLeft(4, '0')}-${lagos.month.toString().padLeft(2, '0')}-${lagos.day.toString().padLeft(2, '0')} $h:$m:00+01';
    expect(_at(server).timeLabel, '$h:$m');
  });

  test('an older notice reads as its Lagos date, not the UTC one', () {
    // 23:30 UTC on 26 Nov is 00:30 on 27 Nov in Lagos.
    expect(_at('2026-11-26T23:30:00Z').timeLabel, '27 Nov');
  });
}
