<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>@yield('email_title', config('app.name'))</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; line-height: 1.6; color: #212529; margin: 0; padding: 0; background: #f4f6f9; }
        .wrapper { max-width: 600px; margin: 0 auto; background: #ffffff; }
        .header { background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%); color: #ffffff; padding: 28px 30px; text-align: center; }
        .header img { max-height: 48px; margin-bottom: 8px; }
        .header h1 { margin: 0; font-size: 22px; font-weight: 700; }
        .header p { margin: 6px 0 0; font-size: 13px; opacity: 0.9; }
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .btn { display: inline-block; background: #0d6efd; color: #ffffff !important; padding: 12px 28px; text-decoration: none; border-radius: 6px; font-weight: 600; margin: 8px 0 20px; }
        .btn:hover { background: #0b5ed7; }
        .info-box { background: #f8f9fa; border-left: 4px solid #0d6efd; padding: 16px 20px; margin: 20px 0; border-radius: 0 6px 6px 0; }
        .info-box table { width: 100%; border-collapse: collapse; }
        .info-box td { padding: 4px 0; font-size: 14px; }
        .info-box td:first-child { color: #6c757d; width: 40%; }
        .otp-code { font-size: 32px; font-weight: 700; letter-spacing: 8px; text-align: center; color: #0d6efd; background: #e7f1ff; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .footer { padding: 24px 30px; background: #f8f9fa; text-align: center; font-size: 12px; color: #6c757d; border-top: 1px solid #e9ecef; }
        .footer a { color: #0d6efd; text-decoration: none; }
        @media only screen and (max-width: 620px) {
            .content { padding: 24px 20px; }
            .header { padding: 24px 20px; }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1>AutoShare</h1>
            <p>Location de véhicules entre particuliers</p>
        </div>
        <div class="content">
            @yield('content')
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} AutoShare. Tous droits réservés.</p>
            <p>
                <a href="{{ config('app.url') }}">autoshare.cd</a> &middot;
                <a href="mailto:{{ config('mail.from.address') }}">Contact</a>
            </p>
            <p style="margin-top:12px;font-size:11px;">
                Cet email a été envoyé automatiquement. Merci de ne pas y répondre directement.
            </p>
        </div>
    </div>
</body>
</html>
