@extends('emails.layout', [
    'emailTitle' => "New Donation Proof Awaiting Verification ({$donation->reference_code})",
    'previewText' => "New payment proof submitted ({$donation->reference_code}) for PHP " . number_format((float) $donation->submitted_amount, 2) . '.',
    'heroTitle' => 'New proof to review',
    'heroSubtitle' => 'A supporter submitted payment evidence awaiting your verification.',
    'badgeLabel' => 'Owner Notification',
    'badgeIcon' => 'bell-badge.png',
    'timestampLabel' => ($submission->submitted_at ?? now())->timezone('Asia/Manila')->format('M j, Y · g:i A') . ' PHT',
    'actionUrl' => rtrim((string) config('app.frontend_url', config('app.url')), '/') . '/admin/donations/' . $donation->id,
    'buttonText' => 'Open Receipt Review',
])

@section('card-content')
  <h2 style="margin:0 0 14px;font-size:19px;line-height:1.35;font-weight:700;letter-spacing:-0.01em;color:#0c1524;">
    New Donation Proof Awaiting Verification
  </h2>

  <p style="margin:0 0 18px;font-size:15px;line-height:1.68;color:#3d4554;">
    A new donation payment proof has been submitted on My Graduation Journey. Sign in to the private Owner Portal to inspect the receipt and verify the actual funds in your receiving account before approving.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#fbf8f1;border:1px solid #efe8d8;border-radius:12px;">
    <tr>
      <td style="padding:14px 16px;">
        <p style="margin:0 0 10px;font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#8a651f;">
          Submission Details
        </p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.6;color:#172b45;">
          <tr>
            <td style="padding:3px 0;color:#625b50;width:44%;">Reference Code</td>
            <td style="padding:3px 0;font-family:'Courier New',Courier,monospace;font-weight:700;">{{ $donation->reference_code }}</td>
          </tr>
          <tr>
            <td style="padding:3px 0;color:#625b50;">Submitted Amount</td>
            <td style="padding:3px 0;font-weight:700;">PHP {{ number_format((float) $donation->submitted_amount, 2) }}</td>
          </tr>
          <tr>
            <td style="padding:3px 0;color:#625b50;">Payment Channel</td>
            <td style="padding:3px 0;font-weight:600;">{{ $submission->method_name_snapshot }}</td>
          </tr>
          <tr>
            <td style="padding:3px 0;color:#625b50;">Submitted At</td>
            <td style="padding:3px 0;">{{ ($submission->submitted_at ?? now())->timezone('Asia/Manila')->format('M d, Y g:i A') }} PHT</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
@endsection
