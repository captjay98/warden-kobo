import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_message.dart';

void main() {
  test(
    'the server title with the place wins, the kind name is the fallback',
    () {
      final withPlace = InboxMessage.fromJson({
        'id': 1,
        'kind': 'arrival',
        'body': 'Inspect the flat first.',
        'delivered_at': '2027-01-01T14:05:00+01:00',
        'unread': true,
        'title': 'Keys ready at Barnawa GRA',
      });
      final old = InboxMessage.fromJson({
        'id': 2,
        'kind': 'arrival',
        'body': 'x',
        'delivered_at': '',
        'unread': false,
      });

      expect(withPlace.title, 'Keys ready at Barnawa GRA');
      expect(old.title, 'Keys ready');
    },
  );
}
