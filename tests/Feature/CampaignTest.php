<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function administrator(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', 'administrator')->firstOrFail());

        return $user;
    }

    private function stored(): array
    {
        return json_decode(DB::table('application_settings')->where('key', 'campaigns')->value('value'), true);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'nome' => 'Campanha de Recolha de Monstros',
            'inicio' => '2026-11-01', 'fim' => '2026-11-28',
            'entradas' => json_encode([
                ['data' => '2026-11-14', 'freguesia' => 'São Martinho', 'contacto' => '291 700 580'],
                ['data' => '2026-11-07', 'freguesia' => 'Monte', 'contacto' => '291 782 555'],
                ['data' => '', 'freguesia' => '', 'contacto' => ''],
            ]),
            'imagem' => UploadedFile::fake()->image('cartaz.jpg', 600, 820),
            ...$overrides,
        ];
    }

    public function test_a_published_campaign_reaches_every_user(): void
    {
        Storage::fake('local');
        $this->actingAs($this->administrator());
        $revision = $this->getJson('/api/app/revision')->json('revision');

        $created = $this->post('/api/app/campaigns', $this->payload(), ['Accept' => 'application/json'])->assertCreated()->json('data.0');
        $this->assertSame(['2026-11-07', '2026-11-14'], array_column($created['entradas'], 'data'));
        $this->assertTrue($created['imagem']);
        Storage::disk('local')->assertExists($this->stored()[0]['image_path']);
        $this->assertGreaterThan($revision, $this->getJson('/api/app/revision')->json('revision'));

        $this->actingAs(User::factory()->create());
        $this->getJson('/api/app/bootstrap')->assertOk()->assertJsonPath('campanhas.0.nome', 'Campanha de Recolha de Monstros')->assertJsonPath('campanhas.0.entradas.0.freguesia', 'Monte');
        $this->get('/api/app/campaigns/'.$created['id'].'/image')->assertOk();
    }

    public function test_every_user_opens_the_campaigns_page_and_manages_campaigns(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());

        $this->get('/campanhas')->assertOk()->assertViewHas('appPage', fn (array $page): bool => $page['view'] === 'campanhas');
        $created = $this->post('/api/app/campaigns', $this->payload(), ['Accept' => 'application/json'])->assertCreated()->json('data.0');
        $this->post('/api/app/campaigns/'.$created['id'], ['nome' => 'Monstros', 'inicio' => '2026-11-01', 'fim' => '2026-11-28', 'entradas' => '[]', 'versao' => 1], ['Accept' => 'application/json'])->assertOk();
        $this->deleteJson('/api/app/campaigns/'.$created['id'])->assertOk()->assertJsonCount(0, 'data');
        $this->get('/configuracao')->assertForbidden();
    }

    public function test_campaigns_are_validated_updated_and_removed_with_their_poster(): void
    {
        Storage::fake('local');
        $this->actingAs($this->administrator());
        $this->post('/api/app/campaigns', $this->payload(['fim' => '2026-10-01']), ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('fim');
        $this->post('/api/app/campaigns', $this->payload(['entradas' => json_encode([['data' => '2026-11-07', 'freguesia' => '']])]), ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('entradas');

        $campaign = $this->post('/api/app/campaigns', $this->payload(), ['Accept' => 'application/json'])->assertCreated()->json('data.0');
        $oldPath = $this->stored()[0]['image_path'];
        $this->post('/api/app/campaigns/'.$campaign['id'], ['nome' => 'Monstros 2026', 'inicio' => '2026-11-01', 'fim' => '2026-11-30', 'entradas' => '[]', 'versao' => 99], ['Accept' => 'application/json'])->assertConflict();
        $this->post('/api/app/campaigns/'.$campaign['id'], ['nome' => 'Monstros 2026', 'inicio' => '2026-11-01', 'fim' => '2026-11-30', 'entradas' => '[]', 'versao' => 1, 'imagem' => UploadedFile::fake()->image('novo.png')], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.0.nome', 'Monstros 2026')->assertJsonPath('data.0._version', 2);
        Storage::disk('local')->assertMissing($oldPath);

        $newPath = $this->stored()[0]['image_path'];
        $this->deleteJson('/api/app/campaigns/'.$campaign['id'])->assertOk()->assertJsonCount(0, 'data');
        Storage::disk('local')->assertMissing($newPath);
    }
}
