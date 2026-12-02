<?php

namespace App\Jobs;

use App\Mail\ProducerInvitationMail;
use App\Models\AccessRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SendProducerInvitation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 45;

    public function __construct(public int $requestId, public string $version)
    {
        $this->onConnection(config('mail.invitation_queue_connection')
            ?: (app()->environment('local') ? 'deferred' : config('queue.default')));
        $this->onQueue('invitations');
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(): void
    {
        DB::transaction(function () {
            $r = AccessRequest::lockForUpdate()->find($this->requestId);
            if (! $r || $r->status !== 'approved' || $r->invitation_version !== $this->version || in_array($r->invitation_status, ['sent', 'preview', 'completed'])) {
                return;
            }
            $user = User::where('email', $r->email)->lockForUpdate()->first();
            if (! $user || ! $user->isActive() || ($user->must_change_password && $user->temporary_password_expires_at?->isPast())) {
                $r->forceFill(['invitation_status' => 'expired', 'invitation_secret' => null])->save();

                return;
            }
            $mail = new ProducerInvitationMail($user->name, rtrim(config('app.frontend_url'), '/').'/auth/login',
                $user->email, $user->must_change_password ? $r->invitation_secret : null,
                $user->temporary_password_expires_at?->toIso8601String(), $r->landname);
            $localPreview = app()->environment('local') && in_array(config('mail.default'), ['log', 'array']);
            // A log transport must never be presented as delivery or leak a credential to logs.
            if ($localPreview) {
                $mail->with(['preview' => true]);
                if (! Storage::disk('local')->put('mail-previews/invitation-'.$r->id.'.html', $mail->render())) {
                    throw new \RuntimeException('No se pudo guardar el correo de prueba.');
                }
            } else {
                if (in_array(config('mail.default'), ['log', 'array', 'failover'])) {
                    throw new \RuntimeException('Configura un transporte de correo real para las invitaciones.');
                }
                Mail::to($user->email)->send($mail);
            }
            $r->forceFill(['invitation_status' => $localPreview ? 'preview' : 'sent', 'invitation_sent_at' => now(),
                'invitation_attempted_at' => now(), 'invitation_attempts' => $r->invitation_attempts + 1,
                'invitation_secret' => null])->save();
        });
    }

    public function failed(?\Throwable $exception): void
    {
        AccessRequest::whereKey($this->requestId)->where('invitation_version', $this->version)
            ->whereNotIn('invitation_status', ['sent', 'preview'])->update(['invitation_status' => 'failed', 'invitation_attempted_at' => now()]);
    }
}
