<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AtendGuiaPageTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = 'Assuntos_Tratamento_dados.json';

    protected function setUp(): void
    {
        parent::setUp();
        File::deleteDirectory(storage_path('app/private/atend-guia'));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/private/atend-guia'));
        parent::tearDown();
    }

    private function user(string $username): User
    {
        return User::factory()->create(['username' => $username, 'name' => ucfirst($username), 'active' => true]);
    }

    private function payload(string $title, array $tel, array $info = []): string
    {
        return json_encode(['app' => 'Tratamento dos Assuntos', 'rev' => 1, 'writer' => 'w-1', 'log' => ['w-1'], 'at' => 1, 'data' => ['meta' => ['title' => $title], 'channels' => ['email' => ['topics' => []]], 'lib' => ['tel' => $tel, 'modelos' => []], 'info' => $info]]);
    }

    private function put(User $user, string $path, string $body)
    {
        return $this->actingAs($user)->call('PUT', '/atend-guia/fs/file?path='.urlencode($path), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], $body);
    }

    public function test_the_page_and_its_data_require_a_session(): void
    {
        $this->get('/atend-guia')->assertRedirect('/atend-guia/login');
        $this->get('/atend-guia/login')->assertOk()->assertSee('ATEND.guia')->assertSee('name="destino" value="atend-guia"', false);
        $this->getJson('/atend-guia/fs')->assertUnauthorized();
        $this->getJson('/atend-guia/perfis')->assertUnauthorized();
        $this->get('/')->assertOk()->assertSee('href="'.route('atend.guia').'"', false);
    }

    public function test_administrators_edit_everything_and_users_only_the_phone_list_and_information(): void
    {
        $admin = $this->user('iosofe');
        $user = $this->user('canuso');
        $this->actingAs($admin)->get('/atend-guia')->assertOk()->assertSee('window.AG_SERVIDOR', false)->assertSee('"admin":true', false);
        $this->actingAs($user)->get('/atend-guia')->assertOk()->assertSee('"admin":false', false);

        $this->put($user, self::DATA, $this->payload('Título', []))->assertForbidden();
        $this->put($admin, self::DATA, $this->payload('ATEND.guia', [['id' => 'c1', 'nome' => 'Serviço A']]))->assertOk();

        /* o utilizador altera a lista telefónica, as informações e (indevidamente) o título: só as duas primeiras ficam */
        $this->put($user, self::DATA, $this->payload('Título alterado', [['id' => 'c1', 'nome' => 'Serviço A'], ['id' => 'c2', 'nome' => 'Serviço B']], ['t1' => ['items' => [['id' => 'i1', 't' => 'Horário']]]]))->assertOk();
        $saved = json_decode(File::get(storage_path('app/private/atend-guia/'.self::DATA)), true);
        $this->assertSame('ATEND.guia', $saved['data']['meta']['title']);
        $this->assertCount(2, $saved['data']['lib']['tel']);
        $this->assertSame('Horário', $saved['data']['info']['t1']['items'][0]['t']);

        $this->put($user, 'anexos/anexo-1', 'pdf')->assertOk();
        $this->put($user, 'outra/coisa.json', '{}')->assertForbidden();
        $this->actingAs($user)->deleteJson('/atend-guia/fs?path=anexos/anexo-1')->assertForbidden();
        $this->put($admin, 'ATEND.guia.html', '<html>')->assertOk()->assertJsonPath('ignorado', true);
        $this->actingAs($user)->getJson('/atend-guia/fs/file?path=perfis.json')->assertForbidden();
    }

    public function test_administrators_manage_who_is_administrator(): void
    {
        $admin = $this->user('iosofe');
        $user = $this->user('canuso');

        $this->actingAs($user)->getJson('/atend-guia/perfis')->assertForbidden();
        $this->actingAs($admin)->getJson('/atend-guia/perfis')->assertOk()->assertJsonFragment(['utilizador' => 'canuso', 'admin' => false])->assertJsonFragment(['utilizador' => 'iosofe', 'admin' => true]);
        $this->actingAs($admin)->putJson('/atend-guia/perfis', ['admins' => []])->assertUnprocessable();
        $this->actingAs($admin)->putJson('/atend-guia/perfis', ['admins' => ['iosofe', 'canuso', 'inexistente']])->assertOk()->assertJsonPath('admins', ['iosofe', 'canuso']);
        $this->actingAs($user)->getJson('/atend-guia/perfis')->assertOk();
        $this->actingAs($user)->putJson('/atend-guia/perfis', ['admins' => ['canuso']])->assertOk()->assertJsonPath('eu', true);
        $this->actingAs($admin)->get('/atend-guia')->assertSee('"admin":false', false);
    }
}
