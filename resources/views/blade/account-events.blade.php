<x-guardian::card
    page="account-events"
    :title="__('Account activity')"
    :description="__('What happened to your account.')"
    wide
>
    @if (count($events) === 0)
        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Nothing happened to your account yet.') }}</p>
    @else
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach ($events as $event)
                <li
                    wire:key="account-event-{{ $event['id'] }}"
                    class="flex items-start justify-between gap-4 py-3 text-sm"
                >
                    <div>
                        <p @class([
                            'font-medium',
                            'text-red-600 dark:text-red-400' => $event['failure'] ?? false,
                            'text-zinc-900 dark:text-zinc-100' => ! ($event['failure'] ?? false),
                        ])>
                            {{ $event['description'] }}
                        </p>
                        <p class="text-zinc-600 dark:text-zinc-400">
                            {{ $event['device'] ?? __('Unknown device') }} · {{ $event['ip_address'] ?? __('Unknown IP') }}
                            @if (filled($event['location'] ?? null)) ·{{ $event['location'] }}@endif
                        </p>
                    </div>

                    @if (filled($event['time'] ?? null))
                        <time
                            title="{{ $event['time']['at'] }}"
                            class="shrink-0 text-zinc-600 dark:text-zinc-400"
                        >{{ $event['time']['ago'] }}</time>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($next !== null)
        <div class="mt-4">
            <x-guardian::button variant="secondary" wire:click="loadMore">{{ __('Load more') }}</x-guardian::button>
        </div>
    @endif

    @if ($updatePasswordUrl)
        <p class="mt-6 text-sm text-zinc-600 dark:text-zinc-400">
            {{ __("Don't recognize something?") }}
            <x-guardian::link :href="$updatePasswordUrl">{{ __('Change your password') }}</x-guardian::link>
        </p>
    @endif
</x-guardian::card>
