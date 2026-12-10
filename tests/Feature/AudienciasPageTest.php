<?php

namespace Tests\Feature;

use Tests\TestCase;

class AudienciasPageTest extends TestCase
{
    public function test_the_audiences_page_and_its_data_folder_require_a_session(): void
    {
        $this->get('/audiencias')->assertRedirect('/audiencias/login');
        $this->get('/audiencias/login')->assertOk()->assertSee('Audiências e Reunião Pública')->assertSee('name="destino" value="audiencias"', false);
        $this->getJson('/audiencias/fs')->assertUnauthorized();
        $this->putJson('/audiencias/fs/file?path=cigma_audiencias_dados.json', [])->assertStatus(401);
    }
}
