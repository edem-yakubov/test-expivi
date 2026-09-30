<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Feature\Http;

use cebe\openapi\Reader;
use Tests\TestCase;

final class ApiDocumentationTest extends TestCase
{
    public function test_the_openapi_document_is_valid(): void
    {
        $document = Reader::readFromYamlFile(base_path('docs/openapi.yaml'));

        $this->assertTrue($document->validate(), implode("\n", $document->getErrors()));
    }

    public function test_the_docs_page_renders_the_openapi_document(): void
    {
        $this->get('/docs')
            ->assertOk()
            ->assertSee('swagger-ui', escape: false)
            ->assertSee(route('docs.openapi'), escape: false);

        $this->get('/docs/openapi.yaml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/yaml');
    }
}
