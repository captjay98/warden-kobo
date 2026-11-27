import 'letting_view.dart';

/// The three plain-language deed highlights the tenant reads before signing (MG-R9.3c).
///
/// The wording mirrors the app's deterministic `TemplateDeedExplainer` so the tenant sees the same
/// three sentences in English, Hausa or Nigerian Pidgin as the server would word them. Amounts are
/// never computed here — they are the server's own Naira display strings, substituted in.
enum DeedLocale {
  en('English'),
  ha('Hausa'),
  pcm('Pidgin');

  const DeedLocale(this.label);

  /// The button label on the language toggle.
  final String label;

  /// The `locale` value the API expects (matches `DeedExplainerInterface`).
  String get code => name;
}

abstract final class DeedHighlights {
  static List<String> forLocale(LettingView letting, DeedLocale locale) {
    final terms = <String, String>{
      ':total': letting.totalHoldDisplay,
      ':agency': letting.agencyFeeDisplay,
      ':legal': letting.legalFeeDisplay,
      ':caution': letting.cautionDisplay,
    };
    return _templates[locale]!
        .map(
          (line) => terms.entries.fold(
            line,
            (acc, e) => acc.replaceAll(e.key, e.value),
          ),
        )
        .toList(growable: false);
  }

  static const Map<DeedLocale, List<String>> _templates = {
    DeedLocale.en: [
      'MaiGida holds :total until you confirm the keys at the flat — the landlord is not paid before that.',
      "The agent's fee is :agency, the legal fee :legal and the caution :caution. Nothing else is added at handover.",
      'If you reject the flat at handover, all :total comes back to you and the agent gets nothing.',
    ],
    DeedLocale.ha: [
      'MaiGida na rike :total har sai ka tabbatar da maballin gidan — ba a biyan mai gida kafin haka.',
      "Kudin dillali :agency ne, na shari'a :legal, na amana kuma :caution. Ba a kara wani kudi a wajen mikar maballi.",
      'Idan ka ki gidan a wajen mikar maballi, duk :total zai dawo gare ka, dillalin kuma ba zai sami komai ba.',
    ],
    DeedLocale.pcm: [
      'MaiGida dey hold :total until you see and collect the keys for the flat — landlord no dey collect before that.',
      'Agent fee na :agency, legal fee na :legal, caution na :caution. Nothing else dey join for handover.',
      'If you reject the flat at handover, the whole :total come back to you and the agent go collect zero.',
    ],
  };
}
