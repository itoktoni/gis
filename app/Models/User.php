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
#[Fillable(['name', 'email', 'password', 'role', 'jabatan', 'phone', 'avatar', 'verified_at', 'checkin_secret', 'user_uang_harian', 'user_uang_makan', 'user_uang_penginapan'])]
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
        ];
    }

    /**
     * Columns available for filtering.
     */
    public static $filterColumns = [
        'name' => 'Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'role' => 'Role',
        'jabatan' => 'Jabatan',
    ];

    public static $sortColumns = [
        'name',
        'email',
        'jabatan',
        'phone',
        'role',
    ];

    /**
     * Validation rules.
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string',
            'email' => 'required|string',
            'role' => 'string',
            'jabatan' => 'nullable|string|max:100',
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
