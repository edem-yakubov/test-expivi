<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Shared\Domain\Exception\AccessDenied;
use Modules\Shared\Domain\Exception\AuthenticationFailed;
use Modules\Shared\Domain\Exception\Conflict;
use Modules\Shared\Domain\Exception\DomainException;
use Modules\Shared\Domain\Exception\InvariantViolation;
use Modules\Shared\Domain\Exception\NotFound;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders API errors as RFC 9457 problem details (application/problem+json).
 *
 * Domain errors get a specific type derived from their error code ("/problems/post-not-found"); the category
 * decides the status. Framework errors use "about:blank" with the standard reason phrase. Validation errors, and
 * invariant violations raised for a specific field, carry their field messages under "errors". Unexpected errors
 * never leak internals outside debug mode.
 */
final readonly class ProblemDetailsRenderer
{
    public const CONTENT_TYPE = 'application/problem+json';

    public function __construct(private Repository $config) {}

    public function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        return match (true) {
            $exception instanceof DomainException => $this->fromDomainException($exception),
            $exception instanceof ValidationException => $this->problem(
                $exception->status,
                '/problems/validation-failed',
                'Validation failed',
                $exception->getMessage(),
                ['errors' => $exception->errors()],
            ),
            $exception instanceof AuthenticationException => $this->problem(
                Response::HTTP_UNAUTHORIZED,
                'about:blank',
                $this->reasonPhrase(Response::HTTP_UNAUTHORIZED),
                'Authentication is required to access this resource.',
            ),
            $exception instanceof HttpExceptionInterface => $this->fromHttpException($exception),
            default => $this->config->get('app.debug') === true
                ? null
                : $this->problem(
                    Response::HTTP_INTERNAL_SERVER_ERROR,
                    'about:blank',
                    $this->reasonPhrase(Response::HTTP_INTERNAL_SERVER_ERROR),
                    'Something went wrong on our side. Please try again later.',
                ),
        };
    }

    private function fromDomainException(DomainException $exception): JsonResponse
    {
        $status = match (true) {
            $exception instanceof NotFound => Response::HTTP_NOT_FOUND,
            $exception instanceof AuthenticationFailed => Response::HTTP_UNAUTHORIZED,
            $exception instanceof AccessDenied => Response::HTTP_FORBIDDEN,
            $exception instanceof Conflict => Response::HTTP_CONFLICT,
            default => Response::HTTP_UNPROCESSABLE_ENTITY,
        };

        $code = $exception->errorCode();
        $field = $exception instanceof InvariantViolation ? $exception->field() : null;

        return $this->problem(
            $status,
            '/problems/'.$code,
            ucfirst(str_replace('-', ' ', $code)),
            $exception->getMessage(),
            $field === null ? [] : ['errors' => [$field => [$exception->getMessage()]]],
        );
    }

    private function fromHttpException(HttpExceptionInterface $exception): JsonResponse
    {
        $status = $exception->getStatusCode();

        $detail = match ($status) {
            Response::HTTP_NOT_FOUND => 'The requested resource was not found.',
            Response::HTTP_TOO_MANY_REQUESTS => 'Too many requests. Please slow down and retry later.',
            default => $exception->getMessage() !== '' ? $exception->getMessage() : $this->reasonPhrase($status),
        };

        return $this->problem(
            $status,
            'about:blank',
            $this->reasonPhrase($status),
            $detail,
            headers: $exception->getHeaders()
        );
    }

    /**
     * @param  array<string, mixed>  $extensions
     * @param  array<string, mixed>  $headers
     */
    private function problem(
        int $status,
        string $type,
        string $title,
        string $detail,
        array $extensions = [],
        array $headers = []
    ): JsonResponse {
        return new JsonResponse(
            ['type' => $type, 'title' => $title, 'status' => $status, 'detail' => $detail, ...$extensions],
            $status,
            [...$headers, 'Content-Type' => self::CONTENT_TYPE],
        );
    }

    private function reasonPhrase(int $status): string
    {
        return Response::$statusTexts[$status] ?? 'Error';
    }
}
