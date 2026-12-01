/// The member's own clean inbox (Screen 22, R24). One page of their own messages, newest first.
class InboxMessage {
  const InboxMessage({
    required this.id,
    required this.kind,
    required this.body,
    required this.deliveredAt,
    required this.unread,
    this.serverTitle,
  });

  final int id;
  final String kind;
  final String body;
  final String deliveredAt;
  final bool unread;

  /// The server's title with the place ("Keys ready at Barnawa GRA"); null from an older server.
  final String? serverTitle;

  factory InboxMessage.fromJson(Map<String, dynamic> json) => InboxMessage(
    id: json['id'] is int
        ? json['id'] as int
        : int.tryParse('${json['id']}') ?? 0,
    kind: (json['kind'] ?? '').toString(),
    body: (json['body'] ?? '').toString(),
    deliveredAt: (json['delivered_at'] ?? '').toString(),
    unread: json['unread'] == true,
    serverTitle: json['title']?.toString(),
  );

  /// The mock's bold line above the body. The API sends only a kind and the notice text, so the
  /// title is the kind's plain name.
  String get title => (serverTitle?.isNotEmpty ?? false)
      ? serverTitle!
      : switch (kind) {
          'arrival' => 'Keys ready',
          'arrival_ask' => 'Did the keys get handed over?',
          'deadline' => 'A deadline passed',
          'blocked' => 'Payment held back',
          'dispute' => 'Dispute update',
          'otp' => 'Verification code',
          _ => 'Notice',
        };

  /// The question sent when the keys are marked ready (kind `arrival_ask`).
  bool get isArrivalAsk => kind == 'arrival_ask';

  /// "14:05" today, otherwise "26 Nov" — plain words, no jargon.
  String get timeLabel {
    final parsed = DateTime.tryParse(deliveredAt);
    if (parsed == null) {
      return '';
    }
    // Lagos wall time (UTC+1, no daylight saving), not the UTC hour the parser returns and not the device zone.
    const lagos = Duration(hours: 1);
    final at = parsed.toUtc().add(lagos);
    final now = DateTime.now().toUtc().add(lagos);
    final isToday =
        at.year == now.year && at.month == now.month && at.day == now.day;
    if (isToday) {
      final h = at.hour.toString().padLeft(2, '0');
      final m = at.minute.toString().padLeft(2, '0');
      return '$h:$m';
    }
    const months = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'May',
      'Jun',
      'Jul',
      'Aug',
      'Sep',
      'Oct',
      'Nov',
      'Dec',
    ];
    return '${at.day} ${months[at.month - 1]}';
  }
}

/// One page of the inbox plus whether more pages exist.
class InboxPage {
  const InboxPage({required this.messages, required this.hasMore});

  final List<InboxMessage> messages;
  final bool hasMore;

  int get unreadCount => messages.where((m) => m.unread).length;

  factory InboxPage.fromJson(Map<String, dynamic> json) {
    final raw = json['messages'];
    final messages = raw is List
        ? raw
              .whereType<Map<String, dynamic>>()
              .map(InboxMessage.fromJson)
              .toList()
        : const <InboxMessage>[];
    return InboxPage(messages: messages, hasMore: json['has_more'] == true);
  }
}
