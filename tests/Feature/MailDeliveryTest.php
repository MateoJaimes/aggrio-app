<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Jobs\SendProducerInvitation;
use App\Mail\ProducerInvitationMail;
use App\Models\AccessRequest;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MailDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_approval_delivers_after_response_without_a_database_queue_worker(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config(['mail.default' => 'smtp', 'queue.default' => 'database', 'mail.invitation_queue_connection' => null]);
        Mail::fake();
        $request = AccessRequest::create(['firstname' => 'Ana', 'lastname' => 'Campo', 'id_type' => 'CC', 'id_number' => '12345',
            'email' => 'producer@example.test', 'landname' => 'La Esperanza', 'country' => 'Colombia', 'department' => '', 'city' => '', 'status' => 'pending']);
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Superadmin]), ['api:access']);
        $this->patchJson('/api/admin/access-requests/'.$request->id.'/status', ['action' => 'approve'])->assertOk();
        Mail::assertSent(ProducerInvitationMail::class, fn ($mail) => $mail->hasTo('producer@example.test') && $mail->farmName === 'La Esperanza');
        $this->assertSame('sent', $request->fresh()->invitation_status);
        $this->assertNull($request->fresh()->invitation_secret);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_production_preserves_managed_queue_and_supports_an_explicit_override(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['queue.default' => 'database', 'mail.invitation_queue_connection' => null]);
        $job = new SendProducerInvitation(1, 'test-version');
        $this->assertSame('database', $job->connection);
        $this->assertSame('invitations', $job->queue);
        $this->app->detectEnvironment(fn () => 'local');
        config(['mail.invitation_queue_connection' => 'database']);
        $this->assertSame('database', (new SendProducerInvitation(1, 'test-version'))->connection);
    }

    public function test_approval_email_includes_the_logo_as_an_embedded_attachment_and_escapes_content(): void
    {
        config(['mail.default' => 'array', 'mail.from.address' => 'campusagroialab@gmail.com', 'mail.from.name' => 'CAMPUS AGRO · IA LAB']);
        $mail = new ProducerInvitationMail('<script>name</script>', 'https://campus.example/auth/login',
            'producer@example.test', 'DemoClave12345678', now()->addDay()->toIso8601String(), 'La Esperanza');
        Mail::to('producer@example.test')->send($mail);
        $message = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $html = $message->getHtmlBody();
        $this->assertStringContainsString('cid:', $html);
        $this->assertStringNotContainsString('src="http', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('Tu acceso está aprobado.', $html);
        $this->assertStringContainsString('DemoClave12345678', $html);
        $this->assertCount(1, $message->getAttachments());
        $this->assertSame('campusagroialab@gmail.com', $message->getFrom()[0]->getAddress());
    }

    public function test_password_recovery_uses_the_same_branded_layout_and_frontend_link(): void
    {
        config(['mail.default' => 'array', 'mail.from.address' => 'campusagroialab@gmail.com', 'app.frontend_url' => 'https://campus.example']);
        $user = User::factory()->create(['name' => 'Ana Campo', 'email' => 'ana@example.test']);
        $user->notify(new ResetPasswordNotification('preview-token'));
        $message = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $html = $message->getHtmlBody();
        $this->assertStringContainsString('Volvamos a tu campo.', $html);
        $this->assertStringContainsString('https://campus.example/auth/reset-password?', $html);
        $this->assertStringContainsString('token=preview-token', $html);
        $this->assertStringContainsString('cid:', $html);
        $this->assertCount(1, $message->getAttachments());
    }

    public function test_gmail_preflight_identifies_a_missing_app_password_before_connecting(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.username' => 'campusagroialab@gmail.com', 'mail.mailers.smtp.password' => '',
            'mail.from.address' => 'campusagroialab@gmail.com']);
        Mail::shouldReceive('mailer')->never();
        $this->artisan('mail:check-smtp', ['--connect' => true])
            ->expectsOutputToContain('Gmail requiere MAIL_USERNAME y MAIL_PASSWORD')->assertFailed();
    }
}
