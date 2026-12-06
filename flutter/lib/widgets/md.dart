import 'package:flutter/material.dart';

import '../core/theme.dart';

/// Renderer Markdown ringan — port dari md() di capacitor Kebun.svelte.
/// Menyembunyikan bagian statistik/lampiran/pola-berulang, tabel jadi kartu list.
class MdBody extends StatelessWidget {
  final String source;
  const MdBody(this.source, {super.key});

  static final _skipHeading = RegExp(r'pola\s+berulang', caseSensitive: false);
  static final _skipPara = RegExp(r'^\s*(statistik\s+laporan|lampiran)\b', caseSensitive: false);

  List<String> _filtered() {
    final kept = <String>[];
    var skipping = false;
    for (final ln in source.split('\n')) {
      final t = ln.trim();
      if (RegExp(r'^#{1,3}\s').hasMatch(t)) {
        skipping = _skipHeading.hasMatch(t.replaceFirst(RegExp(r'^#+\s*'), ''));
        if (skipping) continue;
        kept.add(ln);
        continue;
      }
      if (skipping) {
        if (t.isEmpty || RegExp(r'^\d+[.)]\s+').hasMatch(t) || RegExp(r'^[-*]\s+').hasMatch(t)) continue;
        skipping = false;
        kept.add(ln);
        continue;
      }
      if (_skipPara.hasMatch(t.replaceAll(RegExp(r'[*_]'), ''))) continue;
      kept.add(ln);
    }
    return kept;
  }

  static bool _isTableRow(String l) => RegExp(r'^\|.*\|\s*$').hasMatch(l.trim());
  static bool _isSepRow(String l) => l.contains('-') && RegExp(r'^\|?[\s:|\-]+\|?$').hasMatch(l.trim());

  List<InlineSpan> _inline(String t) {
    final out = <InlineSpan>[];
    final re = RegExp(r'\*\*([^*]+)\*\*');
    var last = 0;
    for (final m in re.allMatches(t)) {
      if (m.start > last) out.add(TextSpan(text: t.substring(last, m.start)));
      out.add(TextSpan(text: m.group(1), style: const TextStyle(fontWeight: FontWeight.bold)));
      last = m.end;
    }
    if (last < t.length) out.add(TextSpan(text: t.substring(last)));
    return out;
  }

  @override
  Widget build(BuildContext context) {
    final rows = _filtered();
    final widgets = <Widget>[];
    var i = 0;
    List<Widget>? listItems;
    bool listOrdered = false;

    void closeList() {
      if (listItems != null) {
        widgets.add(
          Padding(
            padding: const EdgeInsets.only(left: 20),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, spacing: 4, children: listItems!),
          ),
        );
        listItems = null;
      }
    }

    Widget bullet(bool ordered, int n, String text) => Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(ordered ? '$n. ' : '•  ', style: const TextStyle(fontSize: 14)),
            Expanded(child: Text.rich(TextSpan(children: _inline(text)), style: const TextStyle(fontSize: 14))),
          ],
        );

    while (i < rows.length) {
      final t = rows[i].trim();
      if (_isTableRow(rows[i]) && i + 1 < rows.length && _isSepRow(rows[i + 1])) {
        closeList();
        final head = t.substring(1, t.lastIndexOf('|')).split('|').map((c) => c.trim()).toList();
        final cards = <Widget>[];
        i += 2;
        while (i < rows.length && _isTableRow(rows[i]) && !_isSepRow(rows[i])) {
          final tt = rows[i].trim();
          final dc = tt.substring(1, tt.lastIndexOf('|')).split('|').map((c) => c.trim()).toList();
          final cells = <Widget>[];
          for (var k = 0; k < dc.length; k++) {
            if (k > 0) cells.add(const Divider(height: 17));
            cells.add(Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text((k < head.length ? head[k] : 'Kolom ${k + 1}').toUpperCase(),
                    style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: PtColors.mute, letterSpacing: 0.5)),
                const SizedBox(height: 2),
                Text.rich(TextSpan(children: _inline(dc[k].isEmpty ? '—' : dc[k])),
                    style: const TextStyle(fontSize: 13.5, height: 1.5)),
              ],
            ));
          }
          cards.add(Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFF8F5F7),
              border: Border.all(color: PtColors.line),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: cells),
          ));
          i++;
        }
        widgets.add(Column(spacing: 8, children: cards));
        continue;
      }
      final h = RegExp(r'^(#{1,3})\s').firstMatch(t);
      if (h != null) {
        closeList();
        widgets.add(Padding(
          padding: const EdgeInsets.only(top: 6),
          child: Text(
            t.replaceFirst(RegExp(r'^#+\s*'), ''),
            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: PtColors.sea800),
          ),
        ));
      } else if (RegExp(r'^\d+[.)]\s+').hasMatch(t)) {
        if (listItems == null || !listOrdered) {
          closeList();
          listItems = [];
          listOrdered = true;
        }
        listItems!.add(bullet(true, listItems!.length + 1, t.replaceFirst(RegExp(r'^\d+[.)]\s+'), '')));
      } else if (RegExp(r'^[-*]\s+').hasMatch(t)) {
        if (listItems == null || listOrdered) {
          closeList();
          listItems = [];
          listOrdered = false;
        }
        listItems!.add(bullet(false, 0, t.replaceFirst(RegExp(r'^[-*]\s+'), '')));
      } else if (t.isEmpty) {
        closeList();
      } else {
        closeList();
        widgets.add(Text.rich(TextSpan(children: _inline(t)),
            style: const TextStyle(fontSize: 14, height: 1.55)));
      }
      i++;
    }
    closeList();
    return Column(crossAxisAlignment: CrossAxisAlignment.start, spacing: 8, children: widgets);
  }
}
