@extends('emails.layouts.atelie-tech')

@section('title', 'Recuperação de senha do Ateliê Tech')
@section('preheader', 'Use o link para redefinir sua senha de acesso.')

@section('content')
    <h1 style="margin: 0 0 18px; color: #1f2937; font-size: 24px; font-weight: 800; line-height: 1.25;">
        Olá, {{ $user->name }}.
    </h1>

    <p style="margin: 0 0 14px; color: #384357; font-size: 16px; line-height: 1.6;">
        Recebemos uma solicitação para redefinir a senha da sua conta no Ateliê Tech.
    </p>

    <p style="margin: 0 0 24px; color: #384357; font-size: 16px; line-height: 1.6;">
        Para escolher uma nova senha, clique no botão abaixo.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
        <tr>
            <td align="center" style="border-radius: 8px; background: #3f6ad8;">
                <a href="{{ $resetUrl }}" style="display: inline-block; padding: 13px 22px; color: #ffffff; font-size: 15px; font-weight: 800; line-height: 1.2; text-decoration: none; border-radius: 8px;">
                    Redefinir senha
                </a>
            </td>
        </tr>
    </table>

    <p style="margin: 24px 0 12px; color: #384357; font-size: 15px; line-height: 1.6;">
        Este link é exclusivo para sua conta e não deve ser compartilhado.
    </p>

    <p style="margin: 0 0 22px; color: #384357; font-size: 15px; line-height: 1.6;">
        Se você não solicitou a recuperação de senha, desconsidere esta mensagem.
    </p>

    <p style="margin: 0 0 8px; color: #6c7590; font-size: 13px; line-height: 1.5;">
        Se o botão não funcionar, copie e cole o endereço abaixo no navegador:
    </p>

    <p style="margin: 0; word-break: break-all; color: #3f6ad8; font-size: 13px; line-height: 1.5;">
        <a href="{{ $resetUrl }}" style="color: #3f6ad8; text-decoration: underline;">{{ $resetUrl }}</a>
    </p>
@endsection
