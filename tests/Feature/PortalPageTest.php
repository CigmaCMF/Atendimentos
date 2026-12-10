<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_lists_the_three_areas_without_login(): void
    {
        $this->get('/')->assertOk()->assertViewIs('portal')
            ->assertSee('href="'.route('management.create').'"', false)
            ->assertSee('href="'.route('audiencias').'"', false)
            ->assertSee('href="'.route('guiao.cidadao').'"', false)
            ->assertSee('href="'.route('atend.guia').'"', false);
        $this->assertSame('/remocao-pedido', route('management.create', [], false));
    }

    public function test_removals_area_requires_login_and_login_returns_to_it(): void
    {
        $this->get('/remocao-pedido')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/remocao-pedido');
    }

    public function test_old_addresses_redirect_to_the_new_prefix_keeping_the_query(): void
    {
        $this->get('/agenda?modo=lista&q=sofa')->assertStatus(301)->assertRedirect('/remocao-pedido/agenda?modo=lista&q=sofa');
        $this->get('/registos/abc-1')->assertStatus(301)->assertRedirect('/remocao-pedido/registos/abc-1');
        $this->get('/configuracao')->assertStatus(301)->assertRedirect('/remocao-pedido/configuracao');
    }
}
