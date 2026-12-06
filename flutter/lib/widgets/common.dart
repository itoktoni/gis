import 'package:flutter/material.dart';

import '../core/theme.dart';

/// Badge status — b-red / b-warn / b-ok + ikon.
class StatusBadge extends StatelessWidget {
  final String status;
  final String label;
  const StatusBadge({super.key, required this.status, required this.label});

  @override
  Widget build(BuildContext context) {
    Color bg, fg;
    IconData icon;
    switch (status) {
      case 'selesai':
        bg = PtColors.sea50;
        fg = PtColors.sea800;
        icon = Icons.check_circle;
        break;
      case 'proses':
        bg = const Color(0xFFFDF3E3);
        fg = const Color(0xFF9A6200);
        icon = Icons.autorenew;
        break;
      default:
        bg = PtColors.ruby100;
        fg = PtColors.ruby800;
        icon = Icons.error;
    }
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(999)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        Icon(icon, size: 18, color: fg),
        const SizedBox(width: 6),
        Text(label, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: fg)),
      ]),
    );
  }
}

/// Kartu metrik 2-kolom (Angka Kebun / Angka Peta).
class MetricCard extends StatelessWidget {
  final IconData icon;
  final Color iconColor;
  final String label, big;
  final String sub;
  final Color bigColor;
  final VoidCallback? onTap;
  const MetricCard({
    super.key,
    required this.icon,
    required this.iconColor,
    required this.label,
    required this.big,
    this.sub = '',
    this.bigColor = PtColors.ink,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final body = Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: PtColors.card,
        border: Border.all(color: PtColors.line),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(children: [
            Icon(icon, size: 18, color: iconColor),
            const SizedBox(width: 6),
            Expanded(
              child: Text(label,
                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: iconColor)),
            ),
          ]),
          const SizedBox(height: 10),
          Text(big,
              style: TextStyle(
                  fontSize: 27,
                  fontWeight: FontWeight.bold,
                  color: bigColor == PtColors.ink ? PtColors.ink : bigColor)),
          Text(sub, style: const TextStyle(fontSize: 13, color: PtColors.mute)),
        ],
      ),
    );
    if (onTap == null) return body;
    return InkWell(borderRadius: BorderRadius.circular(16), onTap: onTap, child: body);
  }
}

class SectionTitle extends StatelessWidget {
  final String title;
  final String? trailing;
  const SectionTitle(this.title, {super.key, this.trailing});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(title, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
        if (trailing != null)
          Text(trailing!, style: const TextStyle(fontSize: 12, color: PtColors.mute)),
      ],
    );
  }
}

/// Baris info "Caption + nilai" (pengganti pola "Label: nilai").
class InfoRow extends StatelessWidget {
  final IconData icon;
  final Color iconColor;
  final String caption, value;
  final bool highlight;
  const InfoRow({
    super.key,
    required this.icon,
    required this.caption,
    required this.value,
    this.iconColor = PtColors.sea700,
    this.highlight = false,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: highlight ? PtColors.sea50 : PtColors.mauve50,
        border: highlight ? Border.all(color: PtColors.sea200) : null,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 20, color: highlight ? PtColors.sea800 : iconColor),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(caption.toUpperCase(),
                    style: const TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w800,
                        color: PtColors.mute,
                        letterSpacing: 0.5)),
                const SizedBox(height: 2),
                Text(value, style: const TextStyle(fontSize: 13.5, height: 1.4)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

void toast(BuildContext context, String msg, {bool ok = false}) {
  ScaffoldMessenger.of(context).showSnackBar(SnackBar(
    content: Text(msg),
    backgroundColor: ok ? PtColors.sea700 : null,
  ));
}
