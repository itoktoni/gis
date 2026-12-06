import 'package:file_picker/file_picker.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';

import '../core/api.dart';
import '../core/theme.dart';
import '../widgets/common.dart';

/// Tab Catat — port Catat.svelte (form laporan + foto timemark + dokumen).
class CatatPage extends StatefulWidget {
  final Api api;
  const CatatPage({super.key, required this.api});

  @override
  State<CatatPage> createState() => _CatatPageState();
}

class _CatatPageState extends State<CatatPage> {
  List<Map<String, dynamic>> _kebun = [];
  String _kebunQ = '';
  int? _kebunId;
  String _kebunNama = '';
  bool _kebunOpen = false;
  final _permasalahan = TextEditingController();
  final _tanggal = TextEditingController(
      text:
          '${DateTime.now().year}-${DateTime.now().month.toString().padLeft(2, '0')}-${DateTime.now().day.toString().padLeft(2, '0')}');
  final _kondisi = TextEditingController();
  final _dampak = TextEditingController();
  final _penyebab = TextEditingController();
  final _rtl = TextEditingController();
  final _link = TextEditingController();
  String _status = 'open';
  bool _showMore = false, _busy = false;
  String _msg = '';
  bool _ok = false;
  XFile? _foto;
  final List<PlatformFile> _dokumens = [];
  final _picker = ImagePicker();

  @override
  void initState() {
    super.initState();
    _loadKebun();
  }

  Future<void> _loadKebun() async {
    try {
      final d = await widget.api.fetch('/masalah/kebun-options');
      final l = ((d is Map ? d['data'] : d) as List?) ?? [];
      if (!mounted) return;
      setState(() => _kebun =
          l.map((e) => Map<String, dynamic>.from(e as Map)).toList());
    } catch (_) {
      if (mounted) setState(() => _msg = 'Gagal memuat daftar kebun — cek koneksi.');
    }
  }

  List<Map<String, dynamic>> get _kebunShown => _kebun
      .where((k) =>
          _kebunQ.isEmpty ||
          (k['name'] ?? '').toString().toLowerCase().contains(_kebunQ.toLowerCase()))
      .take(30)
      .toList();

  Future<void> _ambilFoto(ImageSource src) async {
    try {
      final f = await _picker.pickImage(source: src, imageQuality: 85, maxWidth: 1600);
      if (f != null && mounted) setState(() => _foto = f);
    } catch (_) {
      if (mounted) toast(context, 'Gagal membuka kamera/galeri.');
    }
  }

  Future<void> _pickDok() async {
    try {
      final files = await FilePicker.pickFiles(
        type: FileType.custom,
        allowedExtensions: const ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'],
      );
      setState(() {
        for (final f in files) {
          if (!_dokumens.any((d) => d.name == f.name)) {
            _dokumens.add(f);
          }
        }
      });
    } catch (_) {
      toast(context, 'Gagal memilih dokumen.');
    }
  }

  Future<void> _submit() async {
    if (_kebunId == null) {
      setState(() {
        _msg = 'Pilih lokasi kebun dulu.';
        _ok = false;
      });
      return;
    }
    if (_permasalahan.text.trim().isEmpty) {
      setState(() {
        _msg = 'Isi permasalahan dulu.';
        _ok = false;
      });
      return;
    }
    setState(() {
      _busy = true;
      _msg = '';
      _ok = false;
    });
    try {
      final req = http.MultipartRequest('POST', Uri.parse(widget.api.url('/masalah')));
      req.headers['Accept'] = 'application/json';
      if (widget.api.token.isNotEmpty) {
        req.headers['Authorization'] = 'Bearer ${widget.api.token}';
      }
      req.fields.addAll({
        'masalah_id_kebun': _kebunId.toString(),
        'masalah_tanggal': _tanggal.text,
        'masalah_status': _status,
        'masalah_permasalahan': _permasalahan.text.trim(),
        'masalah_kondisi': _kondisi.text,
        'masalah_dampak': _dampak.text,
        'masalah_penyebab': _penyebab.text,
        'masalah_rtl': _rtl.text,
        'masalah_link': _link.text,
      });
      if (_foto != null) {
        final bytes = await _foto!.readAsBytes();
        req.files.add(http.MultipartFile.fromBytes('masalah_file', bytes,
            filename: _foto!.name));
      }
      for (final d in _dokumens) {
        final b = await d.readAsBytes();
        req.files.add(http.MultipartFile.fromBytes(
            'masalah_dokumen[]', b,
            filename: d.name));
      }
      final streamed = await req.send();
      final body = await streamed.stream.bytesToString();
      if (streamed.statusCode < 200 || streamed.statusCode >= 300) {
        throw ApiException(streamed.statusCode, body);
      }
      if (!mounted) return;
      setState(() {
        _ok = true;
        _msg = '✓ Laporan tersimpan.';
        _permasalahan.clear();
        _kondisi.clear();
        _dampak.clear();
        _penyebab.clear();
        _rtl.clear();
        _link.clear();
        _foto = null;
        _dokumens.clear();
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _ok = false;
        _msg = 'Gagal menyimpan: ${e is ApiException ? e.message : 'koneksi bermasalah.'}';
      });
    }
    if (mounted) setState(() => _busy = false);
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
          const SectionTitle('Wajib Diisi'),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Lokasi Kebun *',
                      style: TextStyle(
                          fontSize: 13, fontWeight: FontWeight.bold, color: PtColors.sea800)),
                  const SizedBox(height: 6),
                  TextField(
                    decoration: const InputDecoration(
                        prefixIcon: Icon(Icons.search),
                        hintText: 'Ketik untuk mencari kebun…'),
                    onChanged: (v) => setState(() {
                      _kebunQ = v;
                      _kebunOpen = true;
                      _kebunId = null;
                      _kebunNama = '';
                    }),
                    onTap: () => setState(() => _kebunOpen = true),
                  ),
                  if (_kebunOpen)
                    Container(
                      constraints: const BoxConstraints(maxHeight: 220),
                      margin: const EdgeInsets.only(top: 6),
                      decoration: BoxDecoration(
                          border: Border.all(color: PtColors.mauve200),
                          borderRadius: BorderRadius.circular(12)),
                      child: ListView(
                        shrinkWrap: true,
                        children: _kebunShown.isEmpty
                            ? [const ListTile(title: Text('Tidak ditemukan.', style: TextStyle(fontSize: 13, color: PtColors.mute)))]
                            : _kebunShown
                                .map((k) => ListTile(
                                      dense: true,
                                      title: Text((k['name'] ?? '').toString(),
                                          style: const TextStyle(fontSize: 14)),
                                      onTap: () => setState(() {
                                        _kebunId = (k['id'] as num).toInt();
                                        _kebunNama = (k['name'] ?? '').toString();
                                        _kebunQ = _kebunNama;
                                        _kebunOpen = false;
                                      }),
                                    ))
                                .toList(),
                      ),
                    ),
                  if (_kebunNama.isNotEmpty)
                    Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Text('✓ $_kebunNama',
                            style: const TextStyle(fontSize: 12, color: PtColors.sea700))),
                  const SizedBox(height: 12),
                  const Text('Permasalahan *',
                      style: TextStyle(
                          fontSize: 13, fontWeight: FontWeight.bold, color: PtColors.sea800)),
                  const SizedBox(height: 6),
                  TextField(
                      controller: _permasalahan,
                      maxLines: 3,
                      decoration: const InputDecoration(
                          hintText: 'cth: Pertemuan dengan Manager KSK...')),
                ],
              ),
            ),
          ),
          const SizedBox(height: 22),
          const SectionTitle('Foto Lapangan'),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(children: [
                if (_foto != null)
                  FutureBuilder(
                    future: _foto!.readAsBytes(),
                    builder: (ctx, snap) => snap.hasData
                        ? ClipRRect(
                            borderRadius: BorderRadius.circular(12),
                            child: Image.memory(snap.data!,
                                height: 220,
                                width: double.infinity,
                                fit: BoxFit.cover),
                          )
                        : const SizedBox(
                            height: 220,
                            child:
                                Center(child: CircularProgressIndicator())),
                  )
                else
                  Container(
                    padding: const EdgeInsets.all(22),
                    decoration: BoxDecoration(
                        border: Border.all(color: PtColors.mauve200),
                        borderRadius: BorderRadius.circular(14)),
                    child: const Column(children: [
                      Icon(Icons.photo_camera,
                          size: 40, color: PtColors.mute),
                      SizedBox(height: 8),
                      Text('Belum ada foto. Ambil langsung via kamera.',
                          style: TextStyle(fontSize: 13, color: PtColors.mute)),
                    ]),
                  ),
                const SizedBox(height: 10),
                Row(children: [
                  Expanded(
                    child: ElevatedButton.icon(
                      style: ElevatedButton.styleFrom(
                          backgroundColor: PtColors.sea600,
                          foregroundColor: Colors.white,
                          minimumSize: const Size.fromHeight(52)),
                      onPressed: () => _ambilFoto(ImageSource.camera),
                      icon: const Icon(Icons.photo_camera),
                      label: const Text('Kamera'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: OutlinedButton.icon(
                      style: OutlinedButton.styleFrom(
                          foregroundColor: PtColors.sea800,
                          minimumSize: const Size.fromHeight(52)),
                      onPressed: () => _ambilFoto(ImageSource.gallery),
                      icon: const Icon(Icons.photo_library),
                      label: const Text('Galeri'),
                    ),
                  ),
                ]),
              ]),
            ),
          ),
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              style: OutlinedButton.styleFrom(
                  backgroundColor: PtColors.sea50,
                  foregroundColor: PtColors.sea800,
                  side: const BorderSide(color: PtColors.sea600, style: BorderStyle.solid),
                  minimumSize: const Size.fromHeight(50),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14))),
              onPressed: () => setState(() => _showMore = !_showMore),
              child: Text(_showMore
                  ? 'Sembunyikan detail tambahan ▲'
                  : '＋ Detail Tambahan (opsional) ▼'),
            ),
          ),
          if (_showMore) ...[
            const SizedBox(height: 22),
            const SectionTitle('Detail Tambahan'),
            const SizedBox(height: 12),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(children: [
                      Expanded(
                        child: TextField(
                            controller: _tanggal,
                            decoration: const InputDecoration(
                                labelText: 'Tanggal', hintText: 'YYYY-MM-DD')),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          value: _status,
                          decoration: const InputDecoration(labelText: 'Status'),
                          items: const [
                            DropdownMenuItem(value: 'open', child: Text('Terbuka')),
                            DropdownMenuItem(value: 'proses', child: Text('Diproses')),
                            DropdownMenuItem(value: 'selesai', child: Text('Selesai')),
                          ],
                          onChanged: (v) => setState(() => _status = v ?? 'open'),
                        ),
                      ),
                    ]),
                    const SizedBox(height: 10),
                    const Text('Dokumen Pendukung (bisa banyak)',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: PtColors.sea800)),
                    const SizedBox(height: 6),
                    OutlinedButton.icon(
                      onPressed: _pickDok,
                      icon: const Icon(Icons.upload_file),
                      label: const Text('Pilih dokumen'),
                    ),
                    ..._dokumens.map((d) => ListTile(
                          dense: true,
                          leading: const Icon(Icons.description,
                              color: PtColors.sea600),
                          title: Text(d.name,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(fontSize: 13)),
                          trailing: IconButton(
                              icon: const Icon(Icons.close,
                                  size: 18, color: PtColors.ruby600),
                              onPressed: () =>
                                  setState(() => _dokumens.remove(d))),
                        )),
                    const Text(
                        'BA/notulen PDF, Word, Excel, gambar — pilih sekaligus banyak (maks 10MB per file)',
                        style: TextStyle(fontSize: 12, color: PtColors.mute)),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 22),
            const SectionTitle('Isi Laporan (opsional)'),
            const SizedBox(height: 12),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: Column(children: [
                  TextField(
                      controller: _link,
                      maxLines: 2,
                      decoration: const InputDecoration(
                          labelText: 'Tautan Dokumen (Google Drive)',
                          hintText: 'Tempel link softcopy, satu baris satu link')),
                  const SizedBox(height: 10),
                  TextField(
                      controller: _kondisi,
                      maxLines: 2,
                      decoration:
                          const InputDecoration(labelText: 'Kondisi Saat Ini')),
                  const SizedBox(height: 10),
                  TextField(
                      controller: _dampak,
                      maxLines: 2,
                      decoration: const InputDecoration(labelText: 'Dampak')),
                  const SizedBox(height: 10),
                  TextField(
                      controller: _penyebab,
                      maxLines: 2,
                      decoration: const InputDecoration(labelText: 'Penyebab')),
                  const SizedBox(height: 10),
                  TextField(
                      controller: _rtl,
                      maxLines: 2,
                      decoration: const InputDecoration(
                          labelText: 'Action',
                          hintText: 'cth: kenaikan harga panen Rp 250/kg')),
                ]),
              ),
            ),
          ],
          if (_msg.isNotEmpty)
            Container(
              margin: const EdgeInsets.only(top: 12),
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                  color: _ok ? PtColors.sea50 : PtColors.ruby50,
                  border: Border.all(
                      color: _ok ? PtColors.sea200 : const Color(0xFFEAAEB4)),
                  borderRadius: BorderRadius.circular(10)),
              child: Text(_msg,
                  style: TextStyle(
                      color: _ok ? PtColors.sea800 : PtColors.ruby800)),
            ),
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              style: ElevatedButton.styleFrom(
                  backgroundColor: PtColors.sea600,
                  foregroundColor: Colors.white,
                  minimumSize: const Size.fromHeight(54),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14))),
              onPressed: _busy ? null : _submit,
              child: Text(_busy ? 'Menyimpan…' : 'Simpan Laporan',
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
            ),
          ),
        ],
      ),
    );
  }
}
