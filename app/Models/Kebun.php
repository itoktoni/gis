<?php

namespace App\Models;

class Kebun extends BaseModel
{
    protected $table = 'kebun';

    protected $primaryKey = 'kebun_id';

    protected $fillable = [
        'kebun_nama',
        'kebun_id_pt',
        'kebun_id_distrik',
        'kebun_luas_ha',
        'kebun_sukarela',
        'kebun_sepihak',
        'kebun_luas_sitaan_satgas_pkh',
        'kebun_inti',
        'kebun_plasma',
        'kebun_masyarakat',
        'kebun_areal_tanam',
        'kebun_area_hutan',
        'kebun_lahan_terbuka_belukar',
        'kebun_emplasemen',
        'kebun_areal_non_tanam',
        'kebun_total_areal',
        'kebun_luas_dikelola',
        'kebun_keterangan',
        'kebun_target_produksi_kg',
        'kebun_rkap_kg',
        'kebun_jumlah_pohon',
        'kebun_status',
        'kebun_kelola',
        'kebun_kabupaten',
        'kebun_lat',
        'kebun_lng',
        'kebun_polygon',
    ];

    public static $filterColumns = [
        'kebun_nama' => 'Nama',
        'kebun_id_pt' => 'PT / Grup',
        'kebun_id_distrik' => 'Distrik',
        'kebun_status' => 'Status',
    ];

    public static $sortColumns = [
        'kebun_nama',
        'kebun_id_pt',
        'kebun_id_distrik',
        'kebun_luas_ha',
        'kebun_sukarela',
        'kebun_sepihak',
        'kebun_luas_sitaan_satgas_pkh',
        'kebun_inti',
        'kebun_plasma',
        'kebun_masyarakat',
        'kebun_areal_tanam',
        'kebun_area_hutan',
        'kebun_lahan_terbuka_belukar',
        'kebun_emplasemen',
        'kebun_areal_non_tanam',
        'kebun_total_areal',
        'kebun_luas_dikelola',
        'kebun_target_produksi_kg',
        'kebun_rkap_kg',
        'kebun_jumlah_pohon',
        'kebun_status',
    ];

    protected function casts(): array
    {
        return [
            'kebun_luas_ha' => 'float',
            'kebun_sukarela' => 'float',
            'kebun_sepihak' => 'float',
            'kebun_luas_sitaan_satgas_pkh' => 'float',
            'kebun_inti' => 'float',
            'kebun_plasma' => 'float',
            'kebun_masyarakat' => 'float',
            'kebun_areal_tanam' => 'float',
            'kebun_area_hutan' => 'float',
            'kebun_lahan_terbuka_belukar' => 'float',
            'kebun_emplasemen' => 'float',
            'kebun_areal_non_tanam' => 'float',
            'kebun_total_areal' => 'float',
            'kebun_luas_dikelola' => 'float',
            'kebun_target_produksi_kg' => 'float',
            'kebun_rkap_kg' => 'float',
            'kebun_jumlah_pohon' => 'integer',
            'kebun_lat' => 'float',
            'kebun_lng' => 'float',
        ];
    }

    public static function field_name(): string
    {
        return 'kebun_nama';
    }

    public function hasObjek()
    {
        return $this->hasMany(Objek::class, 'objek_id_kebun', 'kebun_id');
    }

    public function hasPt()
    {
        return $this->belongsTo(Pt::class, 'kebun_id_pt', 'pt_id');
    }

    public function hasDistrik()
    {
        return $this->belongsTo(Distrik::class, 'kebun_id_distrik', 'distrik_id');
    }

    public function hasLhp()
    {
        return $this->hasMany(Lhp::class, 'lhp_id_kebun', 'kebun_id');
    }

    public function hasBlok()
    {
        return $this->hasMany(Blok::class, 'blok_id_kebun', 'kebun_id');
    }

    public function hasVoucher()
    {
        return $this->hasMany(Voucher::class, 'voucher_id_kebun', 'kebun_id');
    }

    public function hasMasalah()
    {
        return $this->hasMany(Masalah::class, 'masalah_id_kebun', 'kebun_id');
    }

    public function rules(): array
    {
        return [
            'kebun_nama' => 'required|string|max:255',
            'kebun_id_pt' => 'nullable|exists:pt,pt_id',
            'kebun_id_distrik' => 'nullable|exists:distrik,distrik_id',
            'kebun_kelola' => 'nullable|string|max:20',
            'kebun_kabupaten' => 'nullable|string|max:50',
            'kebun_luas_ha' => 'nullable|numeric|min:0',
            'kebun_sukarela' => 'nullable|numeric|min:0',
            'kebun_sepihak' => 'nullable|numeric|min:0',
            'kebun_luas_sitaan_satgas_pkh' => 'nullable|numeric|min:0',
            'kebun_inti' => 'nullable|numeric|min:0',
            'kebun_plasma' => 'nullable|numeric|min:0',
            'kebun_masyarakat' => 'nullable|numeric|min:0',
            'kebun_areal_tanam' => 'nullable|numeric|min:0',
            'kebun_area_hutan' => 'nullable|numeric|min:0',
            'kebun_lahan_terbuka_belukar' => 'nullable|numeric|min:0',
            'kebun_emplasemen' => 'nullable|numeric|min:0',
            'kebun_areal_non_tanam' => 'nullable|numeric|min:0',
            'kebun_total_areal' => 'nullable|numeric|min:0',
            'kebun_luas_dikelola' => 'nullable|numeric|min:0',
            'kebun_keterangan' => 'nullable|string|max:500',
            'kebun_target_produksi_kg' => 'nullable|numeric|min:0',
            'kebun_rkap_kg' => 'nullable|numeric|min:0',
            'kebun_jumlah_pohon' => 'nullable|integer|min:0',
            'kebun_status' => 'nullable|string|max:50',
            'kebun_lat' => 'nullable|numeric|between:-90,90',
            'kebun_lng' => 'nullable|numeric|between:-180,180',
            'kebun_polygon' => ['nullable', 'string', 'max:500000', function ($attr, $value, $fail) {
                if (empty($value)) {
                    return;
                }
                $decoded = json_decode($value, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $fail('Polygon harus GeoJSON valid.');

                    return;
                }
                $type = $decoded['type'] ?? '';
                if (! in_array($type, ['Polygon', 'MultiPolygon', 'Feature', 'FeatureCollection'])) {
                    $fail('Polygon harus bertipe Polygon / MultiPolygon / Feature / FeatureCollection.');
                }
            }],
        ];
    }
}
