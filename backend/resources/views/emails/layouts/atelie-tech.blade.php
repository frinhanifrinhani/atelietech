<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Ateliê Tech')</title>
</head>
<body style="margin: 0; padding: 0; background: #f1f4f6; color: #1f2937; font-family: Arial, Helvetica, sans-serif;">
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0; color: transparent;">
        @yield('preheader', 'Mensagem automática do Ateliê Tech.')
    </div>

    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse: collapse; background: #f1f4f6;">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="width: 100%; max-width: 620px; border-collapse: collapse; overflow: hidden; border: 1px solid #e0e4ec; border-radius: 8px; background: #ffffff; box-shadow: 0 14px 34px rgba(4, 9, 20, 0.08);">
                    <tr>
                        <td style="padding: 24px 28px; border-bottom: 1px solid #edf1f7; background: #ffffff;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td width="44" height="44" align="center" valign="middle" style="width: 44px; height: 44px; border-radius: 8px; background: #3f6ad8; color: #ffffff; font-size: 18px; font-weight: 800;">
                                        A
                                    </td>
                                    <td style="padding-left: 12px;">
                                        <div style="color: #1f2937; font-size: 20px; font-weight: 800; line-height: 1.2;">
                                            Ateliê Tech
                                        </div>
                                        <div style="margin-top: 2px; color: #6c7590; font-size: 13px; line-height: 1.4;">
                                            Gerenciamento de Projetos
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 32px 28px;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 22px 28px; border-top: 1px solid #edf1f7; background: #f7f9fc;">
                            <p style="margin: 0; color: #1f2937; font-size: 14px; font-weight: 800; line-height: 1.5;">Ateliê Tech</p>
                            <p style="margin: 2px 0 10px; color: #6c7590; font-size: 13px; line-height: 1.5;">Gerenciamento de Projetos</p>
                            <p style="margin: 0; color: #6c7590; font-size: 12px; line-height: 1.5;">Esta é uma mensagem automática. Não responda este e-mail.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
