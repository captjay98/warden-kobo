// shortcut: the sandbox bank keys only; a live bank list replaces it.
const _names = {
  'access': 'Access Bank',
  'gtbank': 'GTBank',
  'zenith': 'Zenith Bank',
  'kuda': 'Kuda',
  'uba': 'UBA',
  'firstbank': 'First Bank',
};

const _mask = ' ••••';

/// "access ••••8821" or "Access Bank ••••8821" both become "Access Bank ••••8821".
/// Only a bare key is looked up, so a full name never gets a second "Bank".
String bankLabel(String raw) {
  final (name, last4) = bankLabelParts(raw);
  return last4 == null ? name : '$name$_mask$last4';
}

/// The bank name and the last four digits (null when the label has no mask).
(String, String?) bankLabelParts(String raw) {
  final i = raw.indexOf(_mask);
  final bank = i < 0 ? raw : raw.substring(0, i);
  final name = _names[bank.toLowerCase()] ?? bank;
  return (name, i < 0 ? null : raw.substring(i + _mask.length).trim());
}
