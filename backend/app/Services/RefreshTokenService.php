<?php

namespace App\Services;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class RefreshTokenService
{
    private const TTL_DAYS = 14;

    public function issue(User $user): string
    {
        $plainToken = Str::random(64);

        $user->refreshTokens()->create([
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => Carbon::now()->addDays(self::TTL_DAYS),
        ]);

        return $plainToken;
    }

    public function resolve(string $plainToken): ?RefreshToken
    {
        $refreshToken = RefreshToken::where('token_hash', hash('sha256', $plainToken))->first();

        if (! $refreshToken || ! $refreshToken->isValid()) {
            return null;
        }

        return $refreshToken;
    }

    public function rotate(RefreshToken $refreshToken): string
    {
        $refreshToken->update(['revoked_at' => Carbon::now()]);

        return $this->issue($refreshToken->user);
    }

    public function revoke(RefreshToken $refreshToken): void
    {
        $refreshToken->update(['revoked_at' => Carbon::now()]);
    }

    public function revokeAllForUser(User $user): void
    {
        $user->refreshTokens()->whereNull('revoked_at')->update(['revoked_at' => Carbon::now()]);
    }
}
