@php
    $isVerified = $donation->status === \App\Enums\DonationStatus::Verified;
    $isRejected = $donation->status === \App\Enums\DonationStatus::Rejected;
    $isRefunded = $donation->status === \App\Enums\DonationStatus::Refunded;

    $badgeLabel = $isVerified
        ? 'Payment Verified'
        : ($isRejected ? 'Could Not Be Confirmed' : ($isRefunded ? 'Refund Recorded' : 'Status Update'));
    $eventTime = $donation->verified_at ?? $donation->rejected_at ?? $donation->refunded_at ?? now();
@endphp
@extends('emails.layout', [
    'emailTitle' => "{$badgeLabel} — {$donation->reference_code}",
    'timestampLabel' => $eventTime->timezone('Asia/Manila')->format('M j, Y · g:i A') . ' PHT',
    'actionUrl' => rtrim((string) config('app.frontend_url', config('app.url')), '/') . '/',
    'buttonText' => 'View Progress',
])

@section('card-content')
  <p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:{{ $isVerified ? '#166534' : ($isRejected ? '#991b1b' : '#334155') }};">
    {{ $badgeLabel }}
  </p>

  <h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;font-weight:700;letter-spacing:-0.02em;color:#0b0b0c;">
    @if ($isVerified)
      Thank you — your contribution is confirmed
    @elseif ($isRejected)
      Update on your recent submission
    @elseif ($isRefunded)
      Refund recorded on your contribution
    @else
      Contribution status update
    @endif
  </h1>

  <p style="margin:0 0 12px;font-size:15px;line-height:1.65;color:#2c2f30;">
    Hello{{ $donation->donor_name && ! $donation->is_anonymous ? ' ' . $donation->donor_name : '' }},
  </p>

  <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#444849;">
    @if ($isVerified)
      Thank you sincerely for supporting my graduation journey. Your contribution has been confirmed and is now included in the graduation progress summary.
    @elseif ($isRejected)
      We were unable to confirm your recent submission. If you believe this was a mistake, simply reply to this email with your reference code so we can check it together.
    @elseif ($isRefunded)
      A full refund has been recorded for your contribution, and the graduation progress summary has been updated accordingly.
    @else
      Here is the latest update on your contribution to My Graduation Journey.
    @endif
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
            <td style="padding:3px 0;color:#55595a;">Status</td>
            <td style="padding:3px 0;font-weight:700;color:{{ $isVerified ? '#166534' : ($isRejected ? '#991b1b' : '#334155') }};">
              {{ $badgeLabel }}
            </td>
          </tr>
          @if ($isVerified && $donation->verified_amount !== null)
            <tr>
              <td style="padding:3px 0;color:#55595a;">Confirmed Amount</td>
              <td style="padding:3px 0;font-weight:700;color:#166534;">PHP {{ number_format((float) $donation->verified_amount, 2) }}</td>
            </tr>
          @endif
          @if ($donation->expenseCategory)
            <tr>
              <td style="padding:3px 0;color:#55595a;">Preferred Category</td>
              <td style="padding:3px 0;font-weight:600;">{{ $donation->expenseCategory->name }}</td>
            </tr>
          @endif
          @if ($isRejected && $donation->rejection_reason)
            <tr>
              <td style="padding:3px 0;color:#55595a;vertical-align:top;">Note</td>
              <td style="padding:3px 0;">{{ $donation->rejection_reason }}</td>
            </tr>
          @endif
          @if ($isRefunded && $donation->refund_reason)
            <tr>
              <td style="padding:3px 0;color:#55595a;vertical-align:top;">Note</td>
              <td style="padding:3px 0;">{{ $donation->refund_reason }}</td>
            </tr>
          @endif
        </table>
      </td>
    </tr>
  </table>
@endsection
