<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class RecoverPassword extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = rtrim((string) config('app.frontend_url', config('app.url')), '/').'/reset-password?'.http_build_query([
            'email' => $notifiable->getEmailForPasswordReset(),
            'token' => $this->token,
        ]);

        return (new MailMessage)
            ->subject('Recuperação de senha do Ateliê Tech')
            ->view(['emails.password-recovery', 'emails.password-recovery-text'], [
                'user' => $notifiable,
                'resetUrl' => $url,
            ]);
    }
}
