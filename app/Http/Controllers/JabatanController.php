<?php

namespace App\Http\Controllers;

use App\Concerns\ControllerTrait;
use App\Http\Requests\GeneralRequest;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\User;

class JabatanController extends Controller
{
    use ControllerTrait;

    public function __construct(Jabatan $model)
    {
        $this->model = $model::getModel();
    }

    protected function share($data = [])
    {
        $default = [
            'model' => $this->model,
            'parentOptions' => Jabatan::getCodeOptions(),
            'divisiOptions' => Divisi::getCodeOptions(),
        ];

        return array_merge($default, $data);
    }

    protected function getData()
    {
        return $this->model->with(['hasParent', 'hasDivisi'])->filter()->sort();
    }

    protected function applyDefaultOrder($query): void
    {
        if (! request()->input('sort.0')) {
            $query->orderBy('jabatan_urutan')->orderBy('jabatan_nama');
        }
    }

    /**
     * Struktur organisasi: pohon jabatan + pejabat (nama, jabatan, no HP, email).
     * GET /jabatan/chart — bisa dibuka semua role (policy chart).
     */
    public function getChart(GeneralRequest $request)
    {
        $all = Jabatan::with(['hasUsers', 'hasDivisi'])->orderBy('jabatan_urutan')->orderBy('jabatan_nama')->get();

        $byParent = [];
        foreach ($all as $j) {
            $byParent[$j->jabatan_id_parent ?? 0][] = $j;
        }

        $seen = [];
        $build = function ($parentId) use (&$build, $byParent, &$seen) {
            // Pengaman siklus: parent menunjuk balik ke anaknya.
            if (in_array($parentId, $seen, true)) {
                return [];
            }
            $seen[] = $parentId;

            return collect($byParent[$parentId] ?? [])->map(fn (Jabatan $j) => $this->node($j, $build))->values()->all();
        };

        $tree = $build(0);
        // Fallback: bila belum ada hirarki (semua punya parent / siklus), tampilkan semua.
        if ($tree === []) {
            $tree = $all->map(fn (Jabatan $j) => $this->node($j, $build))->values()->all();
        }

        return $this->views($this->template(), array_merge($this->share(), [
            'tree' => $tree,
        ]));
    }

    /** Satu node Treant: jabatan + daftar pejabat (nama, jabatan teks, HP, email). */
    private function node(Jabatan $jabatan, callable $build): array
    {
        $pejabat = $jabatan->hasUsers->map(fn (User $u) => [
            'nama' => $u->name,
            'jabatan' => $u->jabatan ?: $jabatan->jabatan_nama,
            'phone' => $u->phone,
            'email' => $u->email,
            'avatar' => $u->avatar_url,
        ])->values()->all();

        return [
            'id' => $jabatan->jabatan_id,
            'kode' => $jabatan->jabatan_kode,
            'nama' => $jabatan->jabatan_nama,
            'divisi' => $jabatan->hasDivisi?->divisi_nama,
            'pejabat' => $pejabat,
            'children' => $build($jabatan->jabatan_id),
        ];
    }
}
