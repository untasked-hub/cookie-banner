<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'api_token_hash',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'api_token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function cookieSites(): HasMany
    {
        return $this->hasMany(CookieSite::class);
    }

    /**
     * Issue a fresh API token, invalidating any previous one.
     *
     * The plaintext token is returned exactly once; only its hash is persisted.
     */
    public function issueApiToken(): string
    {
        $plain = 'cb_live_'.Str::random(40);

        $this->forceFill(['api_token_hash' => self::hashApiToken($plain)])->save();

        return $plain;
    }

    public static function hashApiToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByApiToken(string $token): ?self
    {
        if ($token === '') {
            return null;
        }

        return static::query()
            ->where('api_token_hash', self::hashApiToken($token))
            ->first();
    }
}
