import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:share_plus/share_plus.dart';

import '../core/api.dart';
import '../core/theme.dart';
import '../models.dart';
import '../widgets/common.dart';

/// Tab Laporan — port Laporan.svelte.
class LaporanPage extends StatefulWidget {
  final Api api;
  const LaporanPage({super.key, required this.api});

  @override
  State<LaporanPage> createState() => _LaporanPageState();
}

class _LaporanPageState extends State<LaporanPage> {
  List<Laporan> _rows = [];
  String _q = '', _f = 'all', _msg = '';
  bool _offline = false;
  int _openId = 0, _editId = 0, _tambahId = 0, _sharingId = 0;
  String? _myId;
  final _edit = <String, TextEditingController>{};
  final _tIsi = TextEditingController();
  final _tLink = TextEditingController();

  @override
  void initState() {
    super.initState();
    for (final k in ['permasalahan', 'tanggal', 'kondisi', 'dampak', 'penyebab', 'rtl', 'link']) {
      _edit[k] = TextEditingController();
    }
    _load();
  }

  Future<void> _load() async {
    try {
      final d = await widget.api.fetch('/masalah');
      final l = ((d is Map ? d['data'] : d) as List?) ?? [];
      if (l.isEmpty) throw Exception('empty');
      if (!mounted) return;
      setState(() => _rows = l.map((e) => Laporan.fromJson(e as Map<String, dynamic>)).toList());
    } catch (_) {
      if (mounted) setState(() => _offline = true);
    }
    try {
      final me = await widget.api.fetch('/me');
      if (me is Map) {
        final m = me['data'] ?? me;
        final id = (m is Map)
            ? (m['user']?['id'] ?? m['id'] ?? m['user']?['user']?['id'])?.toString()
            : null;
        if (mounted && id != null) setState(() => _myId = id);
      }
    } catch (_) {}
  }

  List<Laporan> get _shown => _rows.where((c) {
        if (_f == 'urgent' && c.status == 'selesai') return false;
        if (_f == 'normal' && c.status != 'selesai') return false;
        if (_q.isNotEmpty &&
            !('${c.permasalahan} ${c.kebun} #${c.id}'.toLowerCase().contains(_q.toLowerCase()))) {
          return false;
        }
        return true;
      }).toList();

  Future<void> _gantiStatus(Laporan c, String s) async {
    if (c.status == s) return;
    try {
      final r = await widget.api.fetch('/masalah/${c.id}/status',
          method: 'POST', body: {'status': s});
      if (!mounted) return;
      final data = (r is Map ? r['data'] : null) as Map?;
      setState(() {
        _msg = '✓ Status laporan #${c.id} → ${(data?['status_label'] ?? s)}';
      });
      _load();
    } on ApiException catch (e) {
      setState(() => _msg = 'Gagal: ${e.message}');
    }
  }

  void _mulaiUbah(Laporan c) {
    _edit['permasalahan']!.text = c.permasalahan ?? '';
    _edit['tanggal']!.text = c.tanggal ?? '';
    _edit['kondisi']!.text = c.kondisi ?? '';
    _edit['dampak']!.text = c.dampak ?? '';
    _edit['penyebab']!.text = c.penyebab ?? '';
    _edit['rtl']!.text = c.rtl ?? '';
    _edit['link']!.text = c.links.join('\n');
    setState(() {
      _editId = c.id;
      _tambahId = 0;
    });
  }

  Future<void> _simpanUbah(Laporan c) async {
    if (_edit['permasalahan']!.text.trim().isEmpty) {
      setState(() => _msg = 'Permasalahan wajib diisi.');
      return;
    }
    try {
      await widget.api.fetch('/masalah/${c.id}', method: 'PUT', body: {
        'masalah_permasalahan': _edit['permasalahan']!.text,
        'masalah_tanggal': _edit['tanggal']!.text,
        'masalah_kondisi': _edit['kondisi']!.text,
        'masalah_dampak': _edit['dampak']!.text,
        'masalah_penyebab': _edit['penyebab']!.text,
        'masalah_rtl': _edit['rtl']!.text,
        'masalah_link': _edit['link']!.text,
      });
      if (!mounted) return;
      setState(() {
        _editId = 0;
        _msg = '✓ Laporan #${c.id} diperbarui.';
      });
      _load();
    } on ApiException catch (e) {
      setState(() => _msg = 'Gagal: ${e.message}');
    }
  }

  Future<void> _kirimTambahan(Laporan c) async {
    if (_tIsi.text.trim().isEmpty) {
      setState(() => _msg = 'Tulis info tambahannya dulu.');
      return;
    }
    try {
      await widget.api.fetch('/masalah/${c.id}/komentar', method: 'POST', body: {
        'isi': _tIsi.text.trim(),
        if (_tLink.text.trim().isNotEmpty) 'link': _tLink.text.trim(),
      });
      if (!mounted) return;
      setState(() {
        _tIsi.clear();
        _tLink.clear();
        _tambahId = 0;
        _msg = '✓ Info tambahan tersimpan di laporan #${c.id}.';
      });
      _load();
    } on ApiException catch (e) {
      setState(() => _msg = 'Gagal menyimpan tambahan: ${e.message}.');
    }
  }

  String _teksLaporan(Laporan c) {
    final l = <String>[
      '*Laporan Kebun* #${c.id}',
      if ((c.kebun ?? '').isNotEmpty) 'Kebun: ${c.kebun}',
      if ((c.tanggal ?? '').isNotEmpty) 'Tanggal: ${c.tanggal}',
      '',
      (c.permasalahan ?? '-'),
      if ((c.kondisi ?? '').isNotEmpty) 'Kondisi: ${c.kondisi}',
      if ((c.dampak ?? '').isNotEmpty) 'Dampak: ${c.dampak}',
      if ((c.penyebab ?? '').isNotEmpty) 'Penyebab: ${c.penyebab}',
      if ((c.rtl ?? '').isNotEmpty) 'Tindak lanjut: ${c.rtl}',
    ];
    return l.join('\n');
  }

  List<String> _sumberFoto(Laporan c) {
    // Kumpulkan semua kandidat URL foto, coba satu per satu.
    final out = <String>[];
    void push(String? u) {
      if (u != null && u.isNotEmpty && !out.contains(u)) out.add(u);
    }

    push(c.fileUrl);
    push(c.dokumenUrl);
    for (final u in c.dokumenUrls) {
      push(u);
    }
    return out;
  }

  Future<void> _bagikan(Laporan c) async {
    setState(() {
      _sharingId = c.id;
      _msg = '';
    });
    final text = _teksLaporan(c);
    try {
      // Unduh foto agar ikut terkirim sebagai lampiran, bukan sekadar link.
      final files = <XFile>[];
      var fotoOk = false, fotoErr = '', adaFoto = false;
      for (final raw in _sumberFoto(c)) {
        final src = widget.api.hostFix(raw);
        adaFoto = true;
        try {
          final res = await http.get(Uri.parse(src)).timeout(const Duration(seconds: 30));
          if (res.statusCode != 200) {
            fotoErr = 'HTTP ${res.statusCode}';
            continue;
          }
          if (res.bodyBytes.isEmpty) {
            fotoErr = 'file kosong';
            continue;
          }
          final ext = (res.headers['content-type'] ?? '').contains('png') ? 'png' : 'jpg';
          files.add(XFile.fromData(res.bodyBytes,
              name: 'laporan-${c.id}.$ext', mimeType: 'image/$ext'));
          fotoOk = true;
          break;
        } catch (_) {
          fotoErr = 'jaringan/sertifikat';
        }
      }
      if (files.isNotEmpty) {
        await Share.shareXFiles(files, text: text, subject: 'Laporan #${c.id}');
        if (mounted) setState(() => _msg = '✓ Teks + foto dibagikan.');
      } else {
        await Share.share(text, subject: 'Laporan #${c.id}');
        if (mounted) {
          setState(() => _msg = adaFoto
              ? 'Foto gagal diunduh ($fotoErr) — hanya teks yang dibagikan.'
              : 'Laporan ini tidak punya foto — hanya teks yang dibagikan.');
        }
      }
    } catch (_) {
      if (mounted) setState(() => _msg = 'Gagal membagikan.');
    }
    if (mounted) setState(() => _sharingId = 0);
  }

  Future<void> _hapus(Laporan c) async {
    final ok = await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
              title: Text('Hapus laporan #${c.id}?'),
              content: Text(c.permasalahan ?? ''),
              actions: [
                TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
                TextButton(
                    onPressed: () => Navigator.pop(ctx, true),
                    child: const Text('Hapus', style: TextStyle(color: PtColors.ruby600))),
              ],
            ));
    if (ok != true) return;
    try {
      await widget.api.fetch('/masalah/${c.id}', method: 'DELETE');
      if (!mounted) return;
      setState(() {
        _msg = '✓ Laporan #${c.id} dihapus.';
        _openId = 0;
        _editId = 0;
        _tambahId = 0;
      });
      _load();
    } on ApiException catch (e) {
      setState(() => _msg = 'Gagal: ${e.message}');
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
          const Text('Daftar Laporan',
              style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold)),
          Text('Semua permasalahan yang pernah dicatat · ${_rows.length} laporan',
              style: const TextStyle(fontSize: 15, color: PtColors.mute)),
          const SizedBox(height: 22),
          const SectionTitle('Cari Laporan'),
          const SizedBox(height: 12),
          TextField(
            decoration: const InputDecoration(
                prefixIcon: Icon(Icons.search),
                hintText: 'Ketik masalah, kebun, atau nomor...'),
            onChanged: (v) => setState(() => _q = v),
          ),
          const SizedBox(height: 12),
          Row(children: [
            _filterBtn('Semua', 'all'),
            const SizedBox(width: 8),
            _filterBtn('Aktif', 'urgent'),
            const SizedBox(width: 8),
            _filterBtn('Selesai', 'normal'),
          ]),
          if (_offline)
            const Padding(
              padding: EdgeInsets.only(top: 8),
              child: Text('Offline — contoh ditampilkan. Atur API di Setting.',
                  style: TextStyle(color: PtColors.ruby600)),
            ),
          if (_msg.isNotEmpty)
            Container(
              margin: const EdgeInsets.only(top: 8),
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                  color: PtColors.sea50,
                  border: Border.all(color: PtColors.sea200),
                  borderRadius: BorderRadius.circular(10)),
              child: Text(_msg, style: const TextStyle(color: PtColors.sea800)),
            ),
          const SizedBox(height: 22),
          SectionTitle('Laporan Tercatat', trailing: 'Menampilkan ${_shown.length} laporan'),
          const SizedBox(height: 12),
          ..._shown.map((c) => Padding(
              padding: const EdgeInsets.only(bottom: 12), child: _card(c))),
          if (_shown.isEmpty)
            const Card(
                child: Padding(
                    padding: EdgeInsets.all(18),
                    child: Text('Tidak ada laporan yang cocok.'))),
        ],
      ),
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

  Widget _card(Laporan c) {
    final open = _openId == c.id;
    final badgeStatus = c.status == 'selesai'
        ? 'selesai'
        : c.status == 'proses'
            ? 'proses'
            : 'open';
    final owner = c.isOwner(_myId);
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () => setState(() {
          _openId = open ? 0 : c.id;
          _msg = '';
        }),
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
                  Text('#${c.id} • ${c.tanggal ?? ''}',
                      style: const TextStyle(color: PtColors.mute)),
                ],
              ),
              const SizedBox(height: 10),
              Text(c.permasalahan ?? '',
                  style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
              Text('${c.kebun ?? ''}${c.pencatat != null ? ' · ${c.pencatat}' : ''}',
                  style: const TextStyle(color: PtColors.mute)),
              if (open && _editId != c.id) ..._detail(c, owner),
              if (open && _editId == c.id) _editForm(c),
              const SizedBox(height: 8),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(open ? 'Tutup Detail' : 'Buka Detail',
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

  List<Widget> _detail(Laporan c, bool owner) {
    final w = <Widget>[
      const SizedBox(height: 8),
      Wrap(
        spacing: 6,
        runSpacing: 6,
        children: [
          _chip(Icons.forest, c.kebun ?? '—'),
          _chip(Icons.event, c.tanggal ?? '—'),
        ],
      ),
      if (c.kondisi?.isNotEmpty ?? false) ...[
        const SizedBox(height: 8),
        InfoRow(icon: Icons.info, caption: 'Kondisi lapangan', value: c.kondisi!),
      ],
      if (c.dampak?.isNotEmpty ?? false) ...[
        const SizedBox(height: 8),
        InfoRow(
            icon: Icons.warning, iconColor: PtColors.warn, caption: 'Dampak', value: c.dampak!),
      ],
      if (c.penyebab?.isNotEmpty ?? false) ...[
        const SizedBox(height: 8),
        InfoRow(icon: Icons.help, caption: 'Penyebab', value: c.penyebab!),
      ],
      if (c.rtl?.isNotEmpty ?? false) ...[
        const SizedBox(height: 8),
        InfoRow(icon: Icons.task_alt, caption: 'Tindak lanjut', value: c.rtl!, highlight: true),
      ],
      if (owner) ...[
        const SizedBox(height: 10),
        DropdownButtonFormField<String>(
          initialValue: ['open', 'proses', 'selesai'].contains(c.status) ? c.status : 'open',
          decoration: const InputDecoration(labelText: 'Status Laporan'),
          items: const [
            DropdownMenuItem(value: 'open', child: Text('Terbuka')),
            DropdownMenuItem(value: 'proses', child: Text('Diproses')),
            DropdownMenuItem(value: 'selesai', child: Text('Selesai')),
          ],
          onChanged: (v) {
            if (v != null) _gantiStatus(c, v);
          },
        ),
      ],
      if (c.komentar.isNotEmpty) ...[
        const SizedBox(height: 8),
        Text('Info tambahan (${c.komentar.length}):',
            style: const TextStyle(fontWeight: FontWeight.bold)),
        ...c.komentar.map((k) => Container(
              margin: const EdgeInsets.only(top: 6),
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                  color: Colors.white,
                  border: Border.all(color: PtColors.line),
                  borderRadius: BorderRadius.circular(10)),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(k.isi),
                  Text('${k.user} · ${k.createdAt}',
                      style: const TextStyle(fontSize: 11.5, color: PtColors.mute)),
                ],
              ),
            )),
      ],
      if (_tambahId == c.id) ...[
        const SizedBox(height: 10),
        TextField(
            controller: _tIsi,
            maxLines: 3,
            decoration: const InputDecoration(
                labelText: 'Informasi Tambahan *',
                hintText: 'Tulis perkembangan, temuan, atau tindak lanjut...')),
        const SizedBox(height: 8),
        TextField(
            controller: _tLink,
            decoration:
                const InputDecoration(labelText: 'Tautan (opsional)', hintText: 'Link Google Drive, dst.')),
        const SizedBox(height: 8),
        Row(children: [
          Expanded(
              child: OutlinedButton(
                  onPressed: () => setState(() => _tambahId = 0),
                  child: const Text('Batal'))),
          const SizedBox(width: 8),
          Expanded(
              child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                      backgroundColor: PtColors.sea600,
                      foregroundColor: Colors.white),
                  onPressed: () => _kirimTambahan(c),
                  child: const Text('Kirim Info'))),
        ]),
      ],
      // Blok Kelola Laporan — 1 baris: [hapus] [ubah] [info]
      const SizedBox(height: 10),
      Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
            color: Colors.white,
            border: Border.all(color: PtColors.line),
            borderRadius: BorderRadius.circular(14)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('KELOLA LAPORAN',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                    color: PtColors.mute,
                    letterSpacing: 0.5)),
            const SizedBox(height: 8),
            Row(children: [
              if (owner)
                Container(
                  width: 52,
                  height: 48,
                  margin: const EdgeInsets.only(right: 8),
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                        backgroundColor: PtColors.ruby50,
                        foregroundColor: PtColors.ruby600,
                        padding: EdgeInsets.zero,
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                            side: const BorderSide(
                                color: Color(0xFFE5A3AB), style: BorderStyle.solid))),
                    onPressed: () => _hapus(c),
                    child: const Icon(Icons.delete),
                  ),
                ),
              if (owner)
                Expanded(
                  child: Container(
                    height: 48,
                    margin: const EdgeInsets.only(right: 8),
                    child: ElevatedButton.icon(
                      style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFFFDF3E3),
                          foregroundColor: const Color(0xFF9A6200),
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                              side: const BorderSide(color: Color(0xFFF0D9A8)))),
                      onPressed: () => _mulaiUbah(c),
                      icon: const Icon(Icons.edit, size: 19),
                      label: const Text('Ubah'),
                    ),
                  ),
                ),
              Expanded(
                child: SizedBox(
                  height: 48,
                  child: ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                        backgroundColor: PtColors.sea800,
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12))),
                    onPressed: () => setState(() {
                      _tambahId = _tambahId == c.id ? 0 : c.id;
                      _editId = 0;
                    }),
                    icon: const Icon(Icons.add_comment, size: 19),
                    label: const Text('Info'),
                  ),
                ),
              ),
            ]),
            const SizedBox(height: 8),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF25D366),
                    foregroundColor: Colors.white,
                    minimumSize: const Size.fromHeight(48),
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12))),
                onPressed: _sharingId == c.id ? null : () => _bagikan(c),
                icon: const Icon(Icons.share, size: 19),
                label: Text(_sharingId == c.id
                    ? 'Menyiapkan…'
                    : 'Bagikan ke WhatsApp'),
              ),
            ),
          ],
        ),
      ),
      if (!owner)
        const Padding(
          padding: EdgeInsets.only(top: 6),
          child: Text('Anda hanya bisa tambah info.',
              style: TextStyle(fontSize: 12, color: PtColors.mute)),
        ),
    ];
    return w;
  }

  Widget _chip(IconData icon, String text) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5),
        decoration: BoxDecoration(
            color: Colors.white,
            border: Border.all(color: PtColors.line),
            borderRadius: BorderRadius.circular(99)),
        child: Row(mainAxisSize: MainAxisSize.min, children: [
          Icon(icon, size: 16, color: PtColors.sea700),
          const SizedBox(width: 5),
          Flexible(
              child: Text(text,
                  style: const TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.bold,
                      color: PtColors.sea800))),
        ]),
      );

  Widget _editForm(Laporan c) {
    Widget field(String key, String label, {int lines = 2}) => Padding(
          padding: const EdgeInsets.only(top: 8),
          child: TextField(
              controller: _edit[key],
              maxLines: lines,
              decoration: InputDecoration(labelText: label)),
        );
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const SizedBox(height: 8),
        const Text('Ubah Laporan',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
        field('permasalahan', 'Permasalahan *', lines: 3),
        field('tanggal', 'Tanggal', lines: 1),
        field('kondisi', 'Kondisi saat ini'),
        field('dampak', 'Dampak'),
        field('penyebab', 'Penyebab'),
        field('rtl', 'Action / Solusi'),
        field('link', 'Tautan (satu baris satu link)'),
        const SizedBox(height: 8),
        Row(children: [
          Expanded(
              child: OutlinedButton(
                  onPressed: () => setState(() => _editId = 0),
                  child: const Text('Batal'))),
          const SizedBox(width: 8),
          Expanded(
              flex: 2,
              child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                      backgroundColor: PtColors.sea600,
                      foregroundColor: Colors.white),
                  onPressed: () => _simpanUbah(c),
                  child: const Text('Simpan Perubahan'))),
        ]),
      ],
    );
  }
}
