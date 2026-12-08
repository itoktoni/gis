<?php

namespace App\Http\Controllers;

use App\Actions\CreateAction;
use App\Actions\UpdateAction;
use App\Concerns\ControllerTrait;
use App\Enums\SppdStatusEnum;
use App\Http\Requests\GeneralRequest;
use App\Models\Divisi;
use App\Models\Sppd;
use App\Models\SppdPeserta;
use App\Models\Surat;
use App\Models\SuratTemplate;
use App\Models\User;
use App\Services\SuratNomorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SppdController extends Controller
{
    use ControllerTrait {
        getDelete as protected traitGetDelete;
        postDelete as protected traitPostDelete;
    }

    public function __construct(Sppd $model)
    {
        $this->model = $model::getModel();
    }

    protected function share($data = [])
    {
        $userPrices = User::orderBy('name')
            ->get(['id', 'user_uang_harian', 'user_uang_makan', 'user_uang_penginapan'])
            ->mapWithKeys(fn ($u) => [$u->id => [
                'harian' => (int) ($u->user_uang_harian ?? config('sppd.uang_harian', 0)),
                'makan' => (int) ($u->user_uang_makan ?? config('sppd.uang_makan', 0)),
                'penginapan' => (int) ($u->user_uang_penginapan ?? config('sppd.uang_penginapan', 0)),
            ]]);
        $default = [
            'model' => $this->model,
            'statusOptions' => SppdStatusEnum::getOptions(),
            'divisiOptions' => Divisi::getCodeOptions(),
            'userOptions' => $this->isOwnOnly()
                ? User::where('id', auth()->id())->orderBy('name')->pluck('name', 'id')->all()
                : User::orderBy('name')->pluck('name', 'id')->all(),
            'userPrices' => $userPrices,
            'tarifDefault' => (int) config('sppd.tarif_harian', 150000),
        ];

        return array_merge($default, $data);
    }

    protected function getData()
    {
        $query = $this->model->with(['hasPeserta.hasUser', 'hasDivisi']);
        if ($this->isOwnOnly()) {
            $query->whereHas('hasPeserta', fn ($q) => $q->where('sppd_peserta_id_user', auth()->id()));
        }

        return $query->filter()->sort();
    }

    protected function applyDefaultOrder($query): void
    {
        if (! request()->input('sort.0')) {
            $query->orderByDesc('sppd_tanggal')->orderByDesc('sppd_id');
        }
    }

    private function isOwnOnly(): bool
    {
        if (! auth()->check()) {
            return false;
        }

        // Admin/developer/finance/sekretaris melihat semua;
        // peran lain hanya data milik sendiri (satu peserta = satu laporan).
        return ! in_array(auth()->user()->role ?? '', ['admin', 'developer', 'finance', 'sekretaris'], true);
    }

    private function isFinance(): bool
    {
        return in_array(auth()->user()->role ?? '', ['admin', 'developer', 'finance'], true);
    }

    /** User biasa hanya boleh membuka SPPD yang melibatkannya. */
    private function findSppd(int $id): Sppd
    {
        $sppd = $this->model->with(['hasPeserta.hasUser', 'hasDivisi'])->findOrFail($id);
        if ($this->isOwnOnly() && ! $sppd->hasPeserta->contains('sppd_peserta_id_user', (int) auth()->id())) {
            abort(403);
        }

        return $sppd;
    }

    private function findPeserta(int $id): SppdPeserta
    {
        $peserta = SppdPeserta::with(['hasSppd.hasPeserta', 'hasUser'])->findOrFail($id);
        if ($this->isOwnOnly() && (int) $peserta->sppd_peserta_id_user !== (int) auth()->id()) {
            abort(403);
        }

        return $peserta;
    }

    public function postCreate(GeneralRequest $request, SuratNomorService $nomor)
    {
        $request->validate([
            'sppd_tanggal' => 'required|date',
            'sppd_id_divisi' => 'nullable|exists:divisi,divisi_id',
            'sppd_tgl_berangkat' => 'required|date',
            'sppd_tgl_kembali' => 'required|date|after_or_equal:sppd_tgl_berangkat',
            'sppd_maksud' => 'required|string|max:10000',
            'sppd_tempat_tujuan' => 'required|string|max:255',
            'sppd_pejabat' => 'nullable|string|max:255',
            'sppd_penandatangan' => 'nullable|string|max:255',
            'sppd_jabatan_ttd' => 'nullable|string|max:255',
            'sppd_tempat_keluar' => 'nullable|string|max:100',
            'sppd_keterangan' => 'nullable|string',
            'peserta_ids' => 'required|array|min:1',
            'peserta_ids.*' => 'exists:users,id',
            'biaya' => 'nullable|array',
            'biaya.*.harian' => 'nullable|integer|min:0',
            'biaya.*.makan' => 'nullable|integer|min:0',
            'biaya.*.penginapan' => 'nullable|integer|min:0',
        ]);

        // User biasa hanya bisa membuat untuk dirinya sendiri.
        $pesertaIds = array_unique(array_map('intval', (array) $request->input('peserta_ids', [])));
        if ($this->isOwnOnly()) {
            $pesertaIds = [(int) auth()->id()];
        }

        $divisi = $request->filled('sppd_id_divisi')
            ? Divisi::find($request->input('sppd_id_divisi'))
            : null;
        $tanggal = $request->input('sppd_tanggal');
        $gen = $nomor->generateSppd($divisi?->divisi_kode, $tanggal);

        $lama = Sppd::hitungHari($request->input('sppd_tgl_berangkat'), $request->input('sppd_tgl_kembali'));
        $sumTarif = (int) config('sppd.uang_harian', 0) + (int) config('sppd.uang_makan', 0) + (int) config('sppd.uang_penginapan', 0);

        // Arsip surat keluar (kode SPPD) agar nomor tercatat di persuratan.
        $template = SuratTemplate::where('surat_template_kode', 'SPPD')->first();
        $names = User::whereIn('id', $pesertaIds)->orderBy('name')->pluck('name')->all();
        $surat = Surat::create([
            'surat_jenis' => 'KELUAR',
            'surat_kode_jenis' => 'SPPD',
            'surat_nomor' => $gen['nomor'],
            'surat_urut' => $gen['n'],
            'surat_tanggal' => $tanggal,
            'surat_lampiran' => '—',
            'surat_id_divisi' => $divisi?->divisi_id,
            'surat_id_template' => $template?->surat_template_id,
            'surat_perihal' => 'Perjalanan Dinas - '.implode(', ', $names),
            'surat_dari' => auth()->user()->name,
            'surat_kepada' => implode(', ', $names),
            'surat_keterangan' => $request->input('sppd_keterangan'),
        ]);

        $request->merge([
            'sppd_id_surat' => $surat->surat_id,
            'sppd_id_divisi' => $divisi?->divisi_id,
            'sppd_nomor' => $gen['nomor'],
            'sppd_tanggal' => $tanggal,
            'sppd_lama_hari' => $lama,
            'sppd_tarif_harian' => $sumTarif,
            'sppd_revisi_no' => 0,
            'sppd_status' => 'berjalan',
        ]);

        // Form tidak lagi mengirim tarif tunggal; rincian per peserta diambil
        // dari config tarif user. Field pejabat/ttd ikut lewat validasi model.

        $payload = CreateAction::run($request, $this->model);
        if (empty($payload['status']) || empty($payload['data'])) {
            return $this->response($payload);
        }

        /** @var Sppd $sppd */
        $sppd = $payload['data'];
        $suffix = 'A';
        $biayaInput = (array) $request->input('biaya', []);
        foreach ($pesertaIds as $uid) {
            $u = User::find($uid);
            $b = $biayaInput[$uid] ?? [];
            $harian = array_key_exists('harian', $b) ? max(0, (int) $b['harian']) : (int) ($u->user_uang_harian ?? config('sppd.uang_harian', 0));
            $makan = array_key_exists('makan', $b) ? max(0, (int) $b['makan']) : (int) ($u->user_uang_makan ?? config('sppd.uang_makan', 0));
            $inap = array_key_exists('penginapan', $b) ? max(0, (int) $b['penginapan']) : (int) ($u->user_uang_penginapan ?? config('sppd.uang_penginapan', 0));
            SppdPeserta::create([
                'sppd_peserta_id_sppd' => $sppd->sppd_id,
                'sppd_peserta_id_user' => $uid,
                'sppd_peserta_suffix' => $suffix++,
                'sppd_peserta_tgl_berangkat' => $request->input('sppd_tgl_berangkat'),
                'sppd_peserta_tgl_kembali' => $request->input('sppd_tgl_kembali'),
                'sppd_peserta_tarif_harian' => $harian + $makan + $inap,
                'sppd_peserta_uang_harian' => $harian,
                'sppd_peserta_uang_makan' => $makan,
                'sppd_peserta_uang_penginapan' => $inap,
                'sppd_peserta_status' => SppdStatusEnum::DINAS,
            ]);
        }

        return $this->response($payload);
    }

    public function getUpdate(GeneralRequest $request, $id)
    {
        $sppd = $this->findSppd((int) $id);

        return $this->views($this->template('form'), array_merge($this->share(), [
            'model' => $sppd,
        ]));
    }

    public function postUpdate(GeneralRequest $request, $id)
    {
        $sppd = $this->findSppd((int) $id);

        $request->validate([
            'biaya' => 'nullable|array',
            'biaya.*.harian' => 'nullable|integer|min:0',
            'biaya.*.makan' => 'nullable|integer|min:0',
            'biaya.*.penginapan' => 'nullable|integer|min:0',
        ]);

        foreach ((array) $request->input('biaya', []) as $pid => $r) {
            $p = $sppd->hasPeserta->firstWhere('sppd_peserta_id', (int) $pid);
            if (! $p || $p->sppd_peserta_status === SppdStatusEnum::PAID) {
                continue; // sudah dibayar: terkunci
            }
            $p->update([
                'sppd_peserta_uang_harian' => max(0, (int) ($r['harian'] ?? $p->sppd_peserta_uang_harian)),
                'sppd_peserta_uang_makan' => max(0, (int) ($r['makan'] ?? $p->sppd_peserta_uang_makan)),
                'sppd_peserta_uang_penginapan' => max(0, (int) ($r['penginapan'] ?? $p->sppd_peserta_uang_penginapan)),
            ]);
            $p->update([
                'sppd_peserta_tarif_harian' => (int) $p->fresh()->sppd_peserta_uang_harian
                    + (int) $p->fresh()->sppd_peserta_uang_makan
                    + (int) $p->fresh()->sppd_peserta_uang_penginapan,
                'sppd_peserta_biaya' => $p->sppd_peserta_status === SppdStatusEnum::VERIFIED
                    ? $p->fresh()->hitungBiaya()
                    : $p->sppd_peserta_biaya,
            ]);
        }

        if (! $request->filled('sppd_nomor')) {
            $request->merge(['sppd_nomor' => $sppd->sppd_nomor]);
        }
        if (! $request->filled('sppd_tarif_harian')) {
            $request->merge(['sppd_tarif_harian' => $sppd->sppd_tarif_harian]);
        }

        $payload = UpdateAction::run($request, $id, $this->model);

        return $this->response($payload);
    }

    public function getShow(GeneralRequest $request, $id)
    {
        $sppd = $this->findSppd((int) $id);

        return $this->views($this->template(), array_merge($this->share(), [
            'sppd' => $sppd,
        ]));
    }

    // ---------- LPJ (pertanggungjawaban + tanggal aktual/revisi) ----------

    public function getLpj(GeneralRequest $request, $id)
    {
        $peserta = $this->findPeserta((int) $id);
        abort_if(! in_array($peserta->sppd_peserta_status, [SppdStatusEnum::DINAS, SppdStatusEnum::LPJ]), 403, 'LPJ sudah lewat tahap ini.');

        return $this->views($this->template(), array_merge($this->share(), [
            'peserta' => $peserta,
        ]));
    }

    public function postLpj(GeneralRequest $request, $id)
    {
        $peserta = $this->findPeserta((int) $id);
        abort_if(! in_array($peserta->sppd_peserta_status, [SppdStatusEnum::DINAS, SppdStatusEnum::LPJ]), 403);

        $request->validate([
            'aktual_berangkat' => 'required|date',
            'aktual_kembali' => 'required|date|after_or_equal:aktual_berangkat',
            'hasil' => 'required|string|max:20000',
            'action_plan' => 'nullable|string|max:20000',
            'foto' => 'nullable|array|max:5',
            'foto.*' => 'image|max:5120',
            'remove_foto' => 'nullable|array',
            'remove_foto.*' => 'string',
        ]);

        $revisi = $request->input('aktual_berangkat') !== $peserta->sppd_peserta_tgl_berangkat->toDateString()
            || $request->input('aktual_kembali') !== $peserta->sppd_peserta_tgl_kembali->toDateString();

        // Foto kondisi lapangan: hapus yang dicentang, tambah upload baru (maks 5).
        $fotos = array_values((array) ($peserta->sppd_peserta_foto ?? []));
        foreach ((array) $request->input('remove_foto', []) as $rm) {
            if (in_array($rm, $fotos, true)) {
                $file = storage_path('app/public/'.$rm);
                if (is_file($file)) {
                    @unlink($file);
                }
                $fotos = array_values(array_diff($fotos, [$rm]));
            }
        }
        foreach ((array) $request->file('foto', []) as $f) {
            if (! $f || ! $f->isValid() || count($fotos) >= 5) {
                continue;
            }
            try {
                $fotos[] = uploadFile($f, 'sppd/lpj', ['max_size' => 5120]);
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['foto' => $e->getMessage()]);
            }
        }

        $peserta->update([
            'sppd_peserta_aktual_berangkat' => $request->input('aktual_berangkat'),
            'sppd_peserta_aktual_kembali' => $request->input('aktual_kembali'),
            'sppd_peserta_hasil' => $request->input('hasil'),
            'sppd_peserta_action_plan' => $request->input('action_plan'),
            'sppd_peserta_foto' => array_values($fotos),
            'sppd_peserta_status' => SppdStatusEnum::LPJ,
        ]);

        if ($revisi) {
            $peserta->hasSppd()->increment('sppd_revisi_no');
        }

        return $this->response([
            'code' => 200,
            'status' => true,
            'message' => 'LPJ tersimpan'.($revisi ? ' (tercatat sebagai revisi tanggal).' : '.'),
            'data' => $peserta->fresh(),
        ]);
    }

    // ---------- Verifikasi finance ----------

    public function getVerify(GeneralRequest $request, $id)
    {
        abort_unless($this->isFinance(), 403);
        $peserta = SppdPeserta::with(['hasSppd', 'hasUser'])->findOrFail($id);
        abort_if($peserta->sppd_peserta_status === SppdStatusEnum::PAID, 403, 'Sudah dibayar, tidak bisa diubah.');

        return $this->views($this->template(), array_merge($this->share(), [
            'peserta' => $peserta,
        ]));
    }

    public function postVerify(GeneralRequest $request, $id)
    {
        abort_unless($this->isFinance(), 403);
        $peserta = SppdPeserta::with('hasSppd')->findOrFail($id);
        abort_if($peserta->sppd_peserta_status === SppdStatusEnum::PAID, 403);

        $request->validate([
            'aktual_berangkat' => 'required|date',
            'aktual_kembali' => 'required|date|after_or_equal:aktual_berangkat',
            'uang_harian' => 'required|integer|min:0',
            'uang_makan' => 'required|integer|min:0',
            'uang_penginapan' => 'required|integer|min:0',
            'catatan' => 'nullable|string|max:2000',
            'sudah_dibayar' => 'nullable|boolean',
        ]);

        $revisi = $request->input('aktual_berangkat') !== $peserta->sppd_peserta_tgl_berangkat->toDateString()
            || $request->input('aktual_kembali') !== $peserta->sppd_peserta_tgl_kembali->toDateString();

        // Upload bukti pembayaran (opsional, bisa sekalian saat verifikasi).
        // Gambar via uploadFile(), PDF via uploadDocument().
        $bukti = $peserta->sppd_peserta_bukti;
        if ($request->hasFile('bukti')) {
            $f = $request->file('bukti');
            $isPdf = strtolower($f->getClientOriginalExtension()) === 'pdf'
                || ($f->getMimeType() === 'application/pdf');
            try {
                $bukti = $isPdf
                    ? uploadDocument($f, 'sppd', ['max_size' => 5120])
                    : uploadFile($f, 'sppd', ['max_size' => 2048]);
                if ($peserta->sppd_peserta_bukti && $peserta->sppd_peserta_bukti !== $bukti) {
                    $old = storage_path('app/public/'.$peserta->sppd_peserta_bukti);
                    if (is_file($old)) {
                        @unlink($old);
                    }
                }
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['bukti' => $e->getMessage()]);
            }
        }

        $dibayar = $request->boolean('sudah_dibayar');

        $peserta->update([
            'sppd_peserta_aktual_berangkat' => $request->input('aktual_berangkat'),
            'sppd_peserta_aktual_kembali' => $request->input('aktual_kembali'),
            'sppd_peserta_uang_harian' => $request->input('uang_harian'),
            'sppd_peserta_uang_makan' => $request->input('uang_makan'),
            'sppd_peserta_uang_penginapan' => $request->input('uang_penginapan'),
            'sppd_peserta_tarif_harian' => (int) $request->input('uang_harian') + (int) $request->input('uang_makan') + (int) $request->input('uang_penginapan'),
            'sppd_peserta_catatan' => $request->input('catatan'),
            'sppd_peserta_bukti' => $bukti,
        ]);
        $peserta->update([
            'sppd_peserta_biaya' => $peserta->fresh()->hitungBiaya(),
            'sppd_peserta_status' => $dibayar ? SppdStatusEnum::PAID : SppdStatusEnum::VERIFIED,
            'sppd_peserta_dibayar_at' => $dibayar ? now() : $peserta->sppd_peserta_dibayar_at,
        ]);

        if ($revisi) {
            $peserta->hasSppd()->increment('sppd_revisi_no');
        }

        // Bila semua peserta sudah dibayar, SPPD induk ikut selesai.
        $sppd = $peserta->hasSppd()->with('hasPeserta')->first();
        if ($dibayar && $sppd && $sppd->hasPeserta->every(fn ($p) => $p->sppd_peserta_status === SppdStatusEnum::PAID)) {
            $sppd->update(['sppd_status' => 'selesai']);
        }

        $done = [
            'code' => 200,
            'status' => true,
            'message' => $dibayar
                ? 'SPPD terverifikasi dan ditandai sudah dibayar. Biaya: Rp '.number_format($peserta->fresh()->sppd_peserta_biaya, 0, ',', '.')
                : 'SPPD terverifikasi. Biaya: Rp '.number_format($peserta->fresh()->sppd_peserta_biaya, 0, ',', '.'),
            'data' => $peserta->fresh(),
        ];

        // Sudah PAID → halaman verify menolak status ini, jadi alihkan ke detail SPPD.
        if ($dibayar && $sppd) {
            return $this->response($done, redirect()->route('sppd.getShow', ['id' => $sppd->sppd_id]));
        }

        return $this->response($done);
    }

    // ---------- Pembayaran finance ----------

    public function getPay(GeneralRequest $request, $id)
    {
        abort_unless($this->isFinance(), 403);
        $peserta = SppdPeserta::with(['hasSppd', 'hasUser'])->findOrFail($id);
        abort_if($peserta->sppd_peserta_status !== SppdStatusEnum::VERIFIED, 403, 'Hanya yang sudah terverifikasi bisa dibayar.');

        return $this->views($this->template(), array_merge($this->share(), [
            'peserta' => $peserta,
        ]));
    }

    public function postPay(GeneralRequest $request, $id)
    {
        abort_unless($this->isFinance(), 403);
        $peserta = SppdPeserta::with('hasSppd.hasPeserta')->findOrFail($id);
        abort_if($peserta->sppd_peserta_status !== SppdStatusEnum::VERIFIED, 403);

        if ($request->hasFile('bukti')) {
            try {
                $request->merge(['sppd_peserta_bukti' => uploadFile($request->file('bukti'), 'sppd', ['max_size' => 2048])]);
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['bukti' => $e->getMessage()]);
            }
        }

        if (! $peserta->sppd_peserta_biaya) {
            $peserta->sppd_peserta_biaya = $peserta->hitungBiaya();
        }

        $peserta->update([
            'sppd_peserta_biaya' => $peserta->sppd_peserta_biaya,
            'sppd_peserta_bukti' => $request->input('sppd_peserta_bukti', $peserta->sppd_peserta_bukti),
            'sppd_peserta_status' => SppdStatusEnum::PAID,
            'sppd_peserta_dibayar_at' => now(),
        ]);

        $sppd = $peserta->hasSppd;
        if ($sppd->hasPeserta->every(fn ($p) => $p->sppd_peserta_status === SppdStatusEnum::PAID)) {
            $sppd->update(['sppd_status' => 'selesai']);
        }

        return $this->response([
            'code' => 200,
            'status' => true,
            'message' => 'Pembayaran tercatat.',
            'data' => $peserta->fresh(),
        ]);
    }

    public function getTable(GeneralRequest $request)
    {
        $data = $this->getData()->cursorPaginate($request->input('per_page', 25))->withQueryString();

        return $this->views($this->template(), [
            'data' => $data,
            'fields' => $this->getFields(),
        ]);
    }

    // ---------- Penyelesaian perjalanan dinas ----------

    public function getPenyelesaian(GeneralRequest $request)
    {
        $query = SppdPeserta::with(['hasSppd', 'hasUser'])
            ->whereIn('sppd_peserta_status', [SppdStatusEnum::DINAS, SppdStatusEnum::LPJ, SppdStatusEnum::VERIFIED])
            ->whereHas('hasSppd');
        if ($this->isOwnOnly()) {
            $query->where('sppd_peserta_id_user', auth()->id());
        }
        $query->filter()->sort();
        if (! $request->input('sort.0')) {
            $query->orderByDesc('sppd_peserta_id');
        }
        $data = $query->cursorPaginate($request->input('per_page', 25))->withQueryString();

        $pesertaModel = new SppdPeserta;

        return $this->views($this->template(), array_merge($this->share(), [
            'list' => $data,
            'data' => $data,
            'pesertaModel' => $pesertaModel,
            'fields' => $pesertaModel::$filterColumns,
        ]));
    }

    // ---------- Upload gambar dari editor WYSIWYG (TinyMCE) ----------

    public function postEditorUpload(GeneralRequest $request)
    {
        $request->validate([
            'file' => 'required|image|max:5120',
        ]);

        try {
            $path = uploadFile($request->file('file'), 'sppd/lpj', ['max_size' => 5120]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['location' => fileUrl($path)]);
    }

    // ---------- Cetak ----------

    public function getExportDocx(GeneralRequest $request, $id)
    {
        $peserta = $this->findPeserta((int) $id);
        $sppd = $peserta->hasSppd ?? $this->findSppd((int) $peserta->sppd_peserta_id_sppd);

        $path = (new \App\Services\SppdExportService)->docxLpj($sppd, $peserta);

        return response()->download($path, 'lpj-'.str_replace('/', '-', $sppd->sppd_nomor).'-'.$peserta->sppd_peserta_suffix.'.docx')->deleteFileAfterSend(true);
    }

    public function getPrint(GeneralRequest $request, $id)
    {
        $sppd = $this->findSppd((int) $id);
        $pesertaId = $request->input('peserta');
        $list = $pesertaId
            ? $sppd->hasPeserta->where('sppd_peserta_id', (int) $pesertaId)->values()
            : $sppd->hasPeserta;

        return $this->views($this->template(), array_merge($this->share(), [
            'sppd' => $sppd,
            'list' => $list,
        ]));
    }

    public function getExportPdf(GeneralRequest $request, $id)
    {
        $sppd = $this->findSppd((int) $id);
        $pesertaId = $request->input('peserta');
        $list = $pesertaId
            ? $sppd->hasPeserta->where('sppd_peserta_id', (int) $pesertaId)->values()
            : $sppd->hasPeserta;

        $kop = \App\Services\ReportKopService::make('SURAT PERINTAH PERJALANAN DINAS', [
            'dari' => $sppd->sppd_tgl_berangkat?->toDateString(),
            'sampai' => $sppd->sppd_tgl_kembali?->toDateString(),
        ]);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::setOptions([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => false,
            'dpi' => 96,
            'chroot' => [public_path(), storage_path('app/public')],
            'tempDir' => storage_path('app/dompdf-tmp'),
        ])->loadView('pages.sppd.print', array_merge($this->share(), $kop, \App\Services\ReportKopService::pdfImages(), [
            'sppd' => $sppd,
            'list' => $list,
            'pdf' => true,
        ]))->setPaper('A4', 'portrait');

        return $pdf->stream('sppd-'.str_replace('/', '-', $sppd->sppd_nomor).'.pdf');
    }

    /** Hapus SPPD + arsip suratnya (kecuali yang sudah dibayar). */
    public function getDelete(GeneralRequest $request, $id)
    {
        $sppd = $this->model->with('hasPeserta')->findOrFail($id);
        abort_if($sppd->hasPeserta->contains('sppd_peserta_status', SppdStatusEnum::PAID), 403, 'SPPD yang sudah dibayar tidak bisa dihapus.');
        if ($sppd->sppd_id_surat) {
            Surat::where('surat_id', $sppd->sppd_id_surat)->delete();
        }

        return $this->traitGetDelete($request, $id);
    }

    public function postDelete(GeneralRequest $request)
    {
        $ids = array_filter((array) $request->input('ids', []));
        $paid = $this->model->whereIn('sppd_id', $ids)->with('hasPeserta')->get()
            ->filter(fn ($s) => $s->hasPeserta->contains('sppd_peserta_status', SppdStatusEnum::PAID));
        abort_if($paid->isNotEmpty(), 403, 'SPPD yang sudah dibayar tidak bisa dihapus.');
        $suratIds = $this->model->whereIn('sppd_id', $ids)->pluck('sppd_id_surat')->filter()->all();
        if ($suratIds !== []) {
            Surat::whereIn('surat_id', $suratIds)->delete();
        }

        return $this->traitPostDelete($request);
    }
}
