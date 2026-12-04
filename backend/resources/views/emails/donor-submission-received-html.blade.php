@extends('emails.layout', [
    'emailTitle' => "Record Received — {$donation->reference_code}",
    'timestampLabel' => ($submission->submitted_at ?? now())->timezone('Asia/Manila')->format('M j, Y · g:i A') . ' PHT',
    'actionUrl' => rtrim((string) config('app.frontend_url', config('app.url')), '/') . '/',
    'buttonText' => 'View Progress',
])

@section('card-content')
  <p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#166534;">
    Awaiting Verification
  </p>

  <h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;font-weight:700;letter-spacing:-0.02em;color:#0b0b0c;">
    Thank you — your record has been received
  </h1>

  <p style="margin:0 0 12px;font-size:15px;line-height:1.65;color:#2c2f30;">
    Hello{{ $donation->donor_name && ! $donation->is_anonymous ? ' ' . $donation->donor_name : '' }},
  </p>

  <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#444849;">
    Thank you for your support toward my graduation journey. Your submission is currently logged as <strong>Awaiting Verification</strong> and will be reflected in the public progress summary once reviewed manually.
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
          @if ($donation->expenseCategory)
            <tr>
              <td style="padding:3px 0;color:#55595a;">Preferred Category</td>
              <td style="padding:3px 0;font-weight:600;">{{ $donation->expenseCategory->name }}</td>
            </tr>
          @endif
          <tr>
            <td style="padding:3px 0;color:#55595a;">Status</td>
            <td style="padding:3px 0;font-weight:700;color:#92400e;">Awaiting Verification</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
@endsection
