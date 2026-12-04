Hello{{ $donation->donor_name && ! $donation->is_anonymous ? ' ' . $donation->donor_name : '' }},

Here is an update on your contribution to My Graduation Journey.

Reference Code: {{ $donation->reference_code }}
@if ($donation->expenseCategory)
Preferred Category: {{ $donation->expenseCategory->name }}
@endif
@if ($donation->status === \App\Enums\DonationStatus::Verified)
Status: Payment Verified
Verified Amount: PHP {{ number_format((float) $donation->verified_amount, 2) }}

Thank you sincerely for supporting my graduation journey. Your verified contribution is now reflected in the fundraising total.
@elseif ($donation->status === \App\Enums\DonationStatus::Rejected)
Status: Submission Rejected
Reason: {{ $donation->rejection_reason }}

If you believe this was in error, please reach out using the contact details listed on the website and include your reference code.
@elseif ($donation->status === \App\Enums\DonationStatus::Refunded)
Status: Refunded
Reason: {{ $donation->refund_reason }}

This refund has been recorded and the fundraising net total has been updated accordingly.
@endif
