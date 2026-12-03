@php
    $siteUrl = rtrim((string) config('app.frontend_url', config('app.url', 'https://solicitation.lynard-dev.website')), '/');
    $assetBase = $siteUrl . '/email';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="color-scheme" content="light" />
  <meta name="supported-color-schemes" content="light" />
  <title>{{ $emailTitle ?? 'My Graduation Journey' }}</title>
  <style type="text/css">
    @media only screen and (max-width: 560px) {
      .email-shell { border-radius: 16px !important; }
      .stack-col {
        display: block !important;
        width: 100% !important;
        text-align: center !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
      }
      .hero-img-col { padding-bottom: 14px !important; }
      .footer-divider {
        border-left: 0 !important;
        border-top: 1px solid #e5dfd5 !important;
        padding-top: 14px !important;
        margin-top: 14px !important;
      }
      .hide-sm { display: none !important; }
    }
  </style>
</head>
<body style="margin:0;padding:0;background-color:#f7f4f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0c1524;-webkit-font-smoothing:antialiased;">

  <div style="display:none;font-size:1px;color:#f7f4f0;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;">
    {{ $previewText ?? '' }}
  </div>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f7f4f0;padding:32px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" class="email-shell" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:620px;background-color:#ffffff;border-radius:22px;border:1px solid #ebe6dc;overflow:hidden;box-shadow:0 12px 32px rgba(12,21,36,0.06);">

          <!-- Top Header Bar -->
          <tr>
            <td style="padding:20px 28px;background-color:#fffefa;border-bottom:2px solid #f6e58d;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td width="44" valign="middle">
                    <img
                      src="{{ $assetBase }}/cap-badge.png"
                      width="38"
                      height="38"
                      alt="MGJ"
                      style="display:block;width:38px;height:38px;border-radius:50%;background-color:#fce27a;border:0;"
                    />
                  </td>
                  <td valign="middle" style="padding-left:10px;">
                    <span style="font-family:Georgia,'Times New Roman',serif;font-size:19px;font-weight:700;letter-spacing:-0.015em;color:#0c1524;">
                      My Graduation Journey
                    </span>
                  </td>
                  <td class="hide-sm" align="right" valign="middle" style="font-size:12px;font-weight:500;color:#625b50;white-space:nowrap;">
                    Track &bull; Plan &bull; Graduate
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Warm Cream-Gold Hero Banner -->
          <tr>
            <td style="padding:26px 28px 24px;background-color:#fbf3e0;background-image:linear-gradient(105deg,#fbf3e0 0%,#fbf3e0 58%,#fff1be 100%);">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td class="stack-col hero-img-col" width="215" valign="middle" align="center" style="padding-right:16px;">
                    <img
                      src="{{ $assetBase }}/hero-graduation-cap.jpg"
                      width="205"
                      alt="Graduation cap and diploma"
                      style="display:block;width:205px;max-width:100%;height:auto;border:0;border-radius:12px;margin:0 auto;"
                    />
                  </td>
                  <td class="stack-col" valign="middle" style="padding-left:8px;">
                    <h1 style="margin:0 0 8px;font-family:Georgia,'Times New Roman',serif;font-size:30px;line-height:1.15;font-weight:700;letter-spacing:-0.02em;color:#0c1524;">
                      {{ $heroTitle }}
                    </h1>
                    <p style="margin:0;font-size:14px;line-height:1.55;color:#575046;">
                      {{ $heroSubtitle }}
                    </p>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Inner Elevated Notification Card -->
          <tr>
            <td style="padding:26px 26px 18px;background-color:#ffffff;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#ffffff;border:1px solid #ebe6dc;border-radius:18px;box-shadow:0 4px 18px rgba(12,21,36,0.04);">
                <tr>
                  <td style="padding:24px 24px 26px;">

                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:18px;">
                      <tr>
                        <td valign="middle">
                          <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                              <td width="38" valign="middle">
                                <img
                                  src="{{ $assetBase }}/{{ $badgeIcon ?? 'bell-badge.png' }}"
                                  width="34"
                                  height="34"
                                  alt=""
                                  style="display:block;width:34px;height:34px;border-radius:50%;background-color:#fce27a;border:0;"
                                />
                              </td>
                              <td valign="middle" style="padding-left:10px;font-size:15px;font-weight:700;color:#0c1524;">
                                {{ $badgeLabel ?? 'Notification' }}
                              </td>
                            </tr>
                          </table>
                        </td>
                        <td align="right" valign="middle">
                          <span style="display:inline-block;background-color:#f4f1eb;color:#625b50;font-size:12px;font-weight:600;padding:6px 13px;border-radius:999px;white-space:nowrap;">
                            {{ $timestampLabel }}
                          </span>
                        </td>
                      </tr>
                    </table>

                    @yield('card-content')

                    @if (! empty($actionUrl) && ! empty($buttonText))
                      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:22px 0;">
                        <tr>
                          <td style="height:1px;line-height:1px;background-color:#ede9e0;font-size:0;">&nbsp;</td>
                        </tr>
                      </table>

                      <table role="presentation" align="center" cellpadding="0" cellspacing="0" border="0">
                        <tr>
                          <td align="center" style="background-color:#fce27a;border-radius:999px;">
                            <a
                              href="{{ $actionUrl }}"
                              style="display:inline-block;padding:13px 34px;font-size:14px;font-weight:700;color:#0c1524;text-decoration:none;border-radius:999px;"
                            >
                              {{ $buttonText }} &rarr;
                            </a>
                          </td>
                        </tr>
                      </table>
                    @endif

                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Rounded Warm-Cream Footer Card -->
          <tr>
            <td style="padding:6px 26px 24px;background-color:#ffffff;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f7f4ee;border-radius:16px;">
                <tr>
                  <td style="padding:18px 20px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                      <tr>
                        <td class="stack-col" width="46%" valign="middle" style="padding-right:14px;">
                          <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                              <td width="36" valign="middle">
                                <img
                                  src="{{ $assetBase }}/cap-badge.png"
                                  width="32"
                                  height="32"
                                  alt="MGJ"
                                  style="display:block;width:32px;height:32px;border-radius:50%;background-color:#fce27a;border:0;"
                                />
                              </td>
                              <td valign="middle" style="padding-left:10px;">
                                <div style="font-family:Georgia,'Times New Roman',serif;font-size:15px;font-weight:700;color:#0c1524;">
                                  My Graduation Journey
                                </div>
                                <div style="font-size:11px;color:#625b50;margin-top:2px;">
                                  Your journey. Our support.
                                </div>
                              </td>
                            </tr>
                          </table>
                        </td>
                        <td class="stack-col footer-divider" width="54%" valign="middle" style="border-left:1px solid #e2ddd3;padding-left:16px;font-size:11px;line-height:1.6;color:#625b50;">
                          If you didn&rsquo;t request this email, you can safely ignore it.<br />
                          &copy; {{ now()->year }} My Graduation Journey. All rights reserved.
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>

              <p style="margin:14px 0 0;text-align:center;font-size:11px;color:#7c7468;">
                <a href="{{ $siteUrl }}/" style="color:#625b50;text-decoration:none;font-weight:600;">Visit Website</a>
                &nbsp;&middot;&nbsp;
                <a href="{{ $siteUrl }}/privacy-policy" style="color:#625b50;text-decoration:none;font-weight:600;">Privacy Policy</a>
                &nbsp;&middot;&nbsp;
                <a href="{{ $siteUrl }}/donation-policy" style="color:#625b50;text-decoration:none;font-weight:600;">Donation Policy</a>
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>

</body>
</html>
