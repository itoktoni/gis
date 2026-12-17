<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Abbasudo\Purity\Traits\Filterable;
use Abbasudo\Purity\Traits\Sortable;
use App\Concerns\DefaultEntity;
use App\Concerns\OptionTrait;
use App\Notifications\ResetPasswordNotification;
use App\Properties\UserEntity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @mixin IdeHelperUser
 */
#[Fillable(['name', 'email', 'nik', 'tanggal_lahir', 'tanggal_masuk', 'status_karyawan', 'kontrak_mulai', 'kontrak_selesai', 'password', 'role', 'jabatan', 'user_id_jabatan', 'user_id_distrik', 'user_id_kebun', 'phone', 'avatar', 'verified_at', 'checkin_secret', 'user_uang_harian', 'user_uang_makan', 'user_uang_penginapan'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'checkin_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use DefaultEntity, Filterable, HasApiTokens, HasFactory, Notifiable, OptionTrait, Sortable, TwoFactorAuthenticatable, UserEntity;

    protected $table = 'users';

    protected $keyType = 'int';

    protected $primaryKey = 'id';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verified_at' => 'datetime',
            'password' => 'hashed',
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'kontrak_mulai' => 'date',
            'kontrak_selesai' => 'date',
        ];
    }

    /**
     * Columns available for filtering.
     */
    public static $filterColumns = [
        'name' => 'Name',
        'email' => 'Email',
        'nik' => 'NIK',
        'phone' => 'Phone',
        'role' => 'Role',
        'jabatan' => 'Jabatan',
        'user_id_distrik' => 'Distrik',
        'user_id_kebun' => 'Kebun',
        'status_karyawan' => 'Status',
    ];

    public static $sortColumns = [
        'name',
        'email',
        'nik',
        'jabatan',
        'phone',
        'role',
        'status_karyawan',
        'tanggal_masuk',
    ];

    /**
     * Validation rules.
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string',
            'email' => 'required|string',
            'nik' => 'nullable|string|max:20',
            'tanggal_lahir' => 'nullable|date|before:today',
            'tanggal_masuk' => 'nullable|date',
            'status_karyawan' => 'nullable|string|max:20',
            'kontrak_mulai' => 'nullable|date',
            'kontrak_selesai' => 'nullable|date|after_or_equal:kontrak_mulai',
            'role' => 'string',
            'jabatan' => 'nullable|string|max:100',
            'user_id_jabatan' => 'nullable|exists:jabatan,jabatan_id',
            'user_id_distrik' => 'nullable|exists:distrik,distrik_id',
            'user_id_kebun' => 'nullable|exists:kebun,kebun_id',
            'phone' => 'nullable|string|max:20',
            'user_uang_harian' => 'nullable|integer|min:0',
            'user_uang_makan' => 'nullable|integer|min:0',
            'user_uang_penginapan' => 'nullable|integer|min:0',
            'password' => 'string',
            'avatar' => 'nullable|string|max:255',
        ];
    }

    public static function field_name(): string
    {
        return 'name';
    }

    /**
     * Get the user's avatar public URL. Empty string if none.
     */
    public function getAvatarUrlAttribute(): string
    {
        return fileUrl($this->avatar);
    }

    public function isDeveloper(): bool
    {
        return $this->role === 'developer';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    public function isEditor(): bool
    {
        return $this->role === 'editor';
    }

    /**
     * Kunci RSA aktif untuk tanda tangan digital / check-in.
     */
    public function activeCryptoKey()
    {
        return $this->hasOne(CryptoKey::class, 'user_id', 'id')->where('is_active', true);
    }

    public function hasCheckins()
    {
        return $this->hasMany(Checkin::class, 'user_id', 'id');
    }

    /** Posisi struktural user di bagan organisasi. */
    public function hasJabatan()
    {
        return $this->belongsTo(Jabatan::class, 'user_id_jabatan', 'jabatan_id');
    }

    /** Distrik & kebun default user (fallback HP saat dropdown kosong). */
    public function hasDistrik()
    {
        return $this->belongsTo(Distrik::class, 'user_id_distrik', 'distrik_id');
    }

    public function hasKebun()
    {
        return $this->belongsTo(Kebun::class, 'user_id_kebun', 'kebun_id');
    }

    /** Usia dalam tahun (null bila tanggal lahir kosong). */
    public function getUsiaAttribute(): ?int
    {
        return $this->tanggal_lahir ? $this->tanggal_lahir->diffInYears(now()) : null;
    }

    /** Masa kerja sebagai teks "X thn Y bln" (null bila tanggal masuk kosong). */
    public function getMasaKerjaAttribute(): ?string
    {
        if (! $this->tanggal_masuk) {
            return null;
        }
        $diff = $this->tanggal_masuk->diff(now());

        return $diff->y.' thn '.$diff->m.' bln';
    }

    /** Sisa hari kontrak (negatif = sudah lewat). Null bila bukan karyawan kontrak. */
    public function getKontrakSisaHariAttribute(): ?int
    {
        if (($this->status_karyawan ?? null) !== 'kontrak' || ! $this->kontrak_selesai) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->kontrak_selesai->startOfDay(), false);
    }

    /**
     * Kebun yang boleh diakses user (many-to-many via kebun_user).
     * Kosong = tidak dibatasi (akses semua kebun).
     */
    public function hasKebunList()
    {
        return $this->belongsToMany(Kebun::class, 'kebun_user', 'user_id', 'kebun_id')->withTimestamps();
    }

    /**
     * Daftar kebun_id yang boleh diakses, atau null bila tidak dibatasi.
     */
    public function allowedKebunIds(): ?array
    {
        $ids = $this->hasKebunList()->pluck('kebun.kebun_id')->all();

        return $ids === [] ? null : array_map('intval', $ids);
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }
}
