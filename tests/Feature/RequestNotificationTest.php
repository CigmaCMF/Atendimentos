<?php

namespace Tests\Feature;

use App\Jobs\SendRequestNotification;
use App\Models\Appointment;
use App\Models\NotificationType;
use App\Models\RequestNotification;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Notifications\NotificationStatus;
use App\Services\NotificationStatusService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RequestNotificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config()->set([
            'services.sms.url' => 'http://sms-api/api', 'services.sms.app_id' => 7,
            'services.sms.app_key' => 'synthetic-app-key', 'services.sms.webhook_token' => 'synthetic-callback-token',
        ]);
    }

    private function appointment(): Appointment
    {
        $this->actingAs(User::factory()->create());
        $request = ServiceRequest::factory()->create();
        DB::table('service_days')->insertOrIgnore(['date' => '2026-11-02']);

        return Appointment::query()->create([
            'service_request_id' => $request->id, 'public_id' => (string) Str::uuid(),
            'service_date' => '2026-11-02', 'starts_at' => '08:00:00', 'ends_at' => '09:00:00',
            'type' => 'collection', 'status' => 'confirmed',
        ]);
    }

    private function payload(string $type = 'telefone'): array
    {
        return ['enabled' => true, 'idempotency_key' => (string) Str::uuid(), 'type' => $type,
            'event' => 'confirmed', 'body' => 'CM Funchal - Recolha agendada para 02/11/2026, das 08:00 às 09:00.',
            'appointment_version' => 1, 'request_version' => 1];
    }

    private function endpoint(Appointment $appointment): string
    {
        return '/api/agenda/'.$appointment->public_id.'/notifications';
    }

    private function deliverCallback(int $state, int $id = 77)
    {
        return $this->postJson('/api/webhooks/sms', ['data' => [['id' => $id, 'state_id' => $state, 'schedule' => ['app_id' => 7]]]],
            ['Authorization' => 'Bearer synthetic-callback-token']);
    }

    public function test_guest_and_inactive_users_cannot_read_or_create_notifications(): void
    {
        $this->getJson('/api/agenda/missing/notifications')->assertUnauthorized();
        $this->postJson('/api/pedidos/search')->assertUnauthorized();
        $this->postJson('/api/agenda/missing/notifications', $this->payload())->assertUnauthorized();
        $user = User::factory()->create(['active' => false]);
        $this->actingAs($user)->postJson('/api/pedidos/search')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_preview_hides_email_for_unprivileged_users_and_contains_booking_details(): void
    {
        $appointment = $this->appointment();
        $response = $this->getJson($this->endpoint($appointment).'/preview?event=confirmed')->assertOk();
        $this->assertSame(['telefone', 'sms'], array_column($response->json('data.types'), 'code'));
        $this->assertStringContainsString('02/11/2026', $response->json('data.body'));
        $this->assertStringContainsString('08:00', $response->json('data.body'));
        $this->assertStringContainsString($appointment->serviceRequest->request_number, $response->json('data.body'));
        $this->assertSame('+351910000001', $response->json('data.recipient'));
        $this->assertNotNull(NotificationType::withTrashed()->where('code', 'email')->firstOrFail()->deleted_at);
        $this->assertDatabaseCount('request_notifications', 0);
        Http::assertNothingSent();
    }

    public function test_editing_a_pedido_does_not_implicitly_create_a_notification(): void
    {
        $this->travelTo('2026-10-23 10:00:00');
        $appointment = $this->appointment();
        $this->postJson('/api/agenda/transactions', [
            'request_id' => (string) Str::uuid(), 'session' => 'test', 'operations' => [[
                'id' => $appointment->public_id, 'type' => 'update', 'version' => 1, 'request_version' => 1,
                'data' => ['obs' => 'Notas atualizadas'],
            ]],
        ])->assertOk();
        $this->assertDatabaseCount('request_notifications', 0);
        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    public function test_opt_in_is_required_and_email_is_restricted(): void
    {
        $appointment = $this->appointment();
        $input = $this->payload();
        $input['enabled'] = false;
        $this->postJson($this->endpoint($appointment), $input)->assertUnprocessable()->assertJsonValidationErrors('enabled');
        unset($input['enabled']);
        $this->postJson($this->endpoint($appointment), $input)->assertUnprocessable()->assertJsonValidationErrors('enabled');
        $this->postJson($this->endpoint($appointment), $this->payload('email'))->assertForbidden();
        $this->assertDatabaseCount('request_notifications', 0);
        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    public function test_manual_opt_in_completes_once_with_operator_and_immutable_snapshots(): void
    {
        $this->freezeTime();
        $appointment = $this->appointment();
        $input = $this->payload();
        $first = $this->postJson($this->endpoint($appointment), $input)->assertCreated()
            ->assertJsonPath('data.status', 'notified')->assertJsonPath('data.status_label', 'Notificado');
        $this->postJson($this->endpoint($appointment), $input)->assertCreated()->assertJsonPath('data.id', $first->json('data.id'));
        $this->assertDatabaseCount('request_notifications', 1);
        $notification = RequestNotification::firstOrFail();
        $this->assertSame(auth()->id(), $notification->created_by_user_id);
        $this->assertSame($input['body'], $notification->body);
        $this->assertSame(now()->toDateTimeString(), $notification->completed_at->toDateTimeString());
        $appointment->serviceRequest->update(['phone' => '+351910000099']);
        $this->assertSame('+351910000001', $notification->fresh()->recipient);
        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    public function test_duplicate_keys_and_stale_previews_cannot_create_different_notifications(): void
    {
        $appointment = $this->appointment();
        $input = $this->payload();
        $this->postJson($this->endpoint($appointment), $input)->assertCreated();
        $input['body'] = 'Different message';
        $this->postJson($this->endpoint($appointment), $input)->assertConflict();
        $appointment->update(['row_version' => 2]);
        $this->postJson($this->endpoint($appointment), $this->payload())->assertConflict();
        $this->assertDatabaseCount('request_notifications', 1);
        Http::assertNothingSent();
    }

    public function test_sms_is_durably_queued_and_uses_only_server_credentials_and_selected_recipient(): void
    {
        $appointment = $this->appointment();
        $input = $this->payload('sms') + ['recipient' => '+351910000099'];
        $result = $this->postJson($this->endpoint($appointment), $input)->assertCreated()->assertJsonPath('data.status', 'waiting');
        $this->assertDatabaseCount('jobs', 1);
        Http::fake(['sms-api/api/v2/machines/messages' => Http::response(['id' => 77, 'state_id' => 5])]);
        $job = new SendRequestNotification($result->json('data.id'));
        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);
        $notification = RequestNotification::firstOrFail();
        $this->assertSame(77, $notification->sms_message_id);
        $this->assertSame(NotificationStatus::Waiting, $notification->status);
        $this->assertNotNull($notification->submission_started_at);
        Http::assertSentCount(1);
        Http::assertSent(fn (HttpRequest $request): bool => $request->hasHeader('App-Id', '7')
            && $request->hasHeader('App-Key', 'synthetic-app-key') && $request['number'] === '+351910000099'
            && $request['body'] === $input['body'] && $request['dlr'] === 'ALL');
        $this->getJson('/pedidos')->assertOk()->assertDontSee('synthetic-app-key')->assertDontSee('synthetic-callback-token');
    }

    public function test_callback_requires_its_own_secret_and_rejects_foreign_app_payloads(): void
    {
        $this->postJson('/api/webhooks/sms', ['data' => [['id' => 77, 'state_id' => 2]]])->assertUnauthorized();
        $this->postJson('/api/webhooks/sms', ['data' => [['id' => 77, 'state_id' => 2, 'schedule' => ['app_id' => 8]]]],
            ['Authorization' => 'Bearer synthetic-callback-token'])->assertUnprocessable();
        $this->assertDatabaseCount('notification_delivery_events', 0);
    }

    public static function smsStates(): array
    {
        return [[5, 'waiting'], [8, 'waiting'], [1, 'pending'], [4, 'pending'], [7, 'pending'], [2, 'notified'], [3, 'failed'], [6, 'failed']];
    }

    #[DataProvider('smsStates')]
    public function test_sms_states_map_to_internal_states(int $smsState, string $status): void
    {
        $notification = RequestNotification::factory()->sms()->create(['sms_message_id' => 77]);
        $this->deliverCallback($smsState)->assertOk();
        $this->assertSame($status, $notification->fresh()->status->value);
        $this->assertSame($smsState, $notification->fresh()->sms_state_id);
        $this->assertDatabaseHas('notification_delivery_events', ['request_notification_id' => $notification->id, 'sms_state_id' => $smsState]);
        Http::assertNothingSent();
    }

    public function test_callbacks_are_idempotent_and_do_not_regress_a_terminal_state(): void
    {
        $notification = RequestNotification::factory()->sms()->create(['sms_message_id' => 77]);
        $this->deliverCallback(2)->assertOk();
        $this->deliverCallback(2)->assertOk();
        $this->deliverCallback(4)->assertOk();
        $this->deliverCallback(3)->assertOk();
        $this->assertSame(NotificationStatus::Notified, $notification->fresh()->status);
        $this->assertSame(2, $notification->fresh()->sms_state_id);
        $this->assertDatabaseCount('notification_delivery_events', 3);
    }

    public function test_an_early_callback_is_applied_when_the_send_response_arrives(): void
    {
        $notification = RequestNotification::factory()->sms()->create();
        Http::fake(['sms-api/api/v2/machines/messages' => function () {
            app(NotificationStatusService::class)->receive(77, 2);

            return Http::response(['id' => 77, 'state_id' => 5]);
        }]);
        app()->call([new SendRequestNotification($notification->id), 'handle']);
        $this->assertSame(NotificationStatus::Notified, $notification->fresh()->status);
        $this->assertDatabaseHas('notification_delivery_events', ['request_notification_id' => $notification->id]);
        Http::assertSentCount(1);
    }

    public function test_ambiguous_submissions_stay_pending_and_are_not_replayed(): void
    {
        $notification = RequestNotification::factory()->sms()->create();
        Http::fake(['sms-api/api/v2/machines/messages' => Http::response([], 500)]);
        $job = new SendRequestNotification($notification->id);
        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);
        $this->assertSame(NotificationStatus::Pending, $notification->fresh()->status);
        $this->assertNull($notification->fresh()->sms_message_id);
        $this->assertNotNull($notification->fresh()->last_error);
        Http::assertSentCount(1);
    }

    public function test_definitive_rejection_is_failed_without_retry(): void
    {
        $notification = RequestNotification::factory()->sms()->create();
        Http::fake(['sms-api/api/v2/machines/messages' => Http::response([], 422)]);
        app()->call([new SendRequestNotification($notification->id), 'handle']);
        $this->assertSame(NotificationStatus::Failed, $notification->fresh()->status);
        $this->assertNotNull($notification->fresh()->completed_at);
        Http::assertSentCount(1);
    }

    public function test_a_pedido_changed_before_worker_execution_is_not_sent(): void
    {
        $notification = RequestNotification::factory()->sms()->create();
        $notification->appointment->update(['row_version' => 2]);
        app()->call([new SendRequestNotification($notification->id), 'handle']);
        $this->assertSame(NotificationStatus::Failed, $notification->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_orion_search_filters_pedidos_by_latest_notification_and_without_notifications(): void
    {
        $notification = RequestNotification::factory()->create();
        $other = ServiceRequest::factory()->create();
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/pedidos/search', ['filters' => [['field' => 'latestNotification.status', 'operator' => '=', 'value' => 'notified']]])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $notification->service_request_id)
            ->assertJsonPath('data.0.latest_notification.status_label', 'Notificado');
        $this->postJson('/api/pedidos/search', ['scopes' => [['name' => 'withoutNotifications']]])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $other->id);
        $this->postJson('/api/pedidos/search?limit=500')->assertUnprocessable();
        $this->get('/pedidos?q=FNC&notificacao=pending')->assertOk()->assertSee('request-notifications.js');
    }

    public function test_pedidos_search_returns_fifteen_per_page_without_overlap(): void
    {
        ServiceRequest::factory()->count(17)->create();
        $this->actingAs(User::factory()->create());
        $first = $this->postJson('/api/pedidos/search', ['sort' => [['field' => 'id', 'direction' => 'desc']]])
            ->assertOk()->assertJsonCount(15, 'data')->assertJsonPath('meta.total', 17)
            ->assertJsonPath('meta.per_page', 15)->assertJsonPath('meta.last_page', 2);
        $second = $this->postJson('/api/pedidos/search?page=2', ['sort' => [['field' => 'id', 'direction' => 'desc']]])
            ->assertOk()->assertJsonCount(2, 'data');
        $this->assertEmpty(array_intersect(array_column($first->json('data'), 'id'), array_column($second->json('data'), 'id')));
    }

    public function test_reconciliation_updates_gateway_acceptance_without_resending(): void
    {
        $notification = RequestNotification::factory()->sms()->create(['sms_message_id' => 77]);
        Http::fake(['sms-api/api/v1/machines/messages*' => Http::response(['data' => [['id' => 77, 'state_id' => 1], ['id' => 99, 'state_id' => 2]]])]);
        $this->artisan('notifications:sync')->assertSuccessful();
        $this->assertSame(NotificationStatus::Pending, $notification->fresh()->status);
        $this->assertDatabaseCount('notification_delivery_events', 1);
        Http::assertSentCount(1);
        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'GET');
    }
}
