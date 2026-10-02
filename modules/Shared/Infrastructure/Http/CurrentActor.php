<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Modules\Shared\Domain\Model\UserId;

/**
 * The authenticated user of the current request, as a domain identity. Controllers pass it to handlers, so the
 * application layer never touches Laravel's auth.
 */
final readonly class CurrentActor
{
    public function __construct(private AuthFactory $auth) {}

    /**
     * @throws AuthenticationException when the request is not authenticated
     */
    public function id(): UserId
    {
        $identifier = $this->auth->guard()
            ->id();

        if (! is_string($identifier)) {
            throw new AuthenticationException;
        }

        return UserId::fromString($identifier);
    }
}
