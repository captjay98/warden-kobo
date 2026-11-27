import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'file_saver.dart';

final fileSaverProvider = Provider<FileSaver>((ref) => createFileSaver());
