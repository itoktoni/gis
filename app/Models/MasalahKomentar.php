<?php

namespace App\Models;

class MasalahKomentar extends BaseModel
{
    protected $table = 'masalah_komentar';

    protected $fillable = [
        'masalah_id',
        'user_id',
        'isi',
        'file',
        'link',
    ];

    public static function field_name(): string
    {
        return 'isi';
    }

    public function rules(): array
    {
        return [
            'masalah_id' => 'required|exists:masalah,masalah_id',
            'isi' => 'required|string',
            'file' => 'nullable|string|max:255',
            'link' => 'nullable|string',
        ];
    }

    public function hasUser()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function getFileUrlAttribute(): string
    {
        return fileUrl($this->file);
    }

    public function linkList(): array
    {
        $v = $this->link;
        if (empty($v)) return [];
        if (is_array($v)) return array_values(array_filter($v));
        $d = json_decode($v, true);
        if (is_array($d)) return array_values(array_filter($d));

        return [$v];
    }
}
