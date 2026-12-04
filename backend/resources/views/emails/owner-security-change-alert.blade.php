[SECURITY ALERT] {{ $eventTitle }}

Target: {{ $targetLabel }}
Action: {{ $actionCode }}
Actor: {{ $actorEmail }}
IP Address: {{ $ipAddress ?: 'Unknown' }}
Time (PHT): {{ now('Asia/Manila')->format('M d, Y g:i A') }} PHT

@if (count($changes) > 0)
Recorded Changes:
@foreach ($changes as $change)
- {{ $change['field'] }}:
  Before: {{ $change['before'] }}
  After:  {{ $change['after'] }}
@endforeach
@endif

If you did not make this change, sign in immediately at {{ rtrim((string) config('app.frontend_url', config('app.url')), '/') . $adminPath }}, restore your receiving payment details, and change your owner password to revoke all other sessions.
