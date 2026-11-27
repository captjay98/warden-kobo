/// Display-only Naira formatting for Flutter screens (MG-R11.4, R7.4).
///
/// The Laravel API sends an honest Naira string (`*_display`) beside every `*_minor` integer-kobo
/// field, and screens prefer the server's string. These helpers exist only for the few payloads that
/// carry a bare `*_minor` (the quote-check blocked-fee total) or for a form where the member types an
/// amount in Naira. They format and convert display input — they never touch ledger arithmetic and
/// never print the word "kobo".
abstract final class Naira {
  /// "₦340,000" from `34_000_000` kobo. Groups thousands with commas; no decimals (whole Naira only).
  static String fromMinor(int minor) {
    final negative = minor < 0;
    final whole = (minor.abs() ~/ 100).toString();
    final grouped = _group(whole);

    return '${negative ? '-' : ''}₦$grouped';
  }

  /// An integer Naira amount (as the member typed it) turned into integer kobo — the only shape the
  /// API accepts (R4.1). Returns null for anything that is not a non-negative whole Naira amount.
  static int? minorFromNairaInput(String input) {
    final cleaned = input.replaceAll(',', '').replaceAll('₦', '').trim();
    if (cleaned.isEmpty || !RegExp(r'^\d+$').hasMatch(cleaned)) {
      return null;
    }
    final naira = int.tryParse(cleaned);
    return naira == null ? null : naira * 100;
  }

  static String _group(String digits) {
    final buffer = StringBuffer();
    for (var i = 0; i < digits.length; i++) {
      if (i > 0 && (digits.length - i) % 3 == 0) {
        buffer.write(',');
      }
      buffer.write(digits[i]);
    }

    return buffer.toString();
  }
}
