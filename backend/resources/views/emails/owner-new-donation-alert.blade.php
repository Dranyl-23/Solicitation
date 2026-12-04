A new donation payment proof has been submitted on My Graduation Journey and is awaiting your manual verification.

Reference Code: {{ $donation->reference_code }}
Submitted Amount: PHP {{ number_format((float) $donation->submitted_amount, 2) }}
Payment Channel: {{ $submission->method_name_snapshot }}
Preferred Category: {{ $donation->expenseCategory?->name ?? 'Where needed most (General Fund)' }}
@if ($submission->transaction_date)
Transfer Date: {{ $submission->transaction_date->format('M d, Y') }}
@endif
Submitted At (PHT): {{ $submission->submitted_at->timezone('Asia/Manila')->format('M d, Y g:i A') }} PHT

Please sign in to the private Owner Portal to inspect the receipt and verify against your actual receiving account before approving.
