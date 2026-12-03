@php
    $isVerified = $donation->status === \App\Enums\DonationStatus::Verified;
    $isRejected = $donation->status === \App\Enums\DonationStatus::Rejected;
    $isRefunded = $donation->status === \App\Enums\DonationStatus::Refunded;

    $heroTitle = $isVerified
        ? 'Payment verified!'
        : ($isRefunded ? 'Refund recorded' : 'Submission update');
    $heroSubtitle = $isVerified
        ? 'Your kindness is now reflected in the graduation progress.'
        : 'Here is the latest update regarding your recent submission.';
    $badgeLabel = $isVerified
        ? 'Payment Verified'
        : ($isRejected ? 'Submission Rejected' : ($isRefunded ? 'Refunded' : 'Status Update'));
    $badgeIcon = $isVerified ? 'check-badge.png' : 'bell-badge.png';
    $eventTime = $donation->verified_at ?? $donation->rejected_at ?? $donation->refunded_at ?? now();
@endphp
@extends('emails.layout', [
    'emailTitle' => "{$badgeLabel} ({$donation->reference_code})",
    'previewText' => "Update on your contribution ({$donation->reference_code}): {$badgeLabel}.",
    'heroTitle' => $heroTitle,
    'heroSubtitle' => $heroSubtitle,
    'badgeLabel' => $badgeLabel,
    'badgeIcon' => $badgeIcon,
    'timestampLabel' => $eventTime->timezone('Asia/Manila')->format('M j, Y · g:i A') . ' PHT',
    'actionUrl' => rtrim((string) config('app.frontend_url', config('app.url')), '/') . '/',
    'buttonText' => 'View Progress',
])

@section('card-content')
  <h2 style="margin:0 0 14px;font-size:19px;line-height:1.35;font-weight:700;letter-spacing:-0.01em;color:#0c1524;">
    @if ($isVerified)
      Thank You for Supporting My Graduation
    @elseif ($isRejected)
      Your Payment Proof Could Not Be Verified
    @elseif ($isRefunded)
      Full Refund Recorded on Your Contribution
    @else
      Contribution Status Update
    @endif
  </h2>

  <p style="margin:0 0 10px;font-size:15px;line-height:1.68;color:#2b3445;">
    Hello{{ $donation->donor_name && ! $donation->is_anonymous ? ' ' . $donation->donor_name : '' }},
  </p>

  <p style="margin:0 0 18px;font-size:15px;line-height:1.68;color:#3d4554;">
    @if ($isVerified)
      Thank you sincerely for supporting my graduation journey. Your transfer has been confirmed against the receiving account and is now reflected in the public fundraising total.
    @elseif ($isRejected)
      We were unable to verify your recent payment proof submission. If you believe this was in error, please reply or reach out using the contact details on the website and include your reference code.
    @elseif ($isRefunded)
      A full refund has been recorded for your verified contribution, and the public net fundraising total has been updated accordingly.
    @else
      Here is an update on your contribution to My Graduation Journey.
    @endif
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#fbf8f1;border:1px solid #efe8d8;border-radius:12px;">
    <tr>
      <td style="padding:14px 16px;">
        <p style="margin:0 0 10px;font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#8a651f;">
          Contribution Record
        </p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.6;color:#172b45;">
          <tr>
            <td style="padding:3px 0;color:#625b50;width:44%;">Reference Code</td>
            <td style="padding:3px 0;font-family:'Courier New',Courier,monospace;font-weight:700;">{{ $donation->reference_code }}</td>
          </tr>
          <tr>
            <td style="padding:3px 0;color:#625b50;">Status</td>
            <td style="padding:3px 0;font-weight:700;color:{{ $isVerified ? '#166534' : ($isRejected ? '#991b1b' : '#334155') }};">
              {{ $badgeLabel }}
            </td>
          </tr>
          @if ($isVerified && $donation->verified_amount !== null)
            <tr>
              <td style="padding:3px 0;color:#625b50;">Verified Amount</td>
              <td style="padding:3px 0;font-weight:700;color:#166534;">PHP {{ number_format((float) $donation->verified_amount, 2) }}</td>
            </tr>
          @endif
          @if ($isRejected && $donation->rejection_reason)
            <tr>
              <td style="padding:3px 0;color:#625b50;vertical-align:top;">Reason</td>
              <td style="padding:3px 0;">{{ $donation->rejection_reason }}</td>
            </tr>
          @endif
          @if ($isRefunded && $donation->refund_reason)
            <tr>
              <td style="padding:3px 0;color:#625b50;vertical-align:top;">Reason</td>
              <td style="padding:3px 0;">{{ $donation->refund_reason }}</td>
            </tr>
          @endif
        </table>
      </td>
    </tr>
  </table>
@endsection
