<?php

namespace Tests\Feature;

use App\Mail\WelcomeUserMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WelcomeUserMailTest extends TestCase
{
    public function test_welcome_user_mail_uses_standard_layout_and_first_access_content(): void
    {
        $user = new User([
            'name' => 'João Silva',
            'email' => 'joao.silva@example.com',
        ]);
        $firstAccessUrl = 'http://localhost:5173/first-access?email=joao.silva%40example.com&token=plain-token-123';

        $mail = new WelcomeUserMail($user, $firstAccessUrl);
        $content = $mail->content();
        $html = file_get_contents(resource_path('views/emails/first-access.blade.php'));
        $layout = file_get_contents(resource_path('views/emails/layouts/atelie-tech.blade.php'));
        $text = file_get_contents(resource_path('views/emails/first-access-text.blade.php'));

        $this->assertSame('Seu acesso ao Ateliê Tech foi criado', $mail->envelope()->subject);
        $this->assertSame('emails.first-access', $content->view);
        $this->assertSame('emails.first-access-text', $content->text);
        $this->assertStringContainsString('Ateliê Tech', $layout);
        $this->assertStringContainsString('Gerenciamento de Projetos', $layout);
        $this->assertStringContainsString('Olá, {{ $user->name }}.', $html);
        $this->assertStringContainsString('Definir minha senha', $html);
        $this->assertStringContainsString('href="{{ $firstAccessUrl }}"', $html);
        $this->assertStringContainsString('Se o botão não funcionar', $html);
        $this->assertStringContainsString('Este link é exclusivo para sua conta', $html);
        $this->assertStringContainsString('Esta é uma mensagem automática', $layout);

        $this->assertStringContainsString('{{ $firstAccessUrl }}', $text);
        $this->assertStringContainsString('Ateliê Tech', $text);
        $this->assertStringContainsString('Não responda este e-mail', $text);

        $this->assertStringNotContainsString('Senha:', $html);
        $this->assertStringNotContainsString('password', mb_strtolower($html));
        $this->assertStringNotContainsString('hash', mb_strtolower($html));
        $this->assertStringNotContainsString('Token:', $html);
        $this->assertStringNotContainsString('plain-token-123', $html);
    }

    public function test_welcome_user_mail_is_sent_to_created_user_address(): void
    {
        Mail::fake();

        $user = new User([
            'name' => 'Maria Oliveira',
            'email' => 'maria.oliveira@example.com',
        ]);
        $firstAccessUrl = 'http://localhost:5173/first-access?email=maria.oliveira%40example.com&token=another-token';

        Mail::to($user->email)->send(new WelcomeUserMail($user, $firstAccessUrl));

        Mail::assertSent(WelcomeUserMail::class, function (WelcomeUserMail $mail): bool {
            return $mail->hasTo('maria.oliveira@example.com')
                && $mail->user->name === 'Maria Oliveira'
                && $mail->envelope()->subject === 'Seu acesso ao Ateliê Tech foi criado';
        });
    }
}
