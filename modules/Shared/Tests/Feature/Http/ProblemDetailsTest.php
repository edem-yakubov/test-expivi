<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Feature\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Route;
use Modules\Shared\Tests\Fixtures\NotWidgetOwner;
use Modules\Shared\Tests\Fixtures\ProbeData;
use Modules\Shared\Tests\Fixtures\WidgetKeyRejected;
use Modules\Shared\Tests\Fixtures\WidgetLocked;
use Modules\Shared\Tests\Fixtures\WidgetNotFound;
use Modules\Shared\Tests\Fixtures\WidgetTooLarge;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

final class ProblemDetailsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The probe routes exist only in this test, so they are not part of the documented API
        $this->withoutApiContractValidation();

        Route::middleware('api')
            ->prefix('api/v1/probe')
            ->group(function (): void {
                Route::get('not-found', fn () => throw new WidgetNotFound('Widget 42 does not exist.'));
                Route::get(
                    'access-denied',
                    fn () => throw new NotWidgetOwner('Only the owner can change this widget.')
                );
                Route::get('conflict', fn () => throw new WidgetLocked('The widget is locked.'));
                Route::get('rejected', fn () => throw new WidgetKeyRejected('The widget key is wrong.'));
                Route::get('invariant', fn () => throw new WidgetTooLarge('A widget has at most 10 parts.'));
                Route::get(
                    'invariant-field',
                    fn () => throw WidgetTooLarge::forField('parts', 'A widget has at most 10 parts.')
                );
                Route::get('unauthenticated', fn () => throw new AuthenticationException);
                Route::get('server-error', fn () => throw new RuntimeException('secret internal detail'));
                Route::post('validation', fn (ProbeData $data) => $data);
            });
    }

    /**
     * @return array<string, array{string, int, string, string, string}>
     */
    public static function domainErrors(): array
    {
        return [
            'not found' => [
                'not-found',
                404,
                '/problems/widget-not-found',
                'Widget not found',
                'Widget 42 does not exist.',
            ],
            'access denied' => [
                'access-denied',
                403,
                '/problems/not-widget-owner',
                'Not widget owner',
                'Only the owner can change this widget.',
            ],
            'conflict' => ['conflict', 409, '/problems/widget-locked', 'Widget locked', 'The widget is locked.'],
            'authentication failed' => [
                'rejected',
                401,
                '/problems/widget-key-rejected',
                'Widget key rejected',
                'The widget key is wrong.',
            ],
            'invariant violation' => [
                'invariant',
                422,
                '/problems/widget-too-large',
                'Widget too large',
                'A widget has at most 10 parts.',
            ],
        ];
    }

    #[DataProvider('domainErrors')]
    public function test_domain_errors_become_problem_details_with_a_status_per_category(
        string $path, int $status, string $type, string $title, string $detail,
    ): void {
        $this->getJson("/api/v1/probe/{$path}")
            ->assertStatus($status)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson(['type' => $type, 'title' => $title, 'status' => $status, 'detail' => $detail]);
    }

    public function test_invariant_violations_for_a_field_carry_the_message_like_a_validation_error(): void
    {
        $this->getJson('/api/v1/probe/invariant-field')
            ->assertStatus(422)
            ->assertExactJson([
                'type' => '/problems/widget-too-large',
                'title' => 'Widget too large',
                'status' => 422,
                'detail' => 'A widget has at most 10 parts.',
                'errors' => ['parts' => ['A widget has at most 10 parts.']],
            ]);
    }

    public function test_validation_errors_keep_the_field_messages(): void
    {
        $this->postJson('/api/v1/probe/validation', ['text' => 'far more than ten characters'])
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', '/problems/validation-failed')
            ->assertJsonPath('title', 'Validation failed')
            ->assertJsonPath('status', 422)
            ->assertJsonValidationErrors(['text']);
    }

    public function test_valid_input_reaches_the_route(): void
    {
        // laravel-data answers 201 Created when a POST returns a Data object
        $this->postJson('/api/v1/probe/validation', ['text' => 'short'])
            ->assertCreated()
            ->assertExactJson(['data' => ['text' => 'short']]);
    }

    public function test_unknown_api_routes_are_a_404_problem(): void
    {
        $this->getJson('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => 'about:blank',
                'title' => 'Not Found',
                'status' => 404,
                'detail' => 'The requested resource was not found.',
            ]);
    }

    public function test_missing_authentication_is_a_401_problem(): void
    {
        $this->getJson('/api/v1/probe/unauthenticated')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('title', 'Unauthorized');
    }

    public function test_unexpected_errors_do_not_leak_internals_outside_debug_mode(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/api/v1/probe/server-error')
            ->assertStatus(500)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('title', 'Internal Server Error');

        $this->assertStringNotContainsString('secret internal detail', (string) $response->getContent());
    }

    public function test_non_api_requests_keep_the_default_error_pages(): void
    {
        $this->get('/does-not-exist', ['Accept' => 'text/html'])
            ->assertNotFound()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }
}
