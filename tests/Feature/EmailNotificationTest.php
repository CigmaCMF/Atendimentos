<?php

namespace Tests\Feature;

use App\Jobs\SendRequestEmail;
use App\Mail\RequestNotificationMail;
use App\Models\EmailTemplate;
use App\Models\RequestNotification;
use App\Models\Role;
use App\Models\User;
use App\Services\Notifications\EmailNotificationProcess;
use App\Services\Notifications\NotificationStatus;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailNotificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function notification(): RequestNotification
    {
        $actor = User::factory()->create(['username' => 'cemife']);
        $actor->roles()->attach(Role::where('name', 'administrator')->firstOrFail());

        return RequestNotification::factory()->create([
            'notification_type_id' => 2, 'created_by_user_id' => $actor->id,
            'recipient' => 'citizen@example.test', 'subject' => 'Recolha de teste',
            'body' => '<p>Mensagem sintética de teste.</p>', 'status' => NotificationStatus::Waiting, 'completed_at' => null,
        ]);
    }

    public function test_local_mail_redirects_to_test_address_and_keeps_intended_recipient(): void
    {
        Mail::fake();
        $this->app->instance('env', 'local');
        config()->set('mail.test_recipient', 'operator@example.test');
        $notification = $this->notification();
        app(EmailNotificationProcess::class)->process($notification);
        Mail::assertSent(RequestNotificationMail::class, fn ($mail) => $mail->hasTo('operator@example.test') && ! $mail->hasTo('citizen@example.test'));
        $this->assertDatabaseHas('request_notifications', ['id' => $notification->id, 'recipient' => 'citizen@example.test', 'mail_recipient' => 'operator@example.test', 'status' => 'notified']);
        app(EmailNotificationProcess::class)->process($notification->fresh());
        Mail::assertSentCount(1);
    }

    public function test_local_mail_cannot_fall_back_to_citizen_when_test_address_is_missing(): void
    {
        Mail::fake();
        $this->app->instance('env', 'local');
        config()->set('mail.test_recipient', null);
        $notification = $this->notification();
        app(EmailNotificationProcess::class)->process($notification);
        Mail::assertNothingSent();
        $this->assertSame(NotificationStatus::Failed, $notification->fresh()->status);
    }

    public function test_production_delivery_uses_intended_recipient(): void
    {
        Mail::fake();
        $this->app->instance('env', 'production');
        config()->set('mail.test_recipient', 'operator@example.test');
        $notification = $this->notification();
        app(EmailNotificationProcess::class)->process($notification);
        Mail::assertSent(RequestNotificationMail::class, fn ($mail) => $mail->hasTo('citizen@example.test'));
    }

    public function test_revoked_permissions_and_stale_appointments_prevent_delivery(): void
    {
        Mail::fake();
        $notification = $this->notification();
        $notification->appointment()->increment('row_version');
        app(EmailNotificationProcess::class)->process($notification);
        $this->assertSame(NotificationStatus::Failed, $notification->fresh()->status);
        $notification->appointment()->decrement('row_version');
        User::whereKey($notification->created_by_user_id)->update(['active' => false]);
        app(EmailNotificationProcess::class)->process($notification->fresh());
        Mail::assertNothingSent();
    }

    public function test_template_access_is_limited_and_html_is_sanitized(): void
    {
        $this->getJson('/api/app/email-templates')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/app/email-templates')->assertForbidden();
        $notification = $this->notification();
        $this->seed(EmailTemplateSeeder::class);
        $actor = User::findOrFail($notification->created_by_user_id);
        $this->actingAs($actor)->getJson('/api/app/email-templates')->assertOk()->assertJsonCount(3, 'data');
        $template = EmailTemplate::firstOrFail();
        $response = $this->patchJson('/api/app/email-templates/'.$template->id, ['subject' => 'Pedido {{ codigo }}', 'body' => '<p onclick="alert(1)"><strong>Olá</strong> {{ nome }}</p><script>alert(1)</script>', 'row_version' => 1])->assertOk();
        $this->assertStringNotContainsString('onclick', $response->json('data.body'));
        $this->assertStringNotContainsString('<script', $response->json('data.body'));
        $this->patchJson('/api/app/email-templates/'.$template->id, ['subject' => 'Desatualizado', 'body' => '<p>Texto</p>', 'row_version' => 1])->assertConflict();
    }

    public function test_email_submission_keeps_snapshots_and_queues_only_once(): void
    {
        Bus::fake([SendRequestEmail::class]);
        $notification = $this->notification();
        $this->seed(EmailTemplateSeeder::class);
        $actor = User::findOrFail($notification->created_by_user_id);
        $template = EmailTemplate::where('event_type', 'confirmed')->firstOrFail();
        $payload = ['enabled' => true, 'type' => 'email', 'event' => 'confirmed', 'subject' => 'Pedido {{ codigo }}', 'body' => '<p>Olá {{ nome }}</p>', 'recipient' => 'citizen@example.test', 'idempotency_key' => (string) Str::uuid(), 'email_template_id' => $template->id, 'email_template_version' => 1, 'appointment_version' => 1, 'request_version' => 1];
        $endpoint = '/api/agenda/'.$notification->appointment->public_id.'/notifications';
        $first = $this->actingAs($actor)->postJson($endpoint, $payload)->assertCreated();
        $this->postJson($endpoint, $payload)->assertCreated()->assertJsonPath('data.id', $first->json('data.id'));
        $this->assertStringNotContainsString('{{', $first->json('data.body'));
        $this->assertSame($notification->serviceRequest->nif, $first->json('data.identification_number'));
        Bus::assertDispatchedTimes(SendRequestEmail::class, 1);
    }

    public function test_mailable_renders_branding_and_plain_text(): void
    {
        $notification = $this->notification();
        $mail = new RequestNotificationMail($notification);
        $mail->assertSeeInHtml('Município do Funchal');
        $mail->assertSeeInHtml('CIGMA · Apoio ao munícipe');
        $mail->assertSeeInText('Mensagem sintética de teste.');
    }

    public function test_test_command_queues_synthetic_email_only_to_configured_test_recipient(): void
    {
        Queue::fake();
        config()->set('mail.test_recipient', 'operator@example.test');
        $this->artisan('mail:test')->assertSuccessful();
        Queue::assertPushedOn('emails', SendQueuedMailable::class, fn ($job) => $job->mailable->hasTo('operator@example.test') && ! $job->mailable->notification->exists && $job->tries === 1);
        config()->set('mail.test_recipient', null);
        $this->artisan('mail:test')->assertFailed();
        Queue::assertPushed(SendQueuedMailable::class, 1);
    }
}
