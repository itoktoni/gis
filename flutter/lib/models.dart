/// Model ringan — mirror dari payload API Laravel.
class KebunSummary {
  final int id;
  final String name;
  final int total, open, proses, selesai;
  final String? terakhir;
  final String? pt, distrik, kabupaten, keterangan;
  final double? luasDikelola, totalAreal;

  KebunSummary({
    required this.id,
    required this.name,
    this.total = 0,
    this.open = 0,
    this.proses = 0,
    this.selesai = 0,
    this.terakhir,
    this.pt,
    this.distrik,
    this.kabupaten,
    this.keterangan,
    this.luasDikelola,
    this.totalAreal,
  });

  factory KebunSummary.fromJson(Map<String, dynamic> j) => KebunSummary(
        id: (j['id'] as num).toInt(),
        name: (j['name'] ?? '').toString(),
        total: (j['total'] ?? 0) as int,
        open: (j['open'] ?? 0) as int,
        proses: (j['proses'] ?? 0) as int,
        selesai: (j['selesai'] ?? 0) as int,
        terakhir: j['terakhir']?.toString(),
        pt: j['pt']?.toString(),
        distrik: j['distrik']?.toString(),
        kabupaten: j['kabupaten']?.toString(),
        keterangan: j['keterangan']?.toString(),
        luasDikelola: j['luas_dikelola'] == null ? null : (j['luas_dikelola'] as num).toDouble(),
        totalAreal: j['total_areal'] == null ? null : (j['total_areal'] as num).toDouble(),
      );

  bool get bermasalah => open + proses > 0;
}

class KebunDetail {
  final int id;
  final String name;
  final Map<String, dynamic> raw;
  KebunDetail({required this.id, required this.name, required this.raw});
  factory KebunDetail.fromJson(Map<String, dynamic> j) => KebunDetail(
        id: (j['id'] as num).toInt(),
        name: (j['name'] ?? '').toString(),
        raw: j,
      );
}

class Komentar {
  final int id;
  final String isi, user, createdAt;
  final String? fileUrl;
  final List<String> links;
  Komentar({required this.id, required this.isi, required this.user, required this.createdAt, this.fileUrl, this.links = const []});

  factory Komentar.fromJson(Map<String, dynamic> j) => Komentar(
        id: (j['id'] as num?)?.toInt() ?? 0,
        isi: (j['isi'] ?? '').toString(),
        user: (j['user'] ?? 'Pengguna').toString(),
        createdAt: (j['created_at'] ?? '').toString(),
        fileUrl: j['file_url']?.toString(),
        links: ((j['links'] ?? []) as List).map((e) => e.toString()).toList(),
      );
}

class Laporan {
  final int id;
  final String? tanggal, kebun, pencatat, permasalahan;
  final String? kondisi, dampak, penyebab, rtl, status, statusLabel;
  final String? fileUrl, dokumenUrl;
  final List<String> dokumenUrls, links;
  final List<Komentar> komentar;
  final dynamic createdBy;

  Laporan({
    required this.id,
    this.tanggal,
    this.kebun,
    this.pencatat,
    this.permasalahan,
    this.kondisi,
    this.dampak,
    this.penyebab,
    this.rtl,
    this.status,
    this.statusLabel,
    this.fileUrl,
    this.dokumenUrl,
    this.dokumenUrls = const [],
    this.links = const [],
    this.komentar = const [],
    this.createdBy,
  });

  factory Laporan.fromJson(Map<String, dynamic> j) => Laporan(
        id: (j['id'] as num).toInt(),
        tanggal: j['tanggal']?.toString(),
        kebun: j['kebun']?.toString(),
        pencatat: j['pencatat']?.toString(),
        permasalahan: j['permasalahan']?.toString(),
        kondisi: j['kondisi']?.toString(),
        dampak: j['dampak']?.toString(),
        penyebab: j['penyebab']?.toString(),
        rtl: j['rtl']?.toString(),
        status: j['status']?.toString(),
        statusLabel: j['status_label']?.toString(),
        fileUrl: j['file_url']?.toString() ?? j['file_src']?.toString(),
        dokumenUrl: j['dokumen_url']?.toString(),
        dokumenUrls: ((j['dokumen_urls'] ?? j['dokumen_srcs'] ?? []) as List).map((e) => e.toString()).toList(),
        links: ((j['links'] ?? []) as List).map((e) => e.toString()).toList(),
        komentar: ((j['komentar'] ?? []) as List).map((e) => Komentar.fromJson(e as Map<String, dynamic>)).toList(),
        createdBy: j['created_by'],
      );

  bool isOwner(String? myId) {
    if (createdBy == null || myId == null) return true;
    return createdBy.toString() == myId;
  }
}

class KunjunganSpot {
  final String nama, daerah, desc;
  final double lat, lng;
  const KunjunganSpot({required this.nama, required this.daerah, required this.desc, required this.lat, required this.lng});
}
