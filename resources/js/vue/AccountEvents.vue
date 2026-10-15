<script setup lang="ts">
import SignedInLayout from './components/SignedInLayout.vue'
import { useTranslator } from './components/translate'

interface HumanTime {
    ago: string
    at: string
}

interface AccountEventEntry {
    id: number
    type: string
    description: string
    failure: boolean
    device: string | null
    ip_address: string | null
    time: HumanTime | null
}

const t = useTranslator()

defineProps<{
    events: AccountEventEntry[]
    status: string | null
}>()
</script>

<template>
    <SignedInLayout
        :title="t('Account activity')"
        :description="t('What happened to your account. If you don\'t recognize something, change your password.')"
        :status="status"
        wide
    >
        <p v-if="events.length === 0" class="text-sm text-zinc-600 dark:text-zinc-400">
            {{ t('Nothing happened to your account yet.') }}
        </p>

        <ul v-else class="divide-y divide-zinc-200 dark:divide-zinc-700">
            <li v-for="event in events" :key="event.id" class="flex items-start justify-between gap-4 py-3 text-sm">
                <div>
                    <p class="font-medium" :class="event.failure ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100'">
                        {{ event.description }}
                    </p>
                    <p class="text-zinc-600 dark:text-zinc-400">
                        {{ event.device ?? t('Unknown device') }} · {{ event.ip_address ?? t('Unknown IP') }}
                    </p>
                </div>

                <time v-if="event.time" :title="event.time.at" class="shrink-0 text-zinc-600 dark:text-zinc-400">{{ event.time.ago }}</time>
            </li>
        </ul>
    </SignedInLayout>
</template>
