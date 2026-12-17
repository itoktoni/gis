<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\Kebun;
use App\Models\KmsDocument;
use App\Models\Masalah;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BukuPintarController extends Controller
{
    private function userRow(User $u): array
    {
        $kebuns = $u->hasKebunList->map(fn ($k) => [
            'id' => $k->kebun_id,
            'kebun_nama' => $k->kebun_nama,
            'nama' => $k->kebun_nama,
            'distrik' => $k->hasDistrik?->distrik_nama,
            'distrik_kode' => $k->hasDistrik?->distrik_kode,
            'region' => $k->hasDistrik?->distrik_keterangan,
            'pt' => $k->hasPt?->pt_nama,
            'kabupaten' => $k->kebun_kabupaten,
        ])->values();

        // Kebun & distrik eksplisit dari master Users (field baru) ikut disertakan.
        if ($u->hasKebun && ! $kebuns->contains('id', $u->hasKebun->kebun_id)) {
            $k = $u->hasKebun;
            $kebuns->push([
                'id' => $k->kebun_id,
                'kebun_nama' => $k->kebun_nama,
                'nama' => $k->kebun_nama,
                'distrik' => $k->hasDistrik?->distrik_nama,
                'distrik_kode' => $k->hasDistrik?->distrik_kode,
                'region' => $k->hasDistrik?->distrik_keterangan,
                'pt' => $k->hasPt?->pt_nama,
                'kabupaten' => $k->kebun_kabupaten,
            ]);
        }
        $distriks = $kebuns->map(fn ($k) => array_filter([
            'nama' => $k['distrik'], 'kode' => $k['distrik_kode'], 'region' => $k['region'],
        ]))->filter()->unique('nama')->values()->all();
        if ($u->hasDistrik && ! collect($distriks)->contains('nama', $u->hasDistrik->distrik_nama)) {
            $d = $u->hasDistrik;
            $distriks[] = array_filter([
                'nama' => $d->distrik_nama, 'kode' => $d->distrik_kode, 'region' => $d->distrik_keterangan,
            ]);
        }
        $pts = $kebuns->pluck('pt')->filter()->unique()->values()->all();

        return [
            'id' => $u->id,
            'nama' => $u->name,
            'name' => $u->name,
            'email' => $u->email,
            'nik' => $u->nik,
            'phone' => $u->phone,
            'no_hp' => $u->phone,
            'jabatan' => $u->hasJabatan?->jabatan_nama ?? $u->jabatan ?? $u->role,
            'jabatan_kode' => $u->hasJabatan?->jabatan_kode,
            'divisi' => $u->hasJabatan?->hasDivisi?->divisi_nama,
            'role' => $u->role,
            'status' => $u->status_karyawan,
            'status_karyawan' => $u->status_karyawan,
            'tanggal_masuk' => $u->tanggal_masuk?->toDateString(),
            'masa_kerja' => $u->masa_kerja,
            'usia' => $u->usia,
            'avatar_url' => $u->avatar_url ?: null,
            'unit' => $kebuns->pluck('kebun_nama')->join(', '),
            'kebun_list' => $kebuns->all(),
            'distrik_list' => $distriks,
            'distrik' => collect($distriks)->pluck('nama')->join(', ') ?: null,
            'region' => collect($distriks)->pluck('region')->filter()->unique()->join('; ') ?: null,
            'pt_list' => $pts,
            'pt' => implode(', ', $pts) ?: null,
        ];
    }

    /** GET /api/karyawan — ringan untuk HP (search, filter jabatan/status) */
    public function karyawan(Request $request): JsonResponse
    {
        $q = User::with(['hasJabatan.hasDivisi', 'hasKebunList.hasDistrik', 'hasKebunList.hasPt', 'hasDistrik', 'hasKebun.hasDistrik', 'hasKebun.hasPt'])->orderBy('name');
        if ($request->filled('q')) {
            $s = '%'.$request->input('q').'%';
            $q->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('nik', 'like', $s)->orWhere('jabatan', 'like', $s)->orWhere('phone', 'like', $s));
        }
        if ($request->filled('jabatan')) {
            $j = $request->input('jabatan');
            $q->where(fn ($w) => $w->where('jabatan', $j)->orWhereHas('hasJabatan', fn ($h) => $h->where('jabatan_nama', $j)));
        }
        if ($request->filled('status')) {
            $q->where('status_karyawan', $request->input('status'));
        }
        $per = min((int) $request->input('per_page', 100), 500);
        $rows = $q->limit($per)->get()->map(fn ($u) => $this->userRow($u))->values();

        return response()->json(['data' => $rows, 'total' => $rows->count()]);
    }

    /** GET /api/karyawan/{id} */
    public function karyawanShow(int $id): JsonResponse
    {
        $u = User::with(['hasJabatan.hasDivisi', 'hasKebunList.hasDistrik', 'hasKebunList.hasPt', 'hasDistrik', 'hasKebun.hasDistrik', 'hasKebun.hasPt'])->findOrFail($id);

        return response()->json(['data' => $this->userRow($u)]);
    }

    /** GET /api/karyawan-summary — angka hero + opsi filter */
    public function karyawanSummary(): JsonResponse
    {
        $total = User::count();
        $byStatus = User::selectRaw('COALESCE(status_karyawan, ?) as s, COUNT(*) as c', ['-'])->groupBy('s')->pluck('c', 's');
        $byJabatan = User::selectRaw('COALESCE(jabatan, ?) as j, COUNT(*) as c', ['-'])->groupBy('j')->orderByDesc('c')->limit(20)->pluck('c', 'j');

        return response()->json(['data' => [
            'total' => $total,
            'by_status' => $byStatus,
            'by_jabatan' => $byJabatan,
            'jabatan_options' => Jabatan::orderBy('jabatan_urutan')->pluck('jabatan_nama', 'jabatan_id'),
            'status_options' => \App\Enums\KaryawanStatusEnum::getOptions(),
        ]]);
    }

    /** GET /api/struktur — bagan organisasi (jabatan + penghuni + divisi) */
    public function struktur(): JsonResponse
    {
        $jab = Jabatan::with(['hasDivisi', 'hasParent', 'hasUsers.hasKebunList'])->orderBy('jabatan_urutan')->orderBy('jabatan_nama')->get();
        $data = $jab->map(fn ($j) => [
            'id' => $j->jabatan_id,
            'kode' => $j->jabatan_kode,
            'nama' => $j->jabatan_nama,
            'parent_id' => $j->jabatan_id_parent,
            'parent' => $j->hasParent?->jabatan_nama,
            'divisi' => $j->hasDivisi?->divisi_nama,
            'urutan' => $j->jabatan_urutan,
            'jumlah' => $j->hasUsers->count(),
            'anggota' => $j->hasUsers->map(fn ($u) => ['id' => $u->id, 'nama' => $u->name, 'unit' => $u->hasKebunList->pluck('kebun_nama')->join(', ')])->values()->all(),
        ])->values();

        return response()->json(['data' => $data]);
    }

    /** GET /api/divisi + /api/jabatan — master sederhana */
    public function divisi(): JsonResponse
    {
        $d = Divisi::withCount(['hasDocuments'])->orderBy('divisi_nama')->get()->map(fn ($x) => [
            'id' => $x->divisi_id, 'kode' => $x->divisi_kode, 'nama' => $x->divisi_nama,
            'keterangan' => $x->divisi_keterangan, 'dokumen' => $x->has_documents_count ?? 0,
        ]);

        return response()->json(['data' => $d]);
    }

    public function jabatan(): JsonResponse
    {
        $j = Jabatan::with('hasDivisi')->orderBy('jabatan_urutan')->get()->map(fn ($x) => [
            'id' => $x->jabatan_id, 'kode' => $x->jabatan_kode, 'nama' => $x->jabatan_nama,
            'divisi' => $x->hasDivisi?->divisi_nama,
        ]);

        return response()->json(['data' => $j]);
    }

    /** GET /api/peraturan — dokumen KMS/peraturan + divisi terkait */
    public function peraturan(Request $request): JsonResponse
    {
        $q = KmsDocument::query()->orderByDesc('kms_document_id');
        if ($request->filled('q')) {
            $s = '%'.$request->input('q').'%';
            $q->where(fn ($w) => $w->where('kms_document_judul', 'like', $s)->orWhere('kms_document_deskripsi', 'like', $s));
        }
        $rows = $q->limit(100)->get()->map(fn ($d) => [
            'id' => $d->kms_document_id,
            'judul' => $d->kms_document_judul,
            'deskripsi' => $d->kms_document_deskripsi,
            'status' => $d->kms_document_status,
            'halaman' => $d->kms_document_jumlah_halaman,
            'divisi' => $d->hasDivisis?->map(fn ($v) => $v->divisi_nama)->values()->all() ?? [],
        ]);

        return response()->json(['data' => $rows]);
    }

    /** GET /api/agenda — daftar agenda/informasi aktif untuk Beranda HP */
    public function agenda(): JsonResponse
    {
        $rows = Agenda::aktif()->orderBy('agenda_urutan')->orderBy('agenda_tanggal')->limit(50)->get()->map(fn ($a) => [
            'id' => $a->agenda_id,
            'judul' => $a->agenda_judul,
            'deskripsi' => $a->agenda_deskripsi,
            'hari' => $a->agenda_hari,
            'tanggal' => $a->agenda_tanggal?->toDateString(),
            'jam' => $a->agenda_jam,
            'tempat' => $a->agenda_tempat,
            'tag' => $a->agenda_tag,
            'icon' => $a->agenda_icon ?: 'event',
        ]);

        return response()->json(['data' => $rows]);
    }

    /** GET /api/buku-pintar/dashboard — satu panggilan untuk Beranda */
    public function dashboard(): JsonResponse
    {
        $ids = allowedKebunIds();
        $kebunQ = Kebun::query()->when($ids, fn ($q) => $q->whereIn('kebun_id', $ids));
        $masalahQ = scopeKebun(Masalah::query(), 'masalah_id_kebun');

        return response()->json(['data' => [
            'kebun_total' => (clone $kebunQ)->count(),
            'kebun_luas' => (clone $kebunQ)->sum('kebun_luas_dikelola'),
            'masalah_total' => (clone $masalahQ)->count(),
            'masalah_open' => (clone $masalahQ)->where('masalah_status', 'open')->count(),
            'masalah_proses' => (clone $masalahQ)->where('masalah_status', 'proses')->count(),
            'masalah_selesai' => (clone $masalahQ)->where('masalah_status', 'selesai')->count(),
            'karyawan_total' => User::count(),
            'generated_at' => now()->toDateTimeString(),
        ]]);
    }
}
