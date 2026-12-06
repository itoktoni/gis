import 'package:flutter/material.dart';

import '../core/api.dart';
import '../core/theme.dart';
import '../models.dart';
import '../widgets/common.dart';
import '../widgets/md.dart';

/// Tab Kebun — port Kebun.svelte (daftar + filter + detail + Summary AI + log).
class KebunPage extends StatefulWidget {
  final Api api;
  final VoidCallback? onOpenPeta;
  const KebunPage({super.key, required this.api, this.onOpenPeta});

  @override
  State<KebunPage> createState() => _KebunPageState();
}

class _KebunPageState extends State<KebunPage> {
  List<KebunSummary> _list = [];
  String _q = '', _f = 'all', _fKab = '';
  bool _offline = false;
  KebunSummary? _sel;
  KebunDetail? _info;
  bool _loadingInfo = false, _showZero = false;
  List<Laporan> _logs = [];
  bool _loadingLogs = false;
  int _logLimit = 5, _openId = 0;
  Map<String, dynamic>? _aiSummary;
  bool _aiLoading = false;
  String _aiMsg = '';

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final d = await widget.api.fetch('/kebun/summary');
      final l = ((d is Map ? d['data'] : d) as List?) ?? [];
      if (l.isEmpty) throw Exception('empty');
      if (!mounted) return;
      setState(() => _list = l.map((e) => KebunSummary.fromJson(e as Map<String, dynamic>)).toList());
    } catch (_) {
      if (!mounted) return;
      setState(() => _offline = true);
    }
  }

  List<KebunSummary> get _shown => _list.where((e) {
        if (_f == 'urgent' && !e.bermasalah) return false;
        if (_f == 'normal' && e.bermasalah) return false;
        if (_fKab.isNotEmpty && (e.kabupaten ?? 'Lainnya') != _fKab) return false;
        if (_q.isNotEmpty && !e.name.toLowerCase().contains(_q.toLowerCase())) return false;
        return true;
      }).toList();

  int get _nAktif => _list.where((e) => e.bermasalah).length;
  double get _totDikelola => _list.fold(0, (a, e) => a + (e.luasDikelola ?? 0));
  double get _totAreal => _list.fold(0, (a, e) => a + (e.totalAreal ?? 0));

  Map<String, int> get _perKab {
    final m = <String, int>{};
    for (final e in _list) {
      final k = (e.kabupaten?.isNotEmpty ?? false) ? e.kabupaten! : 'Lainnya';
      m[k] = (m[k] ?? 0) + 1;
    }
    return m;
  }

  Future<void> _buka(KebunSummary k) async {
    setState(() {
      _sel = k;
      _logs = [];
      _loadingLogs = true;
      _aiSummary = null;
      _aiMsg = '';
      _info = null;
      _loadingInfo = true;
      _showZero = false;
      _openId = 0;
      _logLimit = 5;
    });
    try {
      final d = await widget.api.fetch('/masalah?kebun_id=${k.id}');
      final l = ((d is Map ? d['data'] : d) as List?) ?? [];
      if (mounted) {
        setState(() {
          _logs = l.map((e) => Laporan.fromJson(e as Map<String, dynamic>)).toList();
          _loadingLogs = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loadingLogs = false);
    }
    try {
      final s = await widget.api.fetch('/kebun/${k.id}/summary');
      if (mounted) setState(() => _aiSummary = (s is Map ? s['data'] : null) as Map<String, dynamic>?);
    } catch (_) {}
    try {
      final d2 = await widget.api.fetch('/kebun/${k.id}');
      if (mounted && d2 is Map && d2['data'] is Map) {
        final m = Map<String, dynamic>.from(d2['data'] as Map);
        setState(() {
          _info = KebunDetail(id: k.id, name: k.name, raw: {..._selToMap(k), ...m});
          _loadingInfo = false;
        });
      } else if (mounted) {
        setState(() {
          _info = KebunDetail(id: k.id, name: k.name, raw: _selToMap(k));
          _loadingInfo = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _info = KebunDetail(id: k.id, name: k.name, raw: _selToMap(k));
          _loadingInfo = false;
        });
      }
    }
  }

  Map<String, dynamic> _selToMap(KebunSummary k) => {
        'id': k.id,
        'name': k.name,
        'pt': k.pt,
        'distrik': k.distrik,
        'kabupaten': k.kabupaten,
        'keterangan': k.keterangan,
        'luas_dikelola': k.luasDikelola,
        'total_areal': k.totalAreal,
      };

  Future<void> _buatSummary() async {
    if (_sel == null) return;
    setState(() {
      _aiLoading = true;
      _aiMsg = '';
    });
    try {
      final s = await widget.api.fetch('/kebun/${_sel!.id}/summary', method: 'POST', body: {});
      if (!mounted) return;
      setState(() {
        _aiSummary = (s is Map ? s['data'] : null) as Map<String, dynamic>?;
        _aiMsg = '✓ ${(s is Map ? s['message'] : null) ?? 'Summary tersimpan.'}';
      });
    } catch (_) {
      if (mounted) setState(() => _aiMsg = 'Gagal membuat summary.');
    }
    if (mounted) setState(() => _aiLoading = false);
  }

  void _tutup() => setState(() {
        _sel = null;
        _logs = [];
        _info = null;
        _aiSummary = null;
      });

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: _sel != null ? IconButton(icon: const Icon(Icons.arrow_back), onPressed: _tutup) : null,
        title: const Row(children: [
          Icon(Icons.forest, color: PtColors.sea800),
          SizedBox(width: 10),
          Text('PalmTrack BOD',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: PtColors.sea800)),
        ]),
      ),
      body: _sel == null ? _listView() : _detailView(),
    );
  }

  // ----------------------------- DAFTAR -----------------------------
  Widget _listView() {
    final perKab = _perKab.entries.toList()..sort((a, b) => b.value.compareTo(a.value));
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 20, 16, 130),
      children: [
        Text('Ringkasan Kebun',
            style: const TextStyle(fontSize: 28, fontWeight: FontWeight.bold)),
        Text('${_list.length} kebun · $_nAktif perlu perhatian',
            style: const TextStyle(fontSize: 15, color: PtColors.mute)),
        const SizedBox(height: 22),
        const SectionTitle('Angka Kebun'),
        const SizedBox(height: 12),
        GridView.count(
          crossAxisCount: 2,
          crossAxisSpacing: 12,
          mainAxisSpacing: 12,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          childAspectRatio: 0.92,
          children: [
            MetricCard(
              icon: Icons.forest,
              iconColor: PtColors.sea600,
              label: 'Total Kebun',
              big: '${_list.length}',
              sub: 'Terdaftar · ketuk untuk reset',
              onTap: () => setState(() {
                _f = 'all';
                _fKab = '';
              }),
            ),
            MetricCard(
              icon: Icons.warning,
              iconColor: PtColors.ruby500,
              label: 'Perlu Perhatian',
              big: '$_nAktif',
              sub: 'Ada laporan aktif · ketuk untuk filter',
              bigColor: PtColors.ruby500,
              onTap: () => setState(() => _f = _f == 'urgent' ? 'all' : 'urgent'),
            ),
            MetricCard(
              icon: Icons.agriculture,
              iconColor: PtColors.sea600,
              label: 'Luas Dikelola',
              big: fmtRibu(_totDikelola),
              sub: 'Ha · ${_list.length} kebun',
            ),
            MetricCard(
              icon: Icons.map,
              iconColor: PtColors.mute,
              label: 'Total Areal',
              big: fmtRibu(_totAreal),
              sub: 'Ha sitaan Satgas PKH',
            ),
          ],
        ),
        if (perKab.length > 1) ...[
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                children: [
                  const Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      StatusBadge(status: 'selesai', label: 'Sebaran Kabupaten'),
                      Text('ketuk untuk filter',
                          style: TextStyle(fontSize: 12, color: PtColors.mute)),
                    ],
                  ),
                  const SizedBox(height: 12),
                  ...perKab.map((e) {
                    final on = _fKab == e.key;
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 6),
                      child: InkWell(
                        borderRadius: BorderRadius.circular(10),
                        onTap: () => setState(() => _fKab = on ? '' : e.key),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                          decoration: BoxDecoration(
                            color: on ? PtColors.sea50 : PtColors.bg,
                            border: Border.all(
                                color: on ? PtColors.sea600 : Colors.transparent),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(e.key),
                              Row(children: [
                                Text('${e.value} kebun',
                                    style: const TextStyle(
                                        color: PtColors.sea800,
                                        fontWeight: FontWeight.bold)),
                                const Icon(Icons.chevron_right,
                                    size: 18, color: PtColors.sea800),
                              ]),
                            ],
                          ),
                        ),
                      ),
                    );
                  }),
                ],
              ),
            ),
          ),
        ],
        if (_fKab.isNotEmpty) ...[
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton.icon(
              style: OutlinedButton.styleFrom(
                foregroundColor: PtColors.sea800,
                side: const BorderSide(color: PtColors.sea600),
                backgroundColor: PtColors.sea50,
                minimumSize: const Size.fromHeight(46),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              ),
              onPressed: () => setState(() => _fKab = ''),
              icon: const Icon(Icons.filter_alt, size: 19),
              label: Text('Filter: $_fKab  ✕'),
            ),
          ),
        ],
        const SizedBox(height: 22),
        const SectionTitle('Cari Kebun'),
        const SizedBox(height: 12),
        TextField(
          decoration: const InputDecoration(
              prefixIcon: Icon(Icons.search), hintText: 'Ketik nama kebun...'),
          onChanged: (v) => setState(() => _q = v),
        ),
        const SizedBox(height: 12),
        Row(children: [
          _filterBtn('Semua', 'all'),
          const SizedBox(width: 8),
          _filterBtn('Bermasalah', 'urgent'),
          const SizedBox(width: 8),
          _filterBtn('Aman', 'normal'),
        ]),
        if (_offline)
          const Padding(
            padding: EdgeInsets.only(top: 8),
            child: Text('Offline — contoh ditampilkan. Atur API di Setting.',
                style: TextStyle(color: PtColors.ruby600)),
          ),
        const SizedBox(height: 22),
        SectionTitle('Daftar Kebun', trailing: 'Menampilkan ${_shown.length} kebun'),
        const SizedBox(height: 12),
        ..._shown.map((e) => Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: _kebunCard(e),
            )),
        if (_shown.isEmpty)
          const Card(
              child: Padding(
                  padding: EdgeInsets.all(18),
                  child: Text('Tidak ada kebun yang cocok.'))),
        if (widget.onOpenPeta != null) ...[
          const SizedBox(height: 12),
          Card(
            child: InkWell(
              borderRadius: BorderRadius.circular(16),
              onTap: widget.onOpenPeta,
              child: const Padding(
                padding: EdgeInsets.all(18),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    StatusBadge(status: 'selesai', label: 'Peta'),
                    SizedBox(height: 10),
                    Text('Lihat sebaran di peta',
                        style:
                            TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                    Text('Titik kunjungan & blok kebun.',
                        style: TextStyle(color: PtColors.mute)),
                    SizedBox(height: 8),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text('Buka Peta',
                            style: TextStyle(
                                fontWeight: FontWeight.w600,
                                color: PtColors.sea800)),
                        Icon(Icons.arrow_forward, color: PtColors.sea800),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ],
    );
  }

  Widget _filterBtn(String label, String v) => Expanded(
        child: ElevatedButton(
          style: ElevatedButton.styleFrom(
            backgroundColor: _f == v ? PtColors.sea600 : Colors.white,
            foregroundColor: _f == v ? Colors.white : PtColors.ink,
            minimumSize: const Size.fromHeight(48),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          ),
          onPressed: () => setState(() => _f = v),
          child: Text(label, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
        ),
      );

  Widget _kebunCard(KebunSummary e) => Card(
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: () => _buka(e),
          child: Padding(
            padding: const EdgeInsets.all(18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    StatusBadge(
                        status: e.bermasalah ? 'open' : 'selesai',
                        label: e.bermasalah
                            ? '${e.open + e.proses} Aktif'
                            : 'Aman'),
                    Text(e.terakhir ?? '—',
                        style: const TextStyle(fontSize: 12, color: PtColors.mute)),
                  ],
                ),
                const SizedBox(height: 10),
                Text(e.name, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                Text(
                    '${e.total} laporan · ${e.open} terbuka · ${e.proses} diproses · ${e.selesai} selesai'
                    '${e.kabupaten != null ? ' · ${e.kabupaten}' : ''}'
                    '${e.luasDikelola != null ? ' · ${fmtHa(e.luasDikelola)} dikelola' : ''}',
                    style: const TextStyle(color: PtColors.mute)),
                const SizedBox(height: 8),
                const Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text('Buka Summary',
                        style: TextStyle(
                            fontWeight: FontWeight.w600, color: PtColors.sea800)),
                    Icon(Icons.arrow_forward, color: PtColors.sea800),
                  ],
                ),
              ],
            ),
          ),
        ),
      );

  // ----------------------------- DETAIL -----------------------------
  static const _infoRows = [
    ['sukarela', 'Sukarela'],
    ['sepihak', 'Sepihak'],
    ['luas_sitaan_satgas_pkh', 'Sitaan Satgas PKH'],
    ['inti', 'Inti'],
    ['plasma', 'Plasma'],
    ['masyarakat', 'Masyarakat'],
    ['areal_tanam', 'Areal Tanam'],
    ['area_hutan', 'Area Hutan'],
    ['lahan_terbuka_belukar', 'Lahan Terbuka & Belukar'],
    ['emplasemen', 'Emplasemen'],
    ['areal_non_tanam', 'Areal Non Tanam'],
    ['total_areal', 'Total Areal'],
    ['luas_dikelola', 'Luas Dikelola'],
  ];

  List<List<dynamic>> _segs(List<List<dynamic>> defs) {
    final r = <List<dynamic>>[];
    for (final d in defs) {
      final v = parseHa(_info?.raw[d[0]]) ?? 0;
      if (v > 0) r.add([d[1], v, d[2]]);
    }
    return r;
  }

  double _sumSegs(List<List<dynamic>> segs) {
    var t = 0.0;
    for (final s in segs) {
      t += (s[1] as num).toDouble();
    }
    return t;
  }

  Widget _stackBar(List<List<dynamic>> segs, double total, {bool slim = false}) {
    if (segs.isEmpty) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(99),
          child: SizedBox(
            height: slim ? 10 : 16,
            child: Row(
              children: segs
                  .map((s) => Expanded(
                      flex: ((s[1] as double) * 1000).round().clamp(1, 1000000),
                      child: Container(color: s[2] as Color)))
                  .toList(),
            ),
          ),
        ),
        const SizedBox(height: 8),
        Wrap(
          spacing: 12,
          runSpacing: 6,
          children: segs
              .map((s) => Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                          width: 10,
                          height: 10,
                          decoration: BoxDecoration(
                              color: s[2] as Color,
                              borderRadius: BorderRadius.circular(3))),
                      const SizedBox(width: 5),
                      Text(
                          '${s[0]} · ${total > 0 ? ((s[1] as double) / total * 100).round() : 0}%',
                          style: const TextStyle(fontSize: 12, color: PtColors.mute)),
                    ],
                  ))
              .toList(),
        ),
      ],
    );
  }

  Widget _detailView() {
    final sel = _sel!;
    final raw = _info?.raw ?? {};
    final arealSegs = _segs([
      ['areal_tanam', 'Areal Tanam', PtColors.sea800],
      ['area_hutan', 'Hutan', PtColors.sea600],
      ['lahan_terbuka_belukar', 'Terbuka & Belukar', PtColors.warn],
      ['emplasemen', 'Emplasemen', PtColors.mute],
    ]);
    final arealTot = parseHa(raw['total_areal']) ?? _sumSegs(arealSegs);
    final tanamSegs = _segs([
      ['inti', 'Inti', PtColors.sea800],
      ['plasma', 'Plasma', PtColors.sea600],
      ['masyarakat', 'Masyarakat', PtColors.warn],
    ]);
    final tanamTot = _sumSegs(tanamSegs);

    final nonZero = <List<String>>[];
    final zero = <List<String>>[];
    for (final r in _infoRows) {
      final v = parseHa(raw[r[0]]) ?? 0;
      if (['sukarela', 'sepihak', 'total_areal', 'luas_dikelola'].contains(r[0])) continue;
      (v > 0 ? nonZero : zero).add(r);
    }

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 20, 16, 130),
      children: [
        Text(sel.name, style: const TextStyle(fontSize: 28, fontWeight: FontWeight.bold)),
        Text(
            '${sel.total} laporan terkait · terakhir ${sel.terakhir ?? '—'}'
            '${raw['kabupaten'] != null ? ' · ${raw['kabupaten']}' : ''}'
            '${raw['distrik'] != null ? ' · ${raw['distrik']}' : ''}',
            style: const TextStyle(fontSize: 15, color: PtColors.mute)),
        const SizedBox(height: 22),
        // Informasi Kebun
        SectionTitle('Informasi Kebun', trailing: _loadingInfo ? 'Memuat…' : null),
        const SizedBox(height: 12),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const StatusBadge(status: 'selesai', label: 'Master Kebun'),
                    if (raw['pt'] != null)
                      Text(raw['pt'].toString(),
                          style: const TextStyle(fontSize: 12, color: PtColors.mute)),
                  ],
                ),
                const SizedBox(height: 12),
                Row(children: [
                  Expanded(child: _hero('Total Areal', fmtShort(raw['total_areal']), false)),
                  const SizedBox(width: 10),
                  Expanded(child: _hero('Luas Dikelola', fmtShort(raw['luas_dikelola']), true)),
                ]),
                if (arealSegs.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  const Text('KOMPOSISI AREAL',
                      style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: PtColors.mute,
                          letterSpacing: 0.5)),
                  const SizedBox(height: 6),
                  _stackBar(arealSegs, arealTot),
                ],
                if (tanamSegs.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  const Text('KOMPOSISI AREAL TANAM',
                      style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: PtColors.mute,
                          letterSpacing: 0.5)),
                  const SizedBox(height: 6),
                  _stackBar(tanamSegs, tanamTot, slim: true),
                ],
                const SizedBox(height: 14),
                _kv('Sumber · Sukarela', fmtHa(raw['sukarela'])),
                _kv('Sumber · Sepihak', fmtHa(raw['sepihak'])),
                ...nonZero.map((r) => _kv(r[1], fmtHa(raw[r[0]]))),
                if (_showZero) ...zero.map((r) => Opacity(opacity: 0.45, child: _kv(r[1], '0 Ha'))),
                if (zero.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 8),
                    child: SizedBox(
                      width: double.infinity,
                      child: OutlinedButton(
                        onPressed: () => setState(() => _showZero = !_showZero),
                        child: Text(_showZero
                            ? 'Sembunyikan data nol'
                            : 'Tampilkan ${zero.length} data nol'),
                      ),
                    ),
                  ),
                if (raw['keterangan'] != null && raw['keterangan'].toString().isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 10),
                    child: Text(raw['keterangan'].toString(),
                        style: const TextStyle(
                            fontSize: 13,
                            fontStyle: FontStyle.italic,
                            color: PtColors.mute)),
                  ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 22),
        // Dashboard Kebun
        const SectionTitle('Dashboard Kebun'),
        const SizedBox(height: 12),
        GridView.count(
          crossAxisCount: 2,
          crossAxisSpacing: 12,
          mainAxisSpacing: 12,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          childAspectRatio: 1.15,
          children: [
            MetricCard(
                icon: Icons.error,
                iconColor: PtColors.ruby500,
                label: 'Terbuka',
                big: '${sel.open}',
                bigColor: PtColors.ruby500),
            MetricCard(
                icon: Icons.autorenew,
                iconColor: PtColors.mute,
                label: 'Diproses',
                big: '${sel.proses}'),
            MetricCard(
                icon: Icons.check_circle,
                iconColor: PtColors.sea600,
                label: 'Selesai',
                big: '${sel.selesai}'),
            MetricCard(
                icon: Icons.description,
                iconColor: PtColors.sea600,
                label: 'Total',
                big: '${sel.total}'),
          ],
        ),
        const SizedBox(height: 22),
        // Summary AI
        SectionTitle('Summary AI',
            trailing: _aiSummary?['created_at']?.toString()),
        const SizedBox(height: 12),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const StatusBadge(status: 'selesai', label: 'Ringkasan Kebun'),
                const SizedBox(height: 12),
                if (_aiSummary?['summary'] != null)
                  MdBody(_aiSummary!['summary'].toString())
                else
                  const Text('Belum ada summary tersimpan untuk kebun ini.'),
                if (_aiMsg.isNotEmpty)
                  Padding(
                      padding: const EdgeInsets.only(top: 8),
                      child: Text(_aiMsg,
                          style: const TextStyle(color: PtColors.sea700))),
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                        backgroundColor: PtColors.sea800,
                        foregroundColor: Colors.white,
                        minimumSize: const Size.fromHeight(52),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12))),
                    onPressed: _aiLoading ? null : _buatSummary,
                    child: Text(_aiLoading ? 'Menyusun…' : '✨ Buat Summary AI'),
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 22),
        // Log Laporan Terkait
        SectionTitle('Log Laporan Terkait', trailing: '${_logs.length} laporan'),
        const SizedBox(height: 12),
        if (_loadingLogs)
          const Card(
              child: Padding(padding: EdgeInsets.all(18), child: Text('Memuat…'))),
        ..._logs.take(_logLimit).map((c) => Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: _logCard(c),
            )),
        if (_logs.isEmpty && !_loadingLogs)
          const Card(
            child: Padding(
              padding: EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  StatusBadge(status: 'selesai', label: 'Log Laporan'),
                  SizedBox(height: 12),
                  Text('Belum ada laporan untuk kebun ini.'),
                ],
              ),
            ),
          ),
        if (_logs.length > _logLimit)
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              onPressed: () => setState(() => _logLimit = _logs.length),
              child: Text('Tampilkan semua ${_logs.length} laporan'),
            ),
          )
        else if (_logs.length > 5)
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              onPressed: () => setState(() => _logLimit = 5),
              child: const Text('Tampilkan lebih sedikit'),
            ),
          ),
      ],
    );
  }

  Widget _hero(String label, String value, bool green) => Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          gradient: LinearGradient(colors: green
              ? [PtColors.sea800, PtColors.sea600]
              : [const Color(0xFF140F13), const Color(0xFF3A2B33)]),
          borderRadius: BorderRadius.circular(14),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label.toUpperCase(),
                style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.bold,
                    color: Colors.white.withValues(alpha: 0.75),
                    letterSpacing: 0.5)),
            const SizedBox(height: 2),
            RichText(
                text: TextSpan(
                    style: const TextStyle(
                        fontSize: 23, fontWeight: FontWeight.w800, color: Colors.white),
                    children: [
                  TextSpan(text: value),
                  const TextSpan(text: ' Ha', style: TextStyle(fontSize: 12)),
                ])),
          ],
        ),
      );

  Widget _kv(String label, String value) => Container(
        decoration: const BoxDecoration(
            border: Border(top: BorderSide(color: PtColors.mauve50))),
        padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 2),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(label, style: const TextStyle(color: PtColors.mute, fontSize: 13.5)),
            Text(value,
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5)),
          ],
        ),
      );

  Widget _logCard(Laporan c) {
    final open = _openId == c.id;
    final komen = c.komentar;
    final attN = c.dokumenUrls.length + c.links.length;
    String badgeStatus = c.status == 'selesai'
        ? 'selesai'
        : c.status == 'proses'
            ? 'proses'
            : 'open';
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () => setState(() => _openId = open ? 0 : c.id),
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  StatusBadge(
                      status: badgeStatus,
                      label: c.statusLabel ??
                          (badgeStatus == 'selesai'
                              ? 'Selesai'
                              : badgeStatus == 'proses'
                                  ? 'Diproses'
                                  : 'Terbuka')),
                  Text('#${c.id} · ${c.tanggal ?? '—'}',
                      style: const TextStyle(fontSize: 12, color: PtColors.mute)),
                ],
              ),
              const SizedBox(height: 10),
              Text(c.permasalahan ?? '',
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
              Text(
                  'Oleh ${c.pencatat ?? 'Pelapor'}'
                  '${komen.isNotEmpty ? ' · ${komen.length} tanggapan' : ''}'
                  '${attN > 0 ? ' · $attN lampiran' : ''}',
                  style: const TextStyle(color: PtColors.mute)),
              if (open) ...[
                const SizedBox(height: 8),
                if (c.kondisi?.isNotEmpty ?? false)
                  InfoRow(icon: Icons.info, caption: 'Kondisi lapangan', value: c.kondisi!),
                if (c.dampak?.isNotEmpty ?? false)
                  InfoRow(
                      icon: Icons.warning,
                      iconColor: PtColors.warn,
                      caption: 'Dampak',
                      value: c.dampak!),
                if (c.rtl?.isNotEmpty ?? false)
                  InfoRow(
                      icon: Icons.task_alt,
                      caption: 'Tindak lanjut',
                      value: c.rtl!,
                      highlight: true),
              ],
              const SizedBox(height: 8),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(open ? 'Tutup Detail' : (komen.isNotEmpty ? 'Lihat tanggapan' : 'Lihat detail'),
                      style: const TextStyle(
                          fontWeight: FontWeight.w600, color: PtColors.sea800)),
                  Icon(open ? Icons.expand_less : Icons.expand_more,
                      color: PtColors.sea800),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
