<?php

namespace Tests\Feature;

use Tests\TestCase;

class GuiaoCidadaoPageTest extends TestCase
{
    public function test_the_citizen_guide_opens_without_signing_in(): void
    {
        $response = $this->get('/guiao-cidadao');

        $response->assertOk();
        $this->assertStringStartsWith('text/html', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Guião de Apoio ao Cidadão', file_get_contents(resource_path('static/guiao-cidadao.html')));
    }

    public function test_saving_the_guide_requires_its_editing_password(): void
    {
        $this->postJson('/api/guiao-cidadao', ['html' => '<!DOCTYPE html>', 'palavra_passe' => 'errada', 'versao' => 'x'])->assertForbidden();
        $this->getJson('/api/guiao-cidadao/versao')->assertOk()->assertJsonStructure(['versao']);
    }
}
