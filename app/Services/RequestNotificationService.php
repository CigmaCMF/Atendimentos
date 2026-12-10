<?php

namespace App\Services;

use App\Jobs\SendRequestEmail;
use App\Jobs\SendRequestNotification;
use App\Models\Appointment;
use App\Models\EmailTemplate;
use App\Models\NotificationType;
use App\Models\RequestNotification;
use App\Models\ServiceRequest;
use App\Models\SmsTemplate;
use App\Models\User;
use App\Services\Notifications\NotificationChannel;
use App\Services\Notifications\NotificationProcessFactory;
use App\Services\Notifications\NotificationStatus;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestNotificationService
{
    public function __construct(private NotificationProcessFactory $factory, private EmailTemplateService $templates, private NotificationTemplateRenderer $renderer, private EmailPresentationService $presentation) {}

    public function appointment(string $key): Appointment
    {
        return Appointment::query()->where('public_id', $key)->where('type', 'collection')->with('serviceRequest')->firstOrFail();
    }

    public function preview(Appointment $appointment, string $event, ?User $actor = null): array
    {
        $request = $appointment->serviceRequest;
        $date = $appointment->service_date->format('d/m/Y');
        $group = $request->appointments()->whereDate('service_date', $appointment->service_date)->where('status', $appointment->status)->get();
        $start = substr((string) $group->min('starts_at'), 0, 5);
        $end = substr((string) $group->max('ends_at'), 0, 5);
        $subject = 'CM Funchal - Pedido de remoção n.º '.$request->request_number.'. ';
        $body = $subject.match ($event) {
            'cancelled' => 'A recolha prevista para '.$date.' foi cancelada. Para esclarecimentos, contacte a Câmara Municipal do Funchal.',
            'not_completed' => 'Não foi possível realizar a recolha prevista para '.$date.'. Contacte a Câmara Municipal do Funchal para esclarecimentos.',
            'rescheduled' => 'A recolha foi reagendada para '.$date.', entre as '.$start.' e as '.$end.'. Prepare os objetos para recolha conforme as instruções recebidas.',
            default => 'A recolha está agendada para '.$date.', entre as '.$start.' e as '.$end.'. Prepare os objetos para recolha conforme as instruções recebidas.',
        };

        $email = null;
        if ($actor?->active) {
            $template = $this->templates->template($event);
            $email = ['templates' => EmailTemplate::query()->orderBy('id')->get(), 'template_id' => $template?->id, 'template_version' => $template?->row_version, 'subject' => $template?->subject ?? '', 'body' => $template?->body ?? '', 'recipient' => $request->email, 'mailer' => config('mail.default'), 'test_recipient' => app()->isLocal() ? config('mail.test_recipient') : null, 'markers' => EmailTemplateService::MARKERS];
        }

        $smsTemplates = SmsTemplate::query()->orderBy('id')->get()->map(fn (SmsTemplate $template): array => ['id' => $template->id, 'name' => $template->name, 'event_type' => $template->event_type, 'row_version' => $template->row_version, 'body' => $this->renderer->render($appointment, $template->body)]);
        $smsDefault = $smsTemplates->firstWhere('event_type', $event);
        if ($smsDefault) {
            $body = $smsDefault['body'];
        }

        return ['sms_templates' => $smsTemplates, 'sms_template_id' => $smsDefault['id'] ?? null, 'email' => $email, 'appointment' => $appointment->public_id, 'appointment_version' => $appointment->row_version, 'request_version' => $request->row_version,
            'request_code' => $request->request_number, 'recipient' => $request->phone, 'body' => $body,
            'types' => NotificationType::query()->when(! $actor?->active, fn ($query) => $query->where('code', '!=', 'email'))->when(! self::smsEnabled(), fn ($query) => $query->where('code', '!=', 'sms'))->orderBy('id')->get(['id', 'code', 'name'])];
    }

    /** Envio de SMS ativado pelos administradores em Dados e configuração › Integrações (chave «smsAtivo»; desativado por defeito) */
    public static function smsEnabled(): bool
    {
        return json_decode((string) DB::table('application_settings')->where('key', 'smsAtivo')->value('value'), true) === true;
    }

    public function create(Appointment $appointment, User $actor, array $input): RequestNotification
    {
        $hash = hash('sha256', json_encode([$appointment->id, $actor->id, $input], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($appointment, $actor, $input, $hash): RequestNotification {
            $request = ServiceRequest::query()->lockForUpdate()->findOrFail($appointment->service_request_id);
            $current = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $existing = RequestNotification::query()->where('idempotency_key', $input['idempotency_key'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->intent_hash, $hash), 409, 'O identificador desta notificação já foi utilizado.');

                return $existing;
            }
            abort_if($current->row_version !== (int) $input['appointment_version'] || $request->row_version !== (int) $input['request_version'], 409, 'O pedido foi alterado. Atualize a mensagem antes de notificar.');
            $type = NotificationType::query()->where('code', $input['type'])->firstOrFail();
            abort_if($type->code === NotificationChannel::Sms && ! self::smsEnabled(), 422, 'O envio de SMS está desativado em Dados e configuração.');
            $recipient = trim((string) ($input['recipient'] ?? $request->phone));
            if ($type->code === NotificationChannel::Sms) {
                $recipient = preg_replace('/[\s().-]+/', '', $recipient);
                if (preg_match('/^\d{9}$/', $recipient)) {
                    $recipient = '+351'.$recipient;
                } elseif (str_starts_with($recipient, '00')) {
                    $recipient = '+'.substr($recipient, 2);
                }
                if (! preg_match('/^\+[1-9]\d{7,14}$/', $recipient)) {
                    throw ValidationException::withMessages(['recipient' => 'Indique um número de contacto válido para SMS.']);
                }
                if (intdiv(strlen(mb_convert_encoding($input['body'], 'UTF-16LE', 'UTF-8')), 2) > 335) {
                    throw ValidationException::withMessages(['body' => 'O SMS Unicode não pode exceder cinco segmentos (335 unidades UTF-16).']);
                }
            }
            $mail = [];
            if ($type->code === NotificationChannel::Sms && isset($input['sms_template_id'])) {
                $smsTemplate = SmsTemplate::query()->findOrFail($input['sms_template_id']);
                abort_if($smsTemplate->row_version !== (int) $input['sms_template_version'], 409, 'O modelo SMS foi alterado. Prepare uma nova mensagem.');
                $mail = ['sms_template_id' => $smsTemplate->id, 'sms_template_version' => $smsTemplate->row_version];
            }
            if ($type->code === NotificationChannel::Email) {
                abort_unless($actor->active, 403);
                $recipient = trim($input['recipient']);
                $template = EmailTemplate::query()->findOrFail($input['email_template_id']);
                abort_if($template->id !== (int) $input['email_template_id'] || $template->row_version !== (int) $input['email_template_version'], 409, 'O modelo foi alterado. Prepare uma nova notificação.');
                $mail = $this->templates->render($current, $input['subject'], $input['body']);
                abort_if(mb_strlen($mail['subject']) > 200 || trim(strip_tags($mail['body'])) === '', 422, 'Assunto demasiado longo ou mensagem vazia.');
                $mail += ['email_signature' => $this->presentation->signature($template->email_signature_id), 'email_template_id' => $template->id, 'email_template_version' => $template->row_version];
            }
            $notification = RequestNotification::query()->create(array_merge([
                'service_request_id' => $request->id, 'appointment_id' => $current->id, 'notification_type_id' => $type->id,
                'created_by_user_id' => $actor->id, 'idempotency_key' => $input['idempotency_key'], 'intent_hash' => $hash,
                'appointment_version' => $current->row_version, 'request_version' => $request->row_version,
                'identification_number' => $request->nif,
                'event_type' => $input['event'], 'recipient' => $recipient, 'body' => $input['body'], 'status' => NotificationStatus::Waiting,
            ], $mail));
            $process = $this->factory->make($type->code);
            if ($type->code === NotificationChannel::Email || $process->queued()) {
                DB::afterCommit(function () use ($notification, $type): void {
                    try {
                        Bus::dispatch($type->code === NotificationChannel::Email
                            ? new SendRequestEmail($notification->id)
                            : new SendRequestNotification($notification->id));
                    } catch (\Throwable $exception) {
                        $notification->update(['status' => NotificationStatus::Failed, 'completed_at' => now(), 'last_error' => 'A fila de envio está indisponível. A notificação não foi colocada na fila.']);
                        report($exception);
                    }
                });
            } else {
                $process->process($notification);
            }

            return $notification;
        }, 3);
    }
}
