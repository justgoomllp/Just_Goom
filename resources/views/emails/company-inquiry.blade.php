<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>New inquiry</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
          <tr>
            <td style="background:linear-gradient(135deg,#1A428A,#003366);padding:28px 32px;color:#ffffff;">
              <p style="margin:0 0 6px;font-size:13px;letter-spacing:.08em;text-transform:uppercase;opacity:.85;">JustGoom LLP</p>
              <h1 style="margin:0;font-size:24px;line-height:1.3;">New customer inquiry</h1>
              <p style="margin:8px 0 0;font-size:14px;opacity:.9;">{{ $inquiry->created_at?->format('M j, Y g:i A') ?? now()->format('M j, Y g:i A') }}</p>
            </td>
          </tr>
          <tr>
            <td style="padding:28px 32px 8px;">
              <p style="margin:0 0 16px;font-size:15px;">Hello {{ $companyProfile?->company_name ?: ($companyUser->fname ?: $companyUser->fullName()) }},</p>
              <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">
                You received a new inquiry on your Just Goom profile. Reply to this email to contact the sender directly, or respond from your inquiry inbox.
              </p>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;margin-bottom:22px;">
                <tr style="background:#f8fafc;">
                  <td style="padding:12px 16px;font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:.04em;">Sender</td>
                </tr>
                <tr>
                  <td style="padding:14px 16px;font-size:14px;color:#334155;">
                    <p style="margin:0;font-weight:700;color:#0f172a;">{{ $inquiry->sender_name }}</p>
                    @if($inquiry->sender_company)
                      <p style="margin:4px 0 0;">{{ $inquiry->sender_company }}</p>
                    @endif
                    @if($inquiry->sender_email)
                      <p style="margin:4px 0 0;"><a href="mailto:{{ $inquiry->sender_email }}" style="color:#1A428A;">{{ $inquiry->sender_email }}</a></p>
                    @endif
                    @if($inquiry->sender_phone)
                      <p style="margin:4px 0 0;"><a href="tel:+91{{ preg_replace('/\D+/', '', (string) $inquiry->sender_phone) }}" style="color:#1A428A;">+91 {{ $inquiry->sender_phone }}</a></p>
                    @endif
                  </td>
                </tr>
              </table>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;color:#334155;">
                <tr>
                  <td style="padding:6px 0;width:110px;color:#64748b;vertical-align:top;">Subject</td>
                  <td style="padding:6px 0;font-weight:700;color:#0f172a;">{{ $inquiry->subject }}</td>
                </tr>
                <tr>
                  <td style="padding:10px 0 6px;color:#64748b;vertical-align:top;">Message</td>
                  <td style="padding:10px 0 6px;line-height:1.6;white-space:pre-wrap;">{{ $inquiry->message }}</td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:8px 32px 28px;">
              <p style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#64748b;">
                This message was sent from your public company profile on Just Goom. You can also review it from My Inquiry in your account.
              </p>
            </td>
          </tr>
          <tr>
            <td style="background:#f8fafc;padding:18px 32px;font-size:12px;color:#64748b;text-align:center;">
              © {{ date('Y') }} JustGoom LLP. This is an automated inquiry notification.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
