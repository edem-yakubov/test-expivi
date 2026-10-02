<?php

namespace Tests\OpenApi;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Osteel\OpenApi\Testing\Exceptions\ValidationException;
use Osteel\OpenApi\Testing\ValidatorBuilder;
use Osteel\OpenApi\Testing\ValidatorInterface;
use PHPUnit\Framework\Assert;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks API responses against docs/openapi.yaml: status code, content type, headers and body schema.
 */
final class OpenApiContract
{
    private static ?ValidatorInterface $validator = null;

    public static function assertResponseMatches(Request $request, Response $response): void
    {
        $route = $request->route();

        // Not an API call, or no route matched (an unknown URL): there is no documented operation to compare with
        if (! $request->is('api/*') || ! $route instanceof Route) {
            return;
        }

        $path = '/'.$route->uri();

        try {
            self::validator()
                ->validate($response, $path, $request->getMethod());
        } catch (ValidationException $exception) {
            Assert::fail(sprintf(
                "%s %s answered %d, which does not match docs/openapi.yaml:\n%s\n\nResponse body:\n%s",
                $request->getMethod(),
                $path,
                $response->getStatusCode(),
                $exception->getMessage(),
                (string) $response->getContent(),
            ));
        }
    }

    private static function validator(): ValidatorInterface
    {
        return self::$validator ??= ValidatorBuilder::fromYamlFile(base_path('docs/openapi.yaml'))
            ->getValidator();
    }
}
