<div class="space-y-6">
    <x-guardian::slot place="account-events.top" />

    <tk:section
        :title="__('Account activity')"
        :subtitle="__('What happened to your account.')"
        :separator="false"
        title:level="1"
    >
        <x-guardian::slot place="account-events.before" />

        @if (count($events) === 0)
            <tk:empty size="sm" :title="__('Nothing happened to your account yet.')" />
        @else
            <tk:timeline>
                @foreach ($events as $event)
                    <tk:timeline.item
                        wire:key="account-event-{{ $event['id'] }}"
                        :title="$event['description']"
                        :color="($event['failure'] ?? false) ? 'red' : null"
                        :title:color="($event['failure'] ?? false) ? 'red' : null"
                        :description="($event['device'] ?? __('Unknown device')).' · '.($event['ip_address'] ?? __('Unknown IP')).(filled($event['location'] ?? null) ? ' · '.$event['location'] : '')"
                    >
                        @if (filled($event['time'] ?? null))
                            <tk:text size="sm" variant="subtle">
                                <tk:time
                                    :value="$event['created_at']"
                                    :title="$event['time']['at']"
                                >{{ $event['time']['ago'] }}</tk:time>
                            </tk:text>
                        @endif
                    </tk:timeline.item>
                @endforeach
            </tk:timeline>
        @endif

        @if ($next !== null || $updatePasswordUrl)
            <div class="space-y-4">
                @if ($next !== null)
                    <tk:button wire:click="loadMore" variant="ghost" :label="__('Load more')" />
                @endif

                @if ($updatePasswordUrl)
                    <tk:text>
                        {{ __("Don't recognize something?") }}
                        <tk:link :href="$updatePasswordUrl" :label="__('Change your password')" />
                    </tk:text>
                @endif
            </div>
        @endif
    </tk:section>

    <x-guardian::slot place="account-events.after" />
</div>
