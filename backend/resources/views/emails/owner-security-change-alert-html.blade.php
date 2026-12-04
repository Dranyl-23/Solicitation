@extends('emails.layout', [
    'emailTitle' => "Security Alert — {$eventTitle}",
    'timestampLabel' => now('Asia/Manila')->format('M j, Y · g:i A') . ' PHT',
    'actionUrl' => rtrim((string) config('app.frontend_url', config('app.url')), '/') . $adminPath,
    'buttonText' => 'Review Audit Logs',
])

@section('card-content')
  <p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#991b1b;">
    Security Alert
  </p>

  <h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;font-weight:700;letter-spacing:-0.02em;color:#0b0b0c;">
    {{ $eventTitle }}
  </h1>

  <p style="margin:0 0 18px;font-size:15px;line-height:1.65;color:#444849;">
    A sensitive account configuration change was recorded on <strong>My Graduation Journey</strong> for <strong>{{ $targetLabel }}</strong>.
    If you did not make this change, sign in immediately, restore your payment details, and change your owner password to revoke all other sessions.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f5f5f5;border-radius:14px;margin-bottom:16px;">
    <tr>
      <td style="padding:14px 18px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;line-height:1.65;color:#0b0b0c;">
          <tr>
            <td style="padding:2px 0;color:#55595a;width:36%;">Action</td>
            <td style="padding:2px 0;font-family:'Courier New',Courier,monospace;font-weight:700;">{{ $actionCode }}</td>
          </tr>
          <tr>
            <td style="padding:2px 0;color:#55595a;">Actor Account</td>
            <td style="padding:2px 0;font-weight:600;">{{ $actorEmail }}</td>
          </tr>
          <tr>
            <td style="padding:2px 0;color:#55595a;">IP Address</td>
            <td style="padding:2px 0;font-family:'Courier New',Courier,monospace;">{{ $ipAddress ?: 'Unknown' }}</td>
          </tr>
          <tr>
            <td style="padding:2px 0;color:#55595a;">Time (PHT)</td>
            <td style="padding:2px 0;">{{ now('Asia/Manila')->format('M d, Y g:i A') }} PHT</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  @if (count($changes) > 0)
    <p style="margin:0 0 8px;font-size:12px;font-weight:700;letter-spacing:0.05em;text-transform:uppercase;color:#55595a;">
      Recorded Changes
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#ffffff;border:1px solid #e5e7eb;border-radius:12px;">
      @foreach ($changes as $change)
        <tr>
          <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;font-size:13px;line-height:1.5;color:#0b0b0c;">
            <div style="font-weight:700;margin-bottom:2px;">{{ $change['field'] }}</div>
            <div style="color:#6b7280;font-family:'Courier New',Courier,monospace;font-size:12px;word-break:break-word;">
              Before: {{ $change['before'] }}
            </div>
            <div style="color:#0b0b0c;font-family:'Courier New',Courier,monospace;font-size:12px;font-weight:600;word-break:break-word;">
              After: {{ $change['after'] }}
            </div>
          </td>
        </tr>
      @endforeach
    </table>
  @endif
@endsection
