<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsSubscriptionTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config()->set(['services.sms.url' => 'http://sms-api/api', 'services.sms.app_key' => 'test-key',
            'services.sms.webhook_url' => 'http://int_remocao_pedido/api/webhooks/sms', 'services.sms.webhook_token' => 'test-token']);
    }

    private function admin(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', 'administrator')->firstOrFail());
        $this->actingAs($user);
    }

    private function subscription(array $overrides = []): array
    {
        return array_replace(['id' => 1, 'state_id' => 1, 'type_id' => 1, 'name' => 'Webhook',
            'endpoint' => config('services.sms.webhook_url'), 'authorization_fingerprint' => hash('sha256', 'Bearer test-token')], $overrides);
    }

    public function test_only_active_administrators_can_read_or_activate_subscriptions(): void
    {
        $this->getJson('/api/app/sms/subscription')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson('/api/app/sms/subscription')->assertForbidden();
        $this->getJson('/api/app/sms/subscription')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_missing_and_mismatched_subscriptions_are_inactive_without_exposing_secrets(): void
    {
        $this->admin();
        Http::fakeSequence()->push(['data' => null])->push(['data' => $this->subscription(['endpoint' => 'https://wrong.example.test', 'authorization_fingerprint' => 'wrong', 'state_id' => 2])]);
        $this->getJson('/api/app/sms/subscription')->assertOk()->assertJsonPath('data.active', false)->assertJsonPath('data.subscription', null);
        $response = $this->getJson('/api/app/sms/subscription')->assertOk()->assertJsonPath('data.active', false)->assertJsonCount(3, 'data.issues');
        $this->assertStringNotContainsString('test-token', $response->getContent());
        $this->assertStringNotContainsString('authorization_fingerprint', $response->getContent());
    }

    public function test_activation_uses_server_details_and_confirms_the_registered_subscription(): void
    {
        $this->admin();
        Http::fakeSequence()->push(['data' => $this->subscription()])->push(['data' => $this->subscription()]);
        $this->postJson('/api/app/sms/subscription', ['endpoint' => 'https://untrusted.example.test'])
            ->assertOk()->assertJsonPath('data.active', true);
        Http::assertSent(fn ($request): bool => $request->method() === 'PUT'
            && $request->hasHeader('App-Key', 'test-key') && $request['authorization'] === 'Bearer test-token'
            && $request['endpoint'] === config('services.sms.webhook_url'));
        Http::assertSentCount(2);
    }

    public function test_failed_or_invalid_api_responses_do_not_claim_an_active_subscription(): void
    {
        $this->admin();
        Http::fakeSequence()->push(['message' => 'Error'], 503)->push(['unexpected' => true]);
        $this->getJson('/api/app/sms/subscription')->assertStatus(502)->assertJsonMissingPath('data.active');
        $this->getJson('/api/app/sms/subscription')->assertStatus(502);
    }

    public function test_incomplete_configuration_does_not_send_a_request(): void
    {
        $this->admin();
        config()->set('services.sms.webhook_token', '');
        $this->postJson('/api/app/sms/subscription')->assertStatus(502);
        Http::assertNothingSent();
    }
}
