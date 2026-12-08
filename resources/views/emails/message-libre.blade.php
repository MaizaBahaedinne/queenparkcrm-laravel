<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f4f1f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1f6;padding:24px 12px;">
        <tr><td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;">
                <tr><td style="background:#4b1f5c;padding:20px 28px;color:#ffffff;font-size:22px;font-weight:bold;letter-spacing:.5px;">Queen Park</td></tr>
                <tr><td style="padding:28px;font-size:15px;line-height:1.6;">{!! nl2br(e($texte)) !!}</td></tr>
                @if ($signature !== '')
                    <tr><td style="padding:0 28px 28px;font-size:14px;line-height:1.5;color:#4b1f5c;">{!! nl2br(e($signature)) !!}</td></tr>
                @endif
            </table>
        </td></tr>
    </table>
</body>
</html>
