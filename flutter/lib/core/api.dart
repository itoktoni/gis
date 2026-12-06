import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

/// Port dari capacitor/src/js/api.js — config + fetch + form-encoding.
class Api {
  static const _key = 'kalteng2_api_config';
  static const defaultBaseUrl = 'https://kalteng2.test/api';

  String baseUrl;
  String token;

  Api({this.baseUrl = defaultBaseUrl, this.token = ''});

  static Future<Api> load() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_key);
    if (raw == null) return Api();
    try {
      final m = jsonDecode(raw) as Map<String, dynamic>;
      return Api(
        baseUrl: (m['baseUrl'] ?? defaultBaseUrl).toString(),
        token: (m['token'] ?? '').toString(),
      );
    } catch (_) {
      return Api();
    }
  }

  Future<void> save() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_key, jsonEncode({'baseUrl': baseUrl, 'token': token}));
  }

  /// baseUrl tanpa trailing slash + pastikan ada /api (seperti apiUrl() JS).
  String url(String path) {
    var base = baseUrl.trim().replaceAll(RegExp(r'/+$'), '');
    if (!RegExp(r'/api$').hasMatch(base)) base += '/api';
    if (!path.startsWith('/')) path = '/$path';
    return base + path;
  }

  /// Samakan host URL file (foto/dokumen) dengan host API di Setting.
  /// file_url dibangun dari APP_URL server yang belum tentu dikenal HP.
  String hostFix(String u) {
    try {
      final img = Uri.parse(u);
      final base = Uri.parse(url('/'));
      if (img.host != base.host || img.scheme != base.scheme) {
        return img.replace(scheme: base.scheme, host: base.host, port: base.port).toString();
      }
      return u;
    } catch (_) {
      return u;
    }
  }

  Map<String, String> get _headers {
    final h = {'Accept': 'application/json'};
    if (token.isNotEmpty) h['Authorization'] = 'Bearer $token';
    return h;
  }

  /// GET/POST/PUT/DELETE JSON — body Map dikirim form-encoded (server tidak parse JSON).
  Future<dynamic> fetch(String path, {String method = 'GET', Map<String, String>? body}) async {
    final uri = Uri.parse(url(path));
    http.Response res;
    final m = method.toUpperCase();
    if (m == 'POST') {
      res = await http.post(uri, headers: _headers, body: body ?? {});
    } else if (m == 'PUT') {
      res = await http.put(uri, headers: _headers, body: body ?? {});
    } else if (m == 'DELETE') {
      res = await http.delete(uri, headers: _headers);
    } else {
      res = await http.get(uri, headers: _headers);
    }
    dynamic data;
    try {
      data = jsonDecode(res.body);
    } catch (_) {
      data = null;
    }
    if (res.statusCode < 200 || res.statusCode >= 300) {
      throw ApiException(res.statusCode, data);
    }
    return data;
  }

  Future<Map<String, dynamic>?> me() async {
    final d = await fetch('/me');
    return d is Map<String, dynamic> ? d : null;
  }
}

class ApiException implements Exception {
  final int status;
  final dynamic data;
  ApiException(this.status, this.data);

  String get message {
    if (data is Map) {
      final m = data as Map;
      if (m['message'] != null) return m['message'].toString();
      if (m['errors'] is Map) {
        return (m['errors'] as Map).values.expand((e) => e is List ? e : [e]).join(' ');
      }
    }
    return 'HTTP $status';
  }

  @override
  String toString() => message;
}

/// "1.858,68" / 1858.68 / null -> double?  (ribuan titik, desimal koma)
double? parseHa(dynamic v) {
  if (v == null) return null;
  if (v is num) return v.toDouble();
  final s = v.toString().trim();
  if (s.isEmpty) return null;
  if (s.contains(',')) {
    return double.tryParse(s.replaceAll('.', '').replaceAll(',', '.'));
  }
  return double.tryParse(s);
}

/// 1853.95 -> "1.853,95 Ha"  |  null -> "—"
String fmtHa(dynamic v) {
  final n = parseHa(v);
  if (n == null) return '—';
  final neg = n < 0;
  final abs = n.abs();
  final intPart = abs.truncate();
  final frac = ((abs - intPart) * 100).round();
  final intStr = intPart
      .toString()
      .replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.');
  final fracStr = frac.toString().padLeft(2, '0').replaceAll(RegExp(r'0+$'), '');
  return '${neg ? '-' : ''}$intStr${fracStr.isEmpty ? '' : ',$fracStr'} Ha';
}

/// 1853.95 -> "1.854" (tanpa satuan, maks 1 desimal)
String fmtShort(dynamic v) {
  final n = parseHa(v);
  if (n == null) return '—';
  final r = (n * 10).round() / 10;
  final s = r.toString().replaceAll('.', ',');
  final parts = s.split(',');
  final intStr = parts[0].replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.');
  return parts.length > 1 && parts[1] != '0' ? '$intStr,${parts[1]}' : intStr;
}

/// id locale ribuan: 1853 -> "1.853"
String fmtRibu(num v) {
  return v
      .toStringAsFixed(0)
      .replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.');
}
