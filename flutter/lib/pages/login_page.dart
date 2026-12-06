import 'package:flutter/material.dart';

import '../core/api.dart';
import '../core/theme.dart';

class LoginPage extends StatefulWidget {
  final Api api;
  final void Function(Api) onLoggedIn;
  const LoginPage({super.key, required this.api, required this.onLoggedIn});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final _email = TextEditingController();
  final _pass = TextEditingController();
  final _base = TextEditingController();
  bool _busy = false, _showCfg = false;
  String _msg = '';

  @override
  void initState() {
    super.initState();
    _base.text = widget.api.baseUrl;
  }

  Future<void> _saveCfg() async {
    widget.api.baseUrl = _base.text.trim();
    await widget.api.save();
    setState(() => _msg = 'URL server tersimpan.');
  }

  Future<void> _login() async {
    if (_email.text.isEmpty || _pass.text.isEmpty) {
      setState(() => _msg = 'Isi email & password dulu.');
      return;
    }
    setState(() {
      _busy = true;
      _msg = 'Menghubungkan ke ${widget.api.baseUrl} …';
    });
    try {
      final r = await widget.api.fetch('/login',
          method: 'POST', body: {'email': _email.text.trim(), 'password': _pass.text});
      final m = r as Map<String, dynamic>?;
      final t = (m?['token'] ?? m?['data']?['token'] ?? m?['access_token'] ?? '').toString();
      if (t.isEmpty) {
        setState(() => _msg = 'Server tidak mengembalikan token.');
      } else {
        widget.api.token = t;
        await widget.api.save();
        widget.onLoggedIn(widget.api);
        return;
      }
    } on ApiException catch (e) {
      final msg = e.message.toLowerCase().contains('credentials')
          ? 'Email atau password salah.'
          : 'Login gagal: ${e.message}';
      setState(() => _msg = msg.length > 200 ? msg.substring(0, 200) : msg);
    } catch (e) {
      setState(() => _msg = 'Login gagal: server tidak merespons — cek URL via tombol di bawah.');
    }
    setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Stack(
          children: [
            Center(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(24),
                child: Container(
                  constraints: const BoxConstraints(maxWidth: 380),
                  padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 32),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    border: Border.all(color: PtColors.line),
                    borderRadius: BorderRadius.circular(24),
                    boxShadow: [
                      BoxShadow(
                          color: Colors.black.withValues(alpha: 0.10),
                          blurRadius: 32,
                          offset: const Offset(0, 12))
                    ],
                  ),
                  child: Column(
                    children: [
                      const Icon(Icons.forest, size: 72, color: PtColors.sea800),
                      const SizedBox(height: 12),
                      const Text('PalmTrack BOD',
                          style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold)),
                      const Text('Masuk untuk melihat laporan kebun',
                          style: TextStyle(fontSize: 14, color: PtColors.mute)),
                      const SizedBox(height: 20),
                      if (_showCfg)
                        Container(
                          padding: const EdgeInsets.all(12),
                          margin: const EdgeInsets.only(bottom: 14),
                          decoration: BoxDecoration(
                            color: PtColors.bg,
                            border: Border.all(color: PtColors.mauve200, style: BorderStyle.solid),
                            borderRadius: BorderRadius.circular(14),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('URL Server API',
                                  style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.bold,
                                      color: PtColors.mute)),
                              const SizedBox(height: 8),
                              TextField(
                                  controller: _base,
                                  decoration: const InputDecoration(
                                      prefixIcon: Icon(Icons.dns),
                                      hintText: 'https://kalteng2.test/api')),
                              const SizedBox(height: 8),
                              SizedBox(
                                width: double.infinity,
                                child: ElevatedButton(
                                    onPressed: _saveCfg, child: const Text('Simpan URL')),
                              ),
                            ],
                          ),
                        ),
                      TextField(
                          controller: _email,
                          keyboardType: TextInputType.emailAddress,
                          decoration: const InputDecoration(
                              prefixIcon: Icon(Icons.mail), hintText: 'Email')),
                      const SizedBox(height: 10),
                      TextField(
                          controller: _pass,
                          obscureText: true,
                          decoration: const InputDecoration(
                              prefixIcon: Icon(Icons.lock), hintText: 'Password')),
                      const SizedBox(height: 6),
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: PtColors.sea600,
                            foregroundColor: Colors.white,
                            minimumSize: const Size.fromHeight(52),
                            shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12)),
                          ),
                          onPressed: _busy ? null : _login,
                          child: Text(_busy ? 'Menghubungkan…' : 'Masuk'),
                        ),
                      ),
                      if (_msg.isNotEmpty)
                        Container(
                          margin: const EdgeInsets.only(top: 12),
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                              color: PtColors.ruby50,
                              border: Border.all(color: const Color(0xFFEAAEB4)),
                              borderRadius: BorderRadius.circular(10)),
                          child: Text(_msg,
                              style: const TextStyle(
                                  fontSize: 13, color: PtColors.ruby800))),
                    ],
                  ),
                ),
              ),
            ),
            Positioned(
              right: 18,
              bottom: 18,
              child: FloatingActionButton(
                heroTag: 'cfg',
                backgroundColor: Colors.white,
                foregroundColor: PtColors.sea800,
                shape: const CircleBorder(side: BorderSide(color: PtColors.line)),
                onPressed: () => setState(() => _showCfg = !_showCfg),
                child: const Icon(Icons.settings),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
