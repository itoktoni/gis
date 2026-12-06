import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';

import '../core/api.dart';
import '../core/theme.dart';
import '../models.dart';
import '../widgets/common.dart';

/// Tab Peta — port Peta.svelte (flutter_map + OSM, tanpa API key).
class PetaPage extends StatefulWidget {
  final Api api;
  const PetaPage({super.key, required this.api});

  @override
  State<PetaPage> createState() => _PetaPageState();
}

class _PetaPageState extends State<PetaPage> {
  List<KunjunganSpot> _spots = [];
  bool _offline = false;
  final _map = MapController();

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final d = await widget.api.fetch('/absensi/kunjungan');
      final l = (d is Map ? (d['data'] ?? []) : d) as List? ?? [];
      final pts = <KunjunganSpot>[];
      for (var i = 0; i < l.length; i++) {
        final p = l[i] as Map<String, dynamic>;
        final la = (p['lat'] ?? p['latitude']) as num?;
        final ln = (p['lng'] ?? p['longitude']) as num?;
        if (la == null || ln == null) continue;
        pts.add(KunjunganSpot(
          nama: (p['nama'] ?? p['kebun'] ?? 'Titik ${i + 1}').toString(),
          daerah: (p['daerah'] ?? 'Kalteng').toString(),
          desc: (p['catatan'] ?? p['tanggal'] ?? 'Titik kunjungan lapangan.').toString(),
          lat: la.toDouble(),
          lng: ln.toDouble(),
        ));
      }
      if (pts.isEmpty) throw Exception('empty');
      if (mounted) setState(() => _spots = pts);
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _offline = true;
        _spots = [
          const KunjunganSpot(
              nama: 'Blok A-12',
              daerah: 'Divisi 1',
              desc: 'Contoh titik — hubungkan API untuk data live.',
              lat: -2.15,
              lng: 113.85),
          KunjunganSpot(
              nama: 'Blok B-07',
              daerah: 'Divisi 2',
              desc: 'Contoh titik — hubungkan API untuk data live.',
              lat: -2.28,
              lng: 114.0),
          KunjunganSpot(
              nama: 'Blok C-03',
              daerah: 'Divisi 1',
              desc: 'Contoh titik — hubungkan API untuk data live.',
              lat: -2.1,
              lng: 114.1),
        ];
      });
    }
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
          const Text('Peta Kebun Hari Ini',
              style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold)),
          Text(
              '${_spots.isNotEmpty && !_offline ? '${_spots.length} titik live dari server' : '${_spots.length} titik contoh'} · Kalimantan Tengah',
              style: const TextStyle(fontSize: 15, color: PtColors.mute)),
          if (_offline) ...[
            const SizedBox(height: 22),
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                    colors: [PtColors.sea800, PtColors.sea700]),
                borderRadius: BorderRadius.circular(16),
              ),
              child: const Row(children: [
                Icon(Icons.satellite_alt, size: 28, color: Color(0xFFFF6666)),
                SizedBox(width: 12),
                Expanded(
                  child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Mode Offline',
                            style: TextStyle(
                                fontSize: 18,
                                fontWeight: FontWeight.bold,
                                color: Colors.white)),
                        Text('Peta tampil contoh. Atur URL & token di Setting untuk titik live.',
                            style: TextStyle(fontSize: 14, color: PtColors.sea200)),
                      ]),
                ),
              ]),
            ),
          ],
          const SizedBox(height: 22),
          const SectionTitle('Angka Peta'),
          const SizedBox(height: 12),
          Row(children: [
            Expanded(
              child: MetricCard(
                icon: Icons.location_on,
                iconColor: PtColors.sea600,
                label: 'Titik Aktif',
                big: '${_spots.length}',
                sub: 'Titik kunjungan',
              ),
            ),
            const SizedBox(width: 12),
            const Expanded(
              child: MetricCard(
                icon: Icons.grid_on,
                iconColor: PtColors.mute,
                label: 'Blok',
                big: '3',
                sub: 'Blok terpantau',
              ),
            ),
          ]),
          const SizedBox(height: 22),
          const SectionTitle('Sebaran Blok'),
          const SizedBox(height: 12),
          ClipRRect(
            borderRadius: BorderRadius.circular(16),
            child: SizedBox(
              height: 320,
              child: FlutterMap(
                mapController: _map,
                options: MapOptions(
                  initialCenter: _spots.isNotEmpty
                      ? LatLng(_spots.first.lat, _spots.first.lng)
                      : const LatLng(-2.2, 113.9),
                  initialZoom: 8,
                ),
                children: [
                  TileLayer(
                    urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                    userAgentPackageName: 'id.co.agrosawit.palmtrack',
                  ),
                  MarkerLayer(
                    markers: _spots
                        .map((s) => Marker(
                              point: LatLng(s.lat, s.lng),
                              width: 40,
                              height: 40,
                              child: const Icon(Icons.location_on,
                                  size: 36, color: PtColors.ruby500),
                            ))
                        .toList(),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 22),
          SectionTitle('Daftar Titik', trailing: 'Menampilkan ${_spots.length} titik'),
          const SizedBox(height: 12),
          ..._spots.map((s) => Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: Card(
                  child: Padding(
                    padding: const EdgeInsets.all(18),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const StatusBadge(status: 'selesai', label: 'Terpantau'),
                            Text(s.daerah,
                                style: const TextStyle(
                                    fontSize: 12, color: PtColors.mute)),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Text(s.nama,
                            style: const TextStyle(
                                fontSize: 17, fontWeight: FontWeight.bold)),
                        Text(s.desc,
                            style: const TextStyle(color: PtColors.mute)),
                      ],
                    ),
                  ),
                ),
              )),
        ],
      ),
    );
  }
}
