import 'package:flutter/material.dart';

import '../core/api.dart';
import '../core/theme.dart';
import '../widgets/common.dart';

/// Tab Setting — port Setting.svelte (profil + ganti password + koneksi API).
class SettingPage extends StatefulWidget {
  final Api api;
  final void Function(Api) onApiChanged;
  const SettingPage({super.key, required this.api, required this.onApiChanged});

  @override
  State<SettingPage> createState() => _SettingPageState();
}

class _SettingPageState extends State<SettingPage> {
  Map<String, dynamic>? _me;
  String _msg = '';
  final _cur = TextEditingController();
  final _nw = TextEditingController();
  final _nw2 = TextEditingController();
  final _base = TextEditingController();
  bool _busyPw = false;

  @override
  void initState() {
    super.initState();
    _base.text = widget.api.baseUrl;
    _loadMe();
  }

  Future<void> _loadMe() async {
    try {
      final me = await widget.api.fetch('/me');
      if (mounted && me is Map) setState(() => _me = Map<String, dynamic>.from(me));
    } catch (_) {}
  }

  Map<String, dynamic> get _u {
    final m = _me ?? {};
    return Map<String, dynamic>.from(
        (m['user'] ?? m['data']?['user'] ?? m['data'] ?? m) as Map? ?? {});
  }

  Future<void> _gantiPassword() async {
    if (_cur.text.isEmpty || _nw.text.isEmpty) {
      setState(() => _msg = 'Isi password lama & baru dulu.');
      return;
    }
    if (_nw.text != _nw2.text) {
      setState(() => _msg = 'Konfirmasi password baru tidak sama.');
      return;
    }
    if (_nw.text.length < 8) {
      setState(() => _msg = 'Password baru minimal 8 karakter.');
      return;
    }
    setState(() {
      _busyPw = true;
      _msg = '';
    });
    try {
      await widget.api.fetch('/me', method: 'PUT', body: {
        'current_password': _cur.text,
        'password': _nw.text,
        'password_confirmation': _nw2.text,
      });
      if (!mounted) return;
      setState(() {
        _msg = '✓ Password berhasil diganti.';
        _cur.clear();
        _nw.clear();
        _nw2.clear();
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _msg = 'Gagal: ${e.message}');
    }
    if (mounted) setState(() => _busyPw = false);
  }

  Future<void> _saveBase() async {
    widget.api.baseUrl = _base.text.trim();
    await widget.api.save();
    widget.onApiChanged(widget.api);
    setState(() => _msg = 'Config tersimpan di HP ini.');
  }

  Future<void> _logout() async {
    widget.api.token = '';
    await widget.api.save();
    widget.onApiChanged(widget.api);
  }

  @override
  Widget build(BuildContext context) {
    final u = _u;
    final name = (u['name'] ?? u['email'] ?? 'Pengguna Kebun').toString();
    final email = (u['email'] ?? '—').toString();
    final role = (u['role'] ?? (widget.api.token.isNotEmpty ? 'Terhubung' : 'Belum login')).toString();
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
          const Text('Pengaturan',
              style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold)),
          Text('Masuk sebagai $email',
              style: const TextStyle(fontSize: 15, color: PtColors.mute)),
          const SizedBox(height: 22),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    StatusBadge(
                        status: 'selesai',
                        label: widget.api.token.isNotEmpty ? 'Akun Aktif' : 'Akun'),
                    Text(role,
                        style: const TextStyle(fontSize: 12, color: PtColors.mute)),
                  ],
                ),
                const SizedBox(height: 12),
                Row(children: [
                  CircleAvatar(
                    radius: 27,
                    backgroundColor: PtColors.sea800,
                    child: Text(
                        name.trim().isNotEmpty ? name.trim()[0].toUpperCase() : 'P',
                        style: const TextStyle(fontSize: 24, color: Colors.white)),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(name,
                              style: const TextStyle(
                                  fontSize: 17, fontWeight: FontWeight.bold)),
                          Text(email,
                              style: const TextStyle(color: PtColors.mute)),
                        ]),
                  ),
                ]),
              ]),
            ),
          ),
          const SizedBox(height: 22),
          const SectionTitle('Ganti Password'),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(children: [
                TextField(
                    controller: _cur,
                    obscureText: true,
                    decoration: const InputDecoration(
                        prefixIcon: Icon(Icons.lock),
                        hintText: 'Password lama')),
                const SizedBox(height: 8),
                TextField(
                    controller: _nw,
                    obscureText: true,
                    decoration: const InputDecoration(
                        prefixIcon: Icon(Icons.key),
                        hintText: 'Password baru (min 8)')),
                const SizedBox(height: 8),
                TextField(
                    controller: _nw2,
                    obscureText: true,
                    decoration: const InputDecoration(
                        prefixIcon: Icon(Icons.key),
                        hintText: 'Ulangi password baru')),
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                        backgroundColor: PtColors.sea600,
                        foregroundColor: Colors.white,
                        minimumSize: const Size.fromHeight(50),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12))),
                    onPressed: _busyPw ? null : _gantiPassword,
                    child: Text(_busyPw ? 'Menyimpan…' : 'Simpan Password'),
                  ),
                ),
              ]),
            ),
          ),
          const SizedBox(height: 22),
          const SectionTitle('Koneksi API'),
          const Text('Bisa diganti & tersimpan otomatis di HP.',
              style: TextStyle(fontSize: 12, color: PtColors.mute)),
          const SizedBox(height: 12),
          TextField(
              controller: _base,
              decoration: const InputDecoration(
                  prefixIcon: Icon(Icons.dns),
                  hintText: 'https://kalteng2.test/api')),
          const SizedBox(height: 12),
          Row(children: [
            Expanded(
              child: ElevatedButton(
                style: ElevatedButton.styleFrom(
                    backgroundColor: PtColors.sea600,
                    foregroundColor: Colors.white,
                    minimumSize: const Size.fromHeight(48)),
                onPressed: _saveBase,
                child: const Text('Simpan'),
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: OutlinedButton(
                style: OutlinedButton.styleFrom(
                    minimumSize: const Size.fromHeight(48)),
                onPressed: _logout,
                child: const Text('Keluar'),
              ),
            ),
          ]),
          if (_msg.isNotEmpty)
            Container(
              margin: const EdgeInsets.only(top: 12),
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                  color: PtColors.sea50,
                  border: Border.all(color: PtColors.sea200),
                  borderRadius: BorderRadius.circular(10)),
              child: Text(_msg,
                  style: const TextStyle(color: PtColors.sea800)),
            ),
        ],
      ),
    );
  }
}
