<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Feature\Http;

use Tests\TestCase;

final class RootEndpointTest extends TestCase
{
    public function test_the_root_url_describes_the_application(): void
    {
        $this->getJson('/')
            ->assertOk()
            ->assertExactJson(['name' => config('app.name')]);
    }
}
