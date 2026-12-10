<?php

namespace App\Http\Controllers;

use App\Concerns\ControllerTrait;
use App\Enums\SuratJenisEnum;
use App\Http\Requests\GeneralRequest;
use App\Models\Divisi;
use App\Models\Surat;
use App\Models\SuratTemplate;
use App\Models\User;
use App\Services\SuratExportService;
use App\Services\SuratNomorService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class SuratController extends Controller
{
    use ControllerTrait {
        postCreate as protected traitPostCreate;
        postUpdate as protected traitPostUpdate;
    }

    public function __construct(Surat $model)
    {
        $this->model = $model::getModel();
        $this->relationFilters = [
            'surat_id_divisi' => ['hasDivisi', 'divisi_nama'],
        ];
    }

    protected function share($data = [])
    {
        $default = [
            'model' => $this->model,
            'jenisOptions' => SuratJenisEnum::getOptions(),
            'divisiOptions' => Divisi::getCodeOptions(),
            'templateOptions' => SuratTemplate::orderBy('surat_template_kode')->get()
                ->mapWithKeys(fn ($t) => [$t->surat_template_id => $t->surat_template_kode.' - '.$t->surat_template_nama]),
        ];

        return array_merge($default, $data);
    }

    protected function baseQuery()
    {
        return $this->model->with(['hasDivisi', 'hasTemplate']);
    }

    protected function applyDefaultOrder($query): void
    {
        if (! request()->input('sort.0')) {
            $query->orderByDesc('surat_tanggal')->orderByDesc('surat_id');
        }
    }

    public function postCreate(GeneralRequest $request)
    {
        $this->mergeFile($request);
        $this->autoNomor($request);

        return $this->traitPostCreate($request);
    }

    public function postUpdate(GeneralRequest $request, $id)
    {
        $existing = $this->model->findOrFail($id);
        $this->mergeFile($request, $existing);

        return $this->traitPostUpdate($request, $id);
    }

    private function storeScan($file): string
    {
        if (! $file || ! $file->isValid()) {
            throw new \InvalidArgumentException('File tidak valid atau gagal diupload.');
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException('Ukuran file maksimal 5 MB.');
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
            throw new \InvalidArgumentException('Format harus PDF, JPG, atau PNG.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());
        if (! in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'])) {
            throw new \InvalidArgumentException("Tipe file tidak diizinkan: {$mime}.");
        }
        $name = bin2hex(random_bytes(8)).'_'.date('YmdHis').'.'.$ext;
        $file->move(storage_path('app/public/surat'), $name);

        return 'surat/'.$name;
    }

    private function mergeFile(GeneralRequest $request, ?Surat $existing = null): void
    {
        $current = $existing?->surat_file;

        if ($request->hasFile('surat_file')) {
            try {
                $request->merge(['surat_file' => $this->storeScan($request->file('surat_file'))]);
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['surat_file' => $e->getMessage()]);
            }
            if ($current) {
                $old = storage_path('app/public/'.$current);
                if (file_exists($old)) {
                    unlink($old);
                }
            }

            return;
        }

        if ($request->boolean('remove_surat_file')) {
            if ($current) {
                $old = storage_path('app/public/'.$current);
                if (file_exists($old)) {
                    unlink($old);
                }
            }
            $request->merge(['surat_file' => null]);
        }
    }

    private function autoNomor(GeneralRequest $request, ?Surat $existing = null): void
    {
        if ($request->filled('surat_nomor')) {
            return;
        }

        if ($existing && $existing->surat_nomor) {
            $request->merge(['surat_nomor' => $existing->surat_nomor]);

            return;
        }

        $template = $request->filled('surat_id_template')
            ? SuratTemplate::find($request->input('surat_id_template'))
            : null;
        $divisi = $request->filled('surat_id_divisi')
            ? Divisi::find($request->input('surat_id_divisi'))
            : null;

        $tanggal = $request->input('surat_tanggal', now()->toDateString());
        $gen = app(SuratNomorService::class)->generate(
            $request->input('surat_jenis', 'KELUAR'),
            $template?->surat_template_kode,
            $divisi?->divisi_kode,
            $tanggal
        );

        $request->merge([
            'surat_nomor' => $gen['nomor'],
            'surat_urut' => $gen['urut'],
            'surat_kode_jenis' => $request->input('surat_jenis') === 'MASUK' ? 'SM' : ($template?->surat_template_kode ?? 'SK'),
        ]);

        if ($template && blank($request->input('surat_isi'))) {
            $request->merge([
                'surat_isi' => app(SuratNomorService::class)->render(
                    $template->surat_template_isi,
                    (array) $request->input('surat_data', [])
                ),
            ]);
        }
    }

    public function getGenerate(GeneralRequest $request)
    {
        $template = SuratTemplate::findOrFail($request->input('template_id', $request->input('id')));
        $placeholders = app(SuratNomorService::class)->placeholders($template->surat_template_isi);

        return $this->views($this->template('generate'), [
            'template' => $template,
            'placeholders' => $placeholders,
        ]);
    }

    /**
     * Form khusus SPPD: pilih daftar pegawai, tanggal berangkat/kembali,
     * nomor backdate-aware (base = surat terdekat sebelum tanggal).
     */
    public function getSppd(GeneralRequest $request)
    {
        $template = SuratTemplate::where('surat_template_kode', 'SPPD')->first();
        abort_unless($template, 404, 'Template SPPD belum ada. Jalankan migrasi database.');

        $pegawai = User::orderBy('name')->get(['id', 'name', 'jabatan']);

        return $this->views($this->template('sppd'), array_merge($this->share(), [
            'template' => $template,
            'pegawaiOptions' => $pegawai->mapWithKeys(fn ($u) => [
                $u->id => $u->name.($u->jabatan ? ' — '.$u->jabatan : ''),
            ]),
            'pegawaiJabatan' => $pegawai->mapWithKeys(fn ($u) => [$u->id => (string) ($u->jabatan ?? '')]),
            'kategoriOptions' => [
                'Mendesak' => 'Mendesak',
                'Segera' => 'Segera',
                'Biasa' => 'Biasa',
                'Rahasia' => 'Rahasia',
            ],
        ]));
    }

    /**
     * Preview nomor SPPD untuk tanggal + divisi (dipakai AJAX saat tanggal berubah).
     */
    public function getNomorPreview(GeneralRequest $request, SuratNomorService $nomor)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'divisi_id' => 'nullable|exists:divisi,divisi_id',
        ]);

        $divisi = $request->filled('divisi_id') ? Divisi::find($request->input('divisi_id')) : null;
        $gen = $nomor->generateSppd($divisi?->divisi_kode, $request->input('tanggal'));
        $ref = $gen['ref'];

        return response()->json([
            'nomor' => $gen['nomor'],
            'base' => $gen['base'],
            'n' => $gen['n'],
            'ref_nomor' => $ref?->surat_nomor,
            'ref_tanggal' => $ref?->surat_tanggal?->format('Y-m-d'),
        ]);
    }

    public function postSppd(GeneralRequest $request, SuratNomorService $nomor)
    {
        $template = SuratTemplate::where('surat_template_kode', 'SPPD')->firstOrFail();

        $request->validate([
            'surat_tanggal' => 'required|date',
            'surat_nomor' => 'nullable|string|max:255',
            'surat_id_divisi' => 'required|exists:divisi,divisi_id',
            'kategori' => 'nullable|string|max:50',
            'tempat' => 'nullable|string|max:100',
            'surat_lampiran' => 'nullable|string|max:50',
            'pegawai_ids' => 'required|array|min:1',
            'pegawai_ids.*' => 'exists:users,id',
            'jabatan' => 'nullable|array',
            'jabatan.*' => 'nullable|string|max:100',
            'pejabat_id' => 'required|exists:users,id',
            'penandatangan_id' => 'required|exists:users,id',
            'maksud' => 'required|string|max:2000',
            'tempat_tujuan' => 'required|string|max:255',
            'tgl_berangkat' => 'required|date',
            'tgl_kembali' => 'required|date|after_or_equal:tgl_berangkat',
        ]);

        $divisi = Divisi::findOrFail($request->input('surat_id_divisi'));
        $tanggal = $request->input('surat_tanggal');

        // Nomor: pakai yang diketik manual, atau generate backdate-aware.
        // Bila nomor sudah terpakai di database (duplikat), otomatis naik
        // ke nomor bebas berikutnya agar simpan tidak gagal.
        $adjusted = false;
        if ($request->filled('surat_nomor')) {
            $typed = trim($request->input('surat_nomor'));
            $parsed = $nomor->parseNomor($typed);
            if ($parsed && $parsed['n'] !== null && $nomor->nomorExists($typed)) {
                $n = $parsed['n'];
                $guard = 0;
                do {
                    $n++;
                    $typed = $nomor->buildNomor($parsed['base'], $n, $divisi->divisi_kode, $tanggal);
                    $guard++;
                } while ($nomor->nomorExists($typed) && $guard < 50);
                $gen = ['nomor' => $typed, 'urut' => $n, 'base' => $parsed['base'], 'n' => $n];
                $adjusted = true;
            } else {
                // Format baru (08122026-X5K4) atau nomor bebas: bila sudah terpakai,
                // generate ulang agar simpan tidak gagal.
                if ($nomor->nomorExists($typed)) {
                    $g = $nomor->generateSppd($divisi->divisi_kode, $tanggal);
                    $gen = ['nomor' => $g['nomor'], 'urut' => $g['n'], 'base' => $g['base'], 'n' => $g['n']];
                    $adjusted = true;
                } else {
                    $gen = ['nomor' => $typed, 'urut' => $parsed['n'] ?? null, 'base' => $parsed['base'] ?? null, 'n' => $parsed['n'] ?? null];
                }
            }
        } else {
            $g = $nomor->generateSppd($divisi->divisi_kode, $tanggal);
            $gen = ['nomor' => $g['nomor'], 'urut' => $g['n'], 'base' => $g['base'], 'n' => $g['n']];
        }

        // Daftar pegawai + jabatan (bisa override per surat).
        $pegawaiRows = [];
        $pegawaiNames = [];
        foreach (array_unique(array_map('intval', (array) $request->input('pegawai_ids', []))) as $uid) {
            $u = User::find($uid);
            if (! $u) {
                continue;
            }
            $jab = trim((string) ($request->input('jabatan.'.$uid, '') ?: ($u->jabatan ?? '')));
            $pegawaiRows[] = ['id' => $u->id, 'nama' => $u->name, 'jabatan' => $jab];
            $pegawaiNames[] = $u->name;
        }
        if ($pegawaiRows === []) {
            throw ValidationException::withMessages(['pegawai_ids' => 'Pilih minimal 1 pegawai.']);
        }

        $pejabat = User::findOrFail($request->input('pejabat_id'));
        $ttd = User::findOrFail($request->input('penandatangan_id'));

        $berangkat = Carbon::parse($request->input('tgl_berangkat'));
        $kembali = Carbon::parse($request->input('tgl_kembali'));
        $lama = $berangkat->diffInDays($kembali) + 1; // inklusif: 3–7 Des = 5 hari

        $tglId = fn ($d) => Carbon::parse($d)->locale('id')->isoFormat('D MMMM Y');

        $listHtml = '<ol>';
        foreach ($pegawaiRows as $i => $p) {
            $listHtml .= '<li><strong>'.e($p['nama']).'</strong>'.($p['jabatan'] !== '' ? '<br>'.e($p['jabatan']) : '').'</li>';
        }
        $listHtml .= '</ol>';

        $data = [
            'nomor' => $gen['nomor'],
            'tanggal_surat' => $tglId($tanggal),
            'tempat' => $request->input('tempat', ''),
            'pejabat_memerintah' => $pejabat->name,
            'pegawai_rows' => $listHtml,
            'maksud' => $request->input('maksud'),
            'tempat_tujuan' => $request->input('tempat_tujuan'),
            'tgl_berangkat' => $tglId($berangkat),
            'tgl_kembali' => $tglId($kembali),
            'lama' => $lama,
            'penandatangan' => $ttd->name,
            'jabatan_penandatangan' => $ttd->jabatan ?: $divisi->divisi_nama,
            'kategori' => $request->input('kategori', ''),
            'divisi_nama' => $divisi->divisi_nama,
        ];

        $request->merge([
            'surat_jenis' => 'KELUAR',
            'surat_kode_jenis' => 'SPPD',
            'surat_nomor' => $gen['nomor'],
            'surat_urut' => $gen['urut'],
            'surat_tanggal' => $tanggal,
            'surat_id_divisi' => $divisi->divisi_id,
            'surat_id_template' => $template->surat_template_id,
            'surat_perihal' => 'Perjalanan Dinas - '.implode(', ', $pegawaiNames),
            'surat_dari' => auth()->user()->name,
            'surat_kepada' => implode(', ', $pegawaiNames),
            'surat_lampiran' => $request->input('surat_lampiran', '—'),
            'surat_keterangan' => $request->input('kategori', ''),
            'surat_data' => array_merge($data, [
                'pegawai' => $pegawaiRows,
                'pejabat' => ['id' => $pejabat->id, 'nama' => $pejabat->name],
                'penandatangan' => ['id' => $ttd->id, 'nama' => $ttd->name],
                'nomor_base' => $gen['base'],
                'nomor_n' => $gen['n'],
                'tgl_berangkat_raw' => $berangkat->toDateString(),
                'tgl_kembali_raw' => $kembali->toDateString(),
            ]),
            'surat_isi' => $nomor->render($template->surat_template_isi, $data),
        ]);

        $payload = \App\Actions\CreateAction::run($request, $this->model);
        if (! empty($payload['status']) && $adjusted) {
            $payload['message'] .= ' Nomor disesuaikan menjadi '.$gen['nomor'].' karena sudah terpakai.';
        }

        return $this->response($payload);
    }

    public function postGenerate(GeneralRequest $request, SuratNomorService $nomor)
    {
        $template = SuratTemplate::findOrFail($request->input('surat_id_template'));

        $data = [];
        foreach ($nomor->placeholders($template->surat_template_isi) as $key) {
            $data[$key] = $request->input('data_'.$key);
        }

        $request->merge([
            'surat_jenis' => 'KELUAR',
            'surat_tanggal' => $request->input('surat_tanggal', now()->toDateString()),
            'surat_data' => $data,
            'surat_isi' => $nomor->render($template->surat_template_isi, $data),
        ]);
        $this->autoNomor($request);

        return $this->traitPostCreate($request);
    }

    public function getExportPdf(GeneralRequest $request, $id, SuratExportService $export)
    {
        $surat = $this->model->findOrFail($id);

        return $export->pdf($surat)->download('surat-'.str_replace('/', '-', $surat->surat_nomor ?? $id).'.pdf');
    }

    public function getExportDocx(GeneralRequest $request, $id, SuratExportService $export)
    {
        $surat = $this->model->findOrFail($id);
        $path = $export->docx($surat);

        return response()->download($path, 'surat-'.str_replace('/', '-', $surat->surat_nomor ?? $id).'.docx')->deleteFileAfterSend(true);
    }
}
