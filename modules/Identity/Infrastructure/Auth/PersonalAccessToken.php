<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Auth;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Sanctum token with a UUID v7 primary key instead of an auto-increment id.
 *
 * Not final on purpose: Sanctum::actingAs() in tests mocks the configured token model class.
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    use HasUuids;
}
