<?php

namespace App\Models;

class KebunSummary extends BaseModel
{
    protected $table = 'kebun_summary';

    protected $fillable = [
        'kebun_id',
        'summary',
        'meta',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public static function field_name(): string
    {
        return 'summary';
    }

    public function rules(): array
    {
        return [
            'kebun_id' => 'required|exists:kebun,kebun_id',
            'summary' => 'required|string',
        ];
    }

    public function hasKebun()
    {
        return $this->belongsTo(Kebun::class, 'kebun_id', 'kebun_id');
    }
}
