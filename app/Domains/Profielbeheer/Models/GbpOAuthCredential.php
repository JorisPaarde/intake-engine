<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Agency-level Google Business Profile OAuth tokens (encrypted at rest).
 *
 * @property int $id
 * @property string $label
 * @property string|null $google_account_email
 * @property string|null $access_token
 * @property string|null $refresh_token
 * @property Carbon|null $access_token_expires_at
 * @property string|null $scopes
 * @property Carbon|null $connected_at
 */
class GbpOAuthCredential extends Model
{
    protected $table = 'profielbeheer_gbp_oauth_credentials';

    public const AGENCY_LABEL = 'agency';

    protected $fillable = [
        'label',
        'google_account_email',
        'access_token',
        'refresh_token',
        'access_token_expires_at',
        'scopes',
        'connected_at',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'access_token_expires_at' => 'datetime',
            'connected_at' => 'datetime',
        ];
    }

    /**
     * Never dump tokens into arrays/logs.
     *
     * @var list<string>
     */
    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    public static function agency(): ?self
    {
        return self::query()->where('label', self::AGENCY_LABEL)->first();
    }

    public function hasRefreshToken(): bool
    {
        return is_string($this->refresh_token) && trim($this->refresh_token) !== '';
    }

    public function accessTokenValid(?Carbon $now = null): bool
    {
        $token = is_string($this->access_token) ? trim($this->access_token) : '';
        if ($token === '' || $this->access_token_expires_at === null) {
            return false;
        }

        $now ??= now();

        // Refresh a minute early to avoid edge expiry.
        return $this->access_token_expires_at->greaterThan($now->copy()->addMinute());
    }
}
