Thank you for submitting your payment proof to My Graduation Journey.

Reference Code: {{ $donation->reference_code }}
Submitted Amount: PHP {{ number_format((float) $donation->submitted_amount, 2) }}
Payment Channel: {{ $submission->method_name_snapshot }}
@if ($donation->expenseCategory)
Preferred Category: {{ $donation->expenseCategory->name }}
@endif
Current Status: Awaiting Verification

Please note that your submission has not yet been counted toward the fundraising total. Once the transfer is confirmed against the receiving account, you will receive an updated status notification.
