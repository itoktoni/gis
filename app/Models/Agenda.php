<?php

namespace App\Models;

class Agenda extends BaseModel
{
    protected $table = 'agenda';

    protected $primaryKey = 'agenda_id';

    protected $fillable = [
        'agenda_judul',
        'agenda_deskripsi',
        'agenda_hari',
        'agenda_tanggal',
        'agenda_jam',
        'agenda_tempat',
        'agenda_tag',
        'agenda_icon',
        'agenda_aktif',
        'agenda_urutan',
    ];

    protected function casts(): array
    {
        return [
            'agenda_tanggal' => 'date',
            'agenda_aktif' => 'boolean',
            'agenda_urutan' => 'integer',
        ];
    }

    public static $filterColumns = [
        'agenda_judul' => 'Judul',
        'agenda_hari' => 'Hari',
        'agenda_aktif' => 'Aktif',
    ];

    public static $sortColumns = [
        'agenda_urutan',
        'agenda_tanggal',
        'agenda_judul',
    ];

    public static function field_name(): string
    {
        return 'agenda_judul';
    }

    public function rules(): array
    {
        return [
            'agenda_judul' => 'required|string|max:255',
            'agenda_deskripsi' => 'nullable|string',
            'agenda_hari' => 'nullable|string|max:20',
            'agenda_tanggal' => 'nullable|date',
            'agenda_jam' => 'nullable|string|max:50',
            'agenda_tempat' => 'nullable|string|max:255',
            'agenda_tag' => 'nullable|string|max:100',
            'agenda_icon' => 'nullable|string|max:50',
            'agenda_aktif' => 'nullable|boolean',
            'agenda_urutan' => 'nullable|integer|min:0',
        ];
    }

    public function scopeAktif($q)
    {
        return $q->where('agenda_aktif', true);
    }
}
