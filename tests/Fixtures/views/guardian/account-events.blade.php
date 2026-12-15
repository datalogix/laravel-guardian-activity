<div>
    <x-guardian::slot place="account-events.top" />
    <x-guardian::slot place="account-events.before" />
    guardian test page: account-events
    @foreach ($events as $event) {{ $event['type'] }} @endforeach
    next: {{ $next ?? 'none' }} change: {{ $updatePasswordUrl ?? 'none' }}
    <x-guardian::slot place="account-events.after" />
</div>
