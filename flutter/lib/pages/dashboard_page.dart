import 'package:flutter/material.dart';

import '../core/api.dart';
import '../core/theme.dart';
import '../models.dart';
import '../widgets/common.dart';

/// Tab Beranda — port Dashboard.svelte
class DashboardPage extends StatefulWidget {
  final Api api;
  final void Function(int tab) onGoto;
  const DashboardPage({super.key, required this.api, required this.onGoto});

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  int aktif = 0, total = 0, selesai = 0;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final d = await widget.api.fetch('/masalah');
      final l = ((d is Map ? d['data'] : d) as List?) ?? [];
      final rows = l.map((e) => Laporan.fromJson(e as Map<String, dynamic>)).toList();
      if (!mounted) return;
      setState(() {
        total = rows.length;
        aktif = rows.where((x) => x.status != 'selesai').length;
        selesai = rows.where((x) => x.status == 'selesai').length;
      });
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Row(children: [
          Icon(Icons.forest, color: PtColors.sea800),
          SizedBox(width: 10),
          Text('PalmTrack BOD',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: PtColors.sea800)),
        ]),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 20, 16, 130),
        children: [
          const Text('Laporan Kebun Hari Ini',
              style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold)),
          Text('Pembaruan terakhir pukul 09.00 WIB · $aktif laporan aktif',
              style: const TextStyle(fontSize: 15, color: PtColors.mute)),
          const SizedBox(height: 22),
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                  colors: [PtColors.sea800, PtColors.sea700],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight),
              borderRadius: BorderRadius.circular(16),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(children: [
                  const Icon(Icons.warning, size: 28, color: Color(0xFFFF6666)),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text('$aktif Kasus Perlu Perhatian',
                          style: const TextStyle(
                              fontSize: 18, fontWeight: FontWeight.bold, color: Colors.white)),
                      const Text('Laporan aktif yang tercatat dari lapangan.',
                          style: TextStyle(fontSize: 14, color: PtColors.sea200)),
                    ]),
                  ),
                ]),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.white,
                        foregroundColor: PtColors.sea800,
                        minimumSize: const Size.fromHeight(48)),
                    onPressed: () => widget.onGoto(1),
                    child: const Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [Text('Lihat Kebun Bermasalah '), Icon(Icons.arrow_downward)]),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 22),
          const SectionTitle('Angka Penting Bulan Ini'),
          const SizedBox(height: 12),
          GridView.count(
            crossAxisCount: 2,
            crossAxisSpacing: 12,
            mainAxisSpacing: 12,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            childAspectRatio: 0.95,
            children: [
              const MetricCard(
                icon: Icons.agriculture,
                iconColor: PtColors.sea600,
                label: 'Total Panen',
                big: '91%',
                sub: '24.810 Ton terkirim',
              ),
              MetricCard(
                icon: Icons.gavel,
                iconColor: PtColors.ruby500,
                label: 'Kasus',
                big: '$aktif Kasus',
                sub: 'Menunggu tindak lanjut · ketuk',
                bigColor: PtColors.ruby500,
                onTap: () => widget.onGoto(3),
              ),
            ],
          ),
          const SizedBox(height: 22),
          const SectionTitle('Ringkasan Laporan'),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('$total Laporan Tercatat',
                      style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 4),
                  Text('$selesai selesai · $aktif masih aktif. Buka menu Laporan untuk daftar lengkap.',
                      style: const TextStyle(color: PtColors.mute)),
                  const SizedBox(height: 10),
                  InkWell(
                    onTap: () => widget.onGoto(3),
                    child: const Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text('Buka Daftar Laporan',
                            style: TextStyle(
                                fontWeight: FontWeight.w600, color: PtColors.sea800)),
                        Icon(Icons.arrow_forward, color: PtColors.sea800),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
