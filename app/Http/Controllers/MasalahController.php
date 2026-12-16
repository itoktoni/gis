<?php

namespace App\Http\Controllers;

use App\Concerns\ControllerTrait;
use App\Http\Requests\GeneralRequest;
use App\Models\Kebun;
use App\Models\Masalah;
use Illuminate\Validation\ValidationException;

class MasalahController extends Controller
{
    use ControllerTrait {
        postCreate as protected traitPostCreate;
        postUpdate as protected traitPostUpdate;
    }

    public function __construct(Masalah $model)
    {
        $this->model = $model::getModel();
        $this->relationFilters = [
            'masalah_id_kebun' => ['hasKebun', 'kebun_nama'],
        ];
    }

    protected function share($data = [])
    {
        $default = [
            'model' => $this->model,
            'kebunOptions' => kebunOptions(),
            'statusOptions' => Masalah::statusOptions(),
        ];

        return array_merge($default, $data);
    }

    protected function baseQuery()
    {
        return scopeKebun($this->model->with(['hasKebun.hasPt', 'hasKebun.hasDistrik']), 'masalah_id_kebun');
    }

    public function getTable(GeneralRequest $request)
    {
        try {
            $data = $this->getData()->cursorPaginate($request->input('per_page', 25))->withQueryString();
        } catch (\UnexpectedValueException | \InvalidArgumentException $e) {
            // Cursor basi/tidak cocok (mis. dibuat sebelum perubahan urutan) → halaman pertama.
            return redirect()->route('masalah.getTable', $request->except(['cursor', 'page']));
        }

        return $this->views($this->template(), [
            'data' => $data,
            'fields' => $this->getFields(),
        ]);
    }

    protected function applyDefaultOrder($query): void
    {
        if (! request()->input('sort.0')) {
            $query->orderByDesc('masalah_tanggal')->orderByDesc('masalah_id');
        }
    }

    public function postCreate(GeneralRequest $request)
    {
        if (! $request->filled('masalah_status')) {
            $request->merge(['masalah_status' => 'open']);
        }
        if (! $request->filled('masalah_tanggal')) {
            $request->merge(['masalah_tanggal' => now()->toDateString()]);
        }

        $foto = $this->handleFoto($request, null);
        if ($foto !== null) {
            $request->merge(['masalah_file' => $foto]);
        }

        $dokumen = $this->handleDokumen($request, null);
        if ($dokumen !== null) {
            $request->merge(['masalah_dokumen' => $dokumen]);
        }

        $request->merge(['masalah_link' => $this->normalizeLink($request->input('masalah_link'))]);

        return $this->traitPostCreate($request);
    }

    public function postUpdate(GeneralRequest $request, $id)
    {
        $masalah = $this->model->findOrFail($id);
        $existing = $masalah->masalah_file ?? null;

        $foto = $this->handleFoto($request, $existing);
        if ($foto !== $existing) {
            $request->merge(['masalah_file' => $foto]);
        }

        $dokumen = $this->handleDokumen($request, $masalah->masalah_dokumen ?? null);
        if ($dokumen !== ($masalah->masalah_dokumen ?? null)) {
            $request->merge(['masalah_dokumen' => $dokumen]);
        }

        $request->merge(['masalah_link' => $this->normalizeLink($request->input('masalah_link'))]);

        return $this->traitPostUpdate($request, $id);
    }

    private function handleFoto(GeneralRequest $request, ?string $existing): ?string
    {
        if ($request->hasFile('masalah_file')) {
            try {
                $path = uploadFile($request->file('masalah_file'), 'masalah', ['max_size' => 5120]);
                $this->deleteMasalahFile($existing);

                return $path;
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['masalah_file' => $e->getMessage()]);
            }
        }

        if ($request->boolean('remove_masalah_file')) {
            $this->deleteMasalahFile($existing);

            return null;
        }

        return $existing;
    }

    private function handleDokumen(GeneralRequest $request, ?string $existing): ?string
    {
        $files = $request->file('masalah_dokumen');
        if (! empty($files)) {
            $files = is_array($files) ? $files : [$files];
            $paths = [];
            foreach ($files as $file) {
                if (! $file || ! $file->isValid()) continue;
                $maxKb = 10240;
                if ($file->getSize() > $maxKb * 1024) {
                    throw ValidationException::withMessages(['masalah_dokumen' => 'Ukuran dokumen maksimal 10MB.']);
                }
                $ext = strtolower($file->getClientOriginalExtension());
                if (! in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'])) {
                    throw ValidationException::withMessages(['masalah_dokumen' => 'Dokumen harus pdf/doc/xls/gambar.']);
                }
                $paths[] = $file->storeAs('masalah_dokumen', sanitizeFileName($file->getClientOriginalName()), 'public');
            }
            if (! empty($paths)) {
                $this->deleteMasalahFile($existing);
                // kompatibel: 1 file = string biasa, banyak = JSON
                return count($paths) === 1 ? $paths[0] : json_encode($paths);
            }
        }

        if ($request->boolean('remove_masalah_dokumen')) {
            $this->deleteMasalahFile($existing);

            return null;
        }

        return $existing;
    }

    /** Normalisasi textarea link (satu baris satu URL) menjadi JSON atau null. */
    private function normalizeLink($value): ?string
    {
        if (is_array($value)) {
            $links = $value;
        } else {
            $links = preg_split('/[\r\n,]+/', (string) $value);
        }
        $links = array_values(array_unique(array_filter(array_map('trim', $links))));
        if (empty($links)) return null;

        return count($links) === 1 ? $links[0] : json_encode($links);
    }

    private function deleteMasalahFile(?string $path): void
    {
        if (empty($path)) {
            return;
        }
        $paths = json_decode($path, true);
        $paths = is_array($paths) ? $paths : [$path];
        foreach ($paths as $p) {
            if (empty($p) || ! is_string($p)) continue;
            $file = storage_path('app/public/'.$p);
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
