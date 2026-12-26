<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>New contact message</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
          <tr>
            <td style="background:#1A428A;padding:28px 32px;color:#ffffff;">
              <h1 style="margin:0;font-size:24px;line-height:1.3;">New contact message</h1>
              <p style="margin:8px 0 0;font-size:14px;">{{ now('Asia/Kolkata')->format('M j, Y g:i A') }} IST</p>
            </td>
          </tr>
          <tr>
            <td style="padding:28px 32px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;color:#334155;">
                <tr>
                  <td style="padding:6px 0;width:110px;color:#64748b;vertical-align:top;">Name</td>
                  <td style="padding:6px 0;font-weight:700;color:#0f172a;">{{ $contact['name'] }}</td>
                </tr>
                <tr>
                  <td style="padding:6px 0;color:#64748b;vertical-align:top;">Email</td>
                  <td style="padding:6px 0;"><a href="mailto:{{ $contact['email'] }}" style="color:#1A428A;">{{ $contact['email'] }}</a></td>
                </tr>
                @if(filled($contact['phone'] ?? null))
                <tr>
                  <td style="padding:6px 0;color:#64748b;vertical-align:top;">Mobile</td>
                  <td style="padding:6px 0;"><a href="tel:+91{{ $contact['phone'] }}" style="color:#1A428A;">+91 {{ $contact['phone'] }}</a></td>
                </tr>
                @endif
                <tr>
                  <td style="padding:6px 0;color:#64748b;vertical-align:top;">Subject</td>
                  <td style="padding:6px 0;font-weight:700;color:#0f172a;">{{ $contact['subject'] }}</td>
                </tr>
                <tr>
                  <td style="padding:6px 0;color:#64748b;vertical-align:top;">Message</td>
                  <td style="padding:6px 0;line-height:1.6;">{!! nl2br(e($contact['message'])) !!}</td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="background:#f8fafc;padding:18px 32px;font-size:12px;color:#64748b;text-align:center;">
              Sent from the Contact page on Just Goom. Reply to this email to answer the sender.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
