import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_message.dart';
import 'package:maigida_mobile/features/inbox/presentation/inbox_screen.dart';
import 'package:maigida_mobile/features/web/presentation/today_board.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:material_ui/material_ui.dart';

/// The `/inbox` route: two panes at 600 dp and up, the phone's screen below.
class InboxRoute extends StatelessWidget {
  const InboxRoute({super.key});

  @override
  Widget build(BuildContext context) => LayoutClass.ofContext(context).isWide
      ? const InboxWorkspace()
      : const InboxScreen();
}

/// "Rent received" for `transfer`, and so on. A kind the app does not know is shown as the server wrote it.
String kindLabel(String kind) => switch (kind) {
  'arrival' => 'Keys ready',
  'arrival_ask' => 'Keys question',
  'deadline' => 'Deadlines',
  'blocked' => 'Held back',
  'dispute' => 'Disputes',
  'otp' => 'Codes',
  'transfer' => 'Transfers',
  _ => kind.isEmpty ? 'Notice' : '${kind[0].toUpperCase()}${kind.substring(1)}',
};

/// Inbox with a list on the left (a kind filter and the unread count) and the notice on the right. A filter reads
/// only that kind, and the server marks only the notices it sends as read.
class InboxWorkspace extends ConsumerStatefulWidget {
  const InboxWorkspace({super.key});

  @override
  ConsumerState<InboxWorkspace> createState() => _InboxWorkspaceState();
}

class _InboxWorkspaceState extends ConsumerState<InboxWorkspace> {
  String? _kind;
  int? _selected;
  Set<String> _kinds = {};

  @override
  Widget build(BuildContext context) {
    final workspace = LayoutClass.ofContext(context) == LayoutClass.workspace;
    final view = ref.watch(inboxViewProvider(_kind));
    final data = view.value;
    if (data != null && _kind == null) {
      _kinds = {for (final m in data.page.messages) m.kind};
    }
    final list = _ListPane(
      view: view,
      kinds: _kinds,
      kind: _kind,
      selected: _selected,
      onKind: (k) => setState(() {
        _kind = k;
        _selected = null;
      }),
      onSelect: (id) => setState(() => _selected = id),
      onRetry: () => ref.invalidate(inboxViewProvider(_kind)),
    );
    InboxMessage? open;
    for (final m in data?.page.messages ?? const <InboxMessage>[]) {
      if (m.id == _selected) {
        open = m;
      }
    }
    final detail = _DetailPane(message: open);
    if (workspace) {
      return Padding(
        padding: const EdgeInsets.fromLTRB(Space.s5, 0, Space.s5, 0),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SizedBox(width: 430, child: list),
            const SizedBox(width: Space.s5),
            Expanded(child: detail),
          ],
        ),
      );
    }
    if (open != null) {
      return Column(
        children: [
          Align(
            alignment: Alignment.centerLeft,
            child: TextButton.icon(
              key: const Key('inbox-back'),
              onPressed: () => setState(() => _selected = null),
              icon: const Icon(Icons.arrow_back),
              label: const Text('All notices'),
            ),
          ),
          Expanded(child: detail),
        ],
      );
    }
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: Space.s5),
      child: list,
    );
  }
}

class _ListPane extends StatelessWidget {
  const _ListPane({
    required this.view,
    required this.kinds,
    required this.kind,
    required this.selected,
    required this.onKind,
    required this.onSelect,
    required this.onRetry,
  });

  final AsyncValue<dynamic> view;
  final Set<String> kinds;
  final String? kind;
  final int? selected;
  final ValueChanged<String?> onKind;
  final ValueChanged<int> onSelect;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    final data = view.value;
    final msgs =
        (data?.page.messages ?? const <InboxMessage>[]) as List<InboxMessage>;
    final unread = data == null ? 0 : data.unreadCount as int;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(bottom: Space.s3),
          child: Semantics(
            liveRegion: true,
            child: Text(
              data == null
                  ? 'Opening your inbox…'
                  : (unread == 0 ? 'Nothing new' : '$unread unread'),
              key: const Key('inbox-unread'),
              style: const TextStyle(fontFamily: 'Besley', fontSize: 20),
            ),
          ),
        ),
        Wrap(
          spacing: Space.s2,
          runSpacing: Space.s2,
          children: [
            ChoiceChip(
              key: const Key('inbox-kind-all'),
              label: const Text('All'),
              selected: kind == null,
              onSelected: (_) => onKind(null),
            ),
            for (final k in ({...kinds, ?kind}).toList()..sort())
              ChoiceChip(
                key: Key('inbox-kind-$k'),
                label: Text(kindLabel(k)),
                selected: kind == k,
                onSelected: (_) => onKind(k),
              ),
          ],
        ),
        const SizedBox(height: Space.s4),
        Expanded(
          child: view.hasError && !view.isLoading
              ? _Centered(
                  key: const Key('inbox-error'),
                  text: view.error is ApiFailure
                      ? (view.error as ApiFailure).message
                      : 'Could not load your inbox.',
                  action: OutlinedButton(
                    key: const Key('inbox-retry'),
                    style: compactOutlined,
                    onPressed: onRetry,
                    child: const Text('Try again'),
                  ),
                )
              : data == null
              ? const _Centered(key: Key('inbox-loading'), text: 'Loading…')
              : msgs.isEmpty
              ? _Centered(
                  key: const Key('inbox-empty'),
                  text: kind == null
                      ? 'No messages yet. Alerts and SMS notices arrive here.'
                      : 'No ${kindLabel(kind!).toLowerCase()} notices.',
                )
              : Material(
                  color: t.paper,
                  shape: RoundedRectangleBorder(
                    side: BorderSide(color: t.hair),
                    borderRadius: BorderRadius.circular(TubaliTokens.rLg),
                  ),
                  clipBehavior: Clip.antiAlias,
                  child: ListView.separated(
                    padding: const EdgeInsets.only(bottom: Space.dockSafe),
                    itemCount: msgs.length,
                    separatorBuilder: (_, _) =>
                        Divider(height: 1, color: t.hair),
                    itemBuilder: (context, i) => _Row(
                      message: msgs[i],
                      selected: msgs[i].id == selected,
                      onTap: () => onSelect(msgs[i].id),
                    ),
                  ),
                ),
        ),
      ],
    );
  }
}

class _Row extends StatelessWidget {
  const _Row({
    required this.message,
    required this.selected,
    required this.onTap,
  });

  final InboxMessage message;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    return Semantics(
      selected: selected,
      child: RingInkWell(
        key: Key('inbox-row-${message.id}'),
        onTap: onTap,
        focusColor: t.brandSoft,
        hoverColor: t.brandSoft.withValues(alpha: 0.5),
        child: Container(
          color: selected ? t.brandSoft : null,
          padding: const EdgeInsets.all(Space.s4),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SizedBox(
                width: 16,
                child: message.unread
                    ? Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Container(
                          key: const Key('unread-dot'),
                          width: 8,
                          height: 8,
                          decoration: BoxDecoration(
                            color: t.brandInk,
                            shape: BoxShape.circle,
                          ),
                        ),
                      )
                    : null,
              ),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        if (message.isArrivalAsk) ...[
                          Icon(
                            Icons.key_outlined,
                            key: const Key('arrival-ask-icon'),
                            size: 16,
                            color: t.brandInk,
                          ),
                          const SizedBox(width: 6),
                        ],
                        Expanded(
                          child: Text(
                            message.title,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: message.unread
                                  ? FontWeight.w700
                                  : FontWeight.w600,
                              color: message.unread ? t.ink : t.muted,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: Space.s1),
                    Text(
                      message.body,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 13, color: t.muted),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: Space.s2),
              Text(
                message.timeLabel,
                style: TextStyle(
                  fontFamily: 'IBM Plex Mono',
                  fontSize: 11,
                  color: t.muted,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _DetailPane extends StatelessWidget {
  const _DetailPane({required this.message});

  final InboxMessage? message;

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    final m = message;
    if (m == null) {
      return Center(
        child: Text(
          'Pick a notice to read it here',
          key: const Key('inbox-pick'),
          style: TextStyle(fontFamily: 'Besley', fontSize: 20, color: t.muted),
        ),
      );
    }
    return SingleChildScrollView(
      padding: const EdgeInsets.only(bottom: Space.dockSafe),
      child: Container(
        key: const Key('inbox-detail'),
        padding: const EdgeInsets.all(Space.s5),
        decoration: BoxDecoration(
          color: t.paper,
          border: Border.all(color: t.hair),
          borderRadius: BorderRadius.circular(TubaliTokens.rLg),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              kindLabel(m.kind),
              style: TextStyle(fontSize: 12, color: t.muted),
            ),
            const SizedBox(height: Space.s2),
            Text(
              m.title,
              style: const TextStyle(fontFamily: 'Besley', fontSize: 24),
            ),
            const SizedBox(height: Space.s1),
            Text(
              m.timeLabel,
              style: TextStyle(
                fontFamily: 'IBM Plex Mono',
                fontSize: 12,
                color: t.muted,
              ),
            ),
            const SizedBox(height: Space.s4),
            Text(m.body, style: const TextStyle(fontSize: 15, height: 1.5)),
            const SizedBox(height: Space.s5),
            Text(
              'This is a simulated SMS: no real message was sent.',
              style: TextStyle(fontSize: 12, color: t.muted),
            ),
          ],
        ),
      ),
    );
  }
}

class _Centered extends StatelessWidget {
  const _Centered({super.key, required this.text, this.action});

  final String text;
  final Widget? action;

  @override
  Widget build(BuildContext context) => Align(
    alignment: Alignment.topLeft,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(text, style: TextStyle(color: context.tubali.muted)),
        if (action != null) ...[const SizedBox(height: Space.s3), action!],
      ],
    ),
  );
}
