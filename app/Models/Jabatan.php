<?php

namespace App\Models;

class Jabatan extends BaseModel
{
    protected $table = 'jabatan';

    protected $primaryKey = 'jabatan_id';

    protected $fillable = [
        'jabatan_kode',
        'jabatan_nama',
        'jabatan_id_parent',
        'jabatan_id_divisi',
        'jabatan_urutan',
        'jabatan_keterangan',
    ];

    public static $filterColumns = [
        'jabatan_kode' => 'Kode',
        'jabatan_nama' => 'Nama Jabatan',
    ];

    public static $sortColumns = [
        'jabatan_urutan',
        'jabatan_kode',
        'jabatan_nama',
    ];

    public static function field_name(): string
    {
        return 'jabatan_nama';
    }

    public function rules(): array
    {
        $ignore = request()->route('id');

        return [
            'jabatan_kode' => 'required|string|max:20|unique:jabatan,jabatan_kode,'.$ignore.',jabatan_id',
            'jabatan_nama' => 'required|string|max:255',
            'jabatan_id_parent' => 'nullable|exists:jabatan,jabatan_id',
            'jabatan_id_divisi' => 'nullable|exists:divisi,divisi_id',
            'jabatan_urutan' => 'nullable|integer|min:0',
            'jabatan_keterangan' => 'nullable|string|max:255',
        ];
    }

    public function hasParent()
    {
        return $this->belongsTo(self::class, 'jabatan_id_parent', 'jabatan_id');
    }

    public function hasChildren()
    {
        return $this->hasMany(self::class, 'jabatan_id_parent', 'jabatan_id')->orderBy('jabatan_urutan');
    }

    public function hasDivisi()
    {
        return $this->belongsTo(Divisi::class, 'jabatan_id_divisi', 'divisi_id');
    }

    public function hasUsers()
    {
        return $this->hasMany(User::class, 'user_id_jabatan', 'jabatan_id')->orderBy('name');
    }

    /** Opsi dropdown: "Kode - Nama". */
    public static function getCodeOptions(): array
    {
        return static::orderBy('jabatan_urutan')->orderBy('jabatan_nama')->get()
            ->mapWithKeys(fn ($j) => [$j->jabatan_id => $j->jabatan_kode.' - '.$j->jabatan_nama])->all();
    }
}
