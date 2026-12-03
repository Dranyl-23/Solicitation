<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $emailTitle ?? 'My Graduation Journey' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f2f2f2;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0b0b0c;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f2f2f2;padding:28px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;background-color:#ffffff;border-radius:20px;border:1px solid #dfdfe0;">

          <!-- Compact Overtake-Style Header -->
          <tr>
            <td style="padding:22px 28px 18px;border-bottom:1px solid #ebebec;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td valign="middle">
                    <span style="display:inline-block;width:30px;height:30px;line-height:30px;text-align:center;border-radius:999px;background-color:#122020;color:#9efc65;font-size:11px;font-weight:700;vertical-align:middle;">MGJ</span>
                    <span style="display:inline-block;padding-left:8px;font-size:16px;font-weight:700;letter-spacing:-0.02em;color:#0b0b0c;vertical-align:middle;">My Graduation Journey</span>
                  </td>
                  <td align="right" valign="middle" style="font-size:12px;color:#55595a;white-space:nowrap;">
                    {{ $timestampLabel }}
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Main Transactional Content -->
          <tr>
            <td style="padding:26px 28px 28px;">
              @yield('card-content')

              @if (! empty($actionUrl) && ! empty($buttonText))
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:24px;">
                  <tr>
                    <td style="background-color:#0b0b0c;border-radius:999px;">
                      <a
                        href="{{ $actionUrl }}"
                        style="display:inline-block;padding:12px 24px;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:999px;"
                      >
                        {{ $buttonText }} &rarr;
                      </a>
                    </td>
                  </tr>
                </table>
              @endif
            </td>
          </tr>

          <!-- Quiet Minimal Personal Footer -->
          <tr>
            <td style="padding:16px 28px;background-color:#f7f7f7;border-top:1px solid #ebebec;border-radius:0 0 20px 20px;font-size:12px;line-height:1.6;color:#55595a;">
              Personal milestone update from My Graduation Journey. Reply directly to this message if you have any questions.
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
