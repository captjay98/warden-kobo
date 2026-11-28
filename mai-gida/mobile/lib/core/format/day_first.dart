const _months = [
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

/// "12 Dec 2026": a date the way Nigerians write it, day first, whatever the phone's locale says.
String dayFirst(DateTime d) => '${d.day} ${_months[d.month - 1]} ${d.year}';

/// [dayFirst] of an ISO date string ("2026-12-12"), or null when it is missing or unreadable.
String? dayFirstIso(String? iso) {
  final d = iso == null ? null : DateTime.tryParse(iso);

  return d == null ? null : dayFirst(d);
}
