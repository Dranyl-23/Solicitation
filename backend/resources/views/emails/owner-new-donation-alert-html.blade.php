@extends('emails.layout', [
    'emailTitle' => "New Entry to Review — {$donation->reference_code}",
    'timestampLabel' => ($submission->submitted_at ?? now())->timezone('Asia/Manila')->format('M j, Y · g:i A') . ' PHT',
    'actionUrl' => rtrim((string) config('app.frontend_url', config('app.url')), '/') . '/admin/donations/' . $donation->id,
    'buttonText' => 'Open Dashboard Entry',
])

@section('card-content')
  <p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#166534;">
    Owner Notification
  </p>

  <h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;font-weight:700;letter-spacing:-0.02em;color:#0b0b0c;">
    New entry ready for manual review
  </h1>

  <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#444849;">
    A new contribution record was logged on My Graduation Journey and is waiting for your review in the dashboard.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f5f5f5;border-radius:14px;">
    <tr>
      <td style="padding:16px 18px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.65;color:#0b0b0c;">
          <tr>
            <td style="padding:3px 0;color:#55595a;width:42%;">Reference Code</td>
            <td style="padding:3px 0;font-family:'Courier New',Courier,monospace;font-weight:700;">{{ $donation->reference_code }}</td>
          </tr>
          <tr>
            <td style="padding:3px 0;color:#55595a;">Submitted Amount</td>
            <td style="padding:3px 0;font-weight:700;">PHP {{ number_format((float) $donation->submitted_amount, 2) }}</td>
          </tr>
          <tr>
            <td style="padding:3px 0;color:#55595a;">Channel</td>
            <td style="padding:3px 0;font-weight:600;">{{ $submission->method_name_snapshot }}</td>
          </tr>
          <tr>
            <td style="padding:3px 0;color:#55595a;">Preferred Category</td>
            <td style="padding:3px 0;font-weight:600;">{{ $donation->expenseCategory?->name ?? 'Where needed most (General Fund)' }}</td>
          </tr>
          @if ($submission->transaction_date)
            <tr>
              <td style="padding:3px 0;color:#55595a;">Transfer Date</td>
              <td style="padding:3px 0;">{{ $submission->transaction_date->format('M d, Y') }}</td>
            </tr>
          @endif
          <tr>
            <td style="padding:3px 0;color:#55595a;">Submitted At</td>
            <td style="padding:3px 0;">{{ ($submission->submitted_at ?? now())->timezone('Asia/Manila')->format('M d, Y g:i A') }} PHT</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
@endsection
