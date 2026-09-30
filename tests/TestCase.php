<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Testing\TestResponse;
use Tests\OpenApi\OpenApiContract;

abstract class TestCase extends BaseTestCase
{
    /**
     * Every API response a test receives is checked against docs/openapi.yaml, so the documentation can't drift
     * from the implementation (D11.1). Only tests of test-only routes switch this off.
     */
    private bool $validatesApiContract = true;

    protected function withoutApiContractValidation(): static
    {
        $this->validatesApiContract = false;

        return $this;
    }

    /**
     * @param  Response  $response
     * @param  Request  $request
     * @return TestResponse<Response>
     */
    protected function createTestResponse($response, $request)
    {
        $testResponse = parent::createTestResponse($response, $request);

        if ($this->validatesApiContract) {
            OpenApiContract::assertResponseMatches($request, $testResponse->baseResponse);
        }

        return $testResponse;
    }
}
