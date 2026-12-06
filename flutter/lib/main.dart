import 'package:flutter/material.dart';

import 'core/api.dart';
import 'core/theme.dart';
import 'pages/catat_page.dart';
import 'pages/dashboard_page.dart';
import 'pages/kebun_page.dart';
import 'pages/laporan_page.dart';
import 'pages/login_page.dart';
import 'pages/peta_page.dart';
import 'pages/setting_page.dart';

void main() => runApp(const PalmTrackApp());

class PalmTrackApp extends StatefulWidget {
  const PalmTrackApp({super.key});
  @override
  State<PalmTrackApp> createState() => _PalmTrackAppState();
}

class _PalmTrackAppState extends State<PalmTrackApp> {
  Api? _api;
  bool _ready = false;

  @override
  void initState() {
    super.initState();
    Api.load().then((a) => setState(() {
          _api = a;
          _ready = true;
        }));
  }

  void _update(Api a) => setState(() => _api = a);

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'PalmTrack BOD',
      theme: ptTheme(),
      debugShowCheckedModeBanner: false,
      home: !_ready
          ? const Scaffold(body: Center(child: CircularProgressIndicator()))
          : (_api!.token.isNotEmpty
              ? HomeShell(api: _api!, onApiChanged: _update)
              : LoginPage(api: _api!, onLoggedIn: _update)),
    );
  }
}

class HomeShell extends StatefulWidget {
  final Api api;
  final void Function(Api) onApiChanged;
  const HomeShell({super.key, required this.api, required this.onApiChanged});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _tab = 0;

  @override
  Widget build(BuildContext context) {
    if (widget.api.token.isEmpty) {
      return LoginPage(api: widget.api, onLoggedIn: widget.onApiChanged);
    }
    final pages = <Widget>[
      DashboardPage(api: widget.api, onGoto: (t) => setState(() => _tab = t)),
      KebunPage(
          api: widget.api,
          onOpenPeta: () => Navigator.push(
              context,
              MaterialPageRoute(
                  builder: (_) => PetaPage(api: widget.api)))),
      CatatPage(api: widget.api),
      LaporanPage(api: widget.api),
      SettingPage(api: widget.api, onApiChanged: widget.onApiChanged),
    ];
    return Scaffold(
      body: IndexedStack(index: _tab, children: pages),
      bottomNavigationBar: Container(
        margin: const EdgeInsets.fromLTRB(12, 0, 12, 0),
        decoration: BoxDecoration(
          color: Colors.white,
          border: Border.all(color: PtColors.line),
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
          boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.14), blurRadius: 32, offset: const Offset(0, -8))],
        ),
        child: SafeArea(
          child: Row(
            children: [
              _navItem(0, Icons.home, 'Beranda'),
              _navItem(1, Icons.forest, 'Kebun'),
              _navItem(2, Icons.add_circle, 'Catat'),
              _navItem(3, Icons.description, 'Laporan'),
              _navItem(4, Icons.settings, 'Setting'),
            ],
          ),
        ),
      ),
    );
  }

  Widget _navItem(int i, IconData icon, String label) {
    final active = _tab == i;
    return Expanded(
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: () => setState(() => _tab = i),
        child: Container(
          margin: const EdgeInsets.all(6),
          padding: const EdgeInsets.symmetric(vertical: 8),
          decoration: BoxDecoration(
            color: active ? PtColors.sea50 : Colors.transparent,
            borderRadius: BorderRadius.circular(18),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(icon, size: 25, color: active ? PtColors.sea800 : PtColors.mute),
              const SizedBox(height: 3),
              Text(label,
                  style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w600,
                      color: active ? PtColors.sea800 : PtColors.mute)),
            ],
          ),
        ),
      ),
    );
  }
}
