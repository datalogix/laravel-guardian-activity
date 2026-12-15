<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import { ref } from "vue";
import Button from "./components/Button.vue";
import AuthenticatedLayout from "./components/AuthenticatedLayout.vue";
import { useTranslator } from "./components/useTranslator";

interface HumanTime {
    ago: string;
    at: string;
}

interface AccountEventEntry {
    id: number;
    type: string;
    description: string;
    failure: boolean;
    device: string | null;
    ip_address: string | null;
    location: string | null;
    time: HumanTime | null;
}

const t = useTranslator();

const props = defineProps<{
    events: AccountEventEntry[];
    nextCursor: number | null;
    updatePasswordUrl: string | null;
    status: string | null;
}>();

const loading = ref(false);

// `events` is merged on the server: the next page is added to those shown.
function loadMore() {
    router.reload({
        data: { before: props.nextCursor },
        only: ["events", "nextCursor"],
        preserveUrl: true,
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });
}
</script>

<template>
    <AuthenticatedLayout
        :title="t('Account activity')"
        :description="t('What happened to your account.')"
        :status="status"
        wide
    >
        <p
            v-if="events.length === 0"
            class="text-sm text-zinc-600 dark:text-zinc-400"
        >
            {{ t("Nothing happened to your account yet.") }}
        </p>

        <ul v-else class="divide-y divide-zinc-200 dark:divide-zinc-700">
            <li
                v-for="event in events"
                :key="event.id"
                class="flex items-start justify-between gap-4 py-3 text-sm"
            >
                <div>
                    <p
                        class="font-medium"
                        :class="
                            event.failure
                                ? 'text-red-600 dark:text-red-400'
                                : 'text-zinc-900 dark:text-zinc-100'
                        "
                    >
                        {{ event.description }}
                    </p>
                    <p class="text-zinc-600 dark:text-zinc-400">
                        {{ event.device ?? t("Unknown device") }} ·
                        {{ event.ip_address ?? t("Unknown IP")
                        }}<template v-if="event.location">
                            · {{ event.location }}</template
                        >
                    </p>
                </div>

                <time
                    v-if="event.time"
                    :title="event.time.at"
                    class="shrink-0 text-zinc-600 dark:text-zinc-400"
                    >{{ event.time.ago }}</time
                >
            </li>
        </ul>

        <div v-if="nextCursor !== null" class="mt-4">
            <Button
                variant="secondary"
                :processing="loading"
                @click="loadMore"
                >{{ t("Load more") }}</Button
            >
        </div>

        <p
            v-if="updatePasswordUrl"
            class="mt-6 text-sm text-zinc-600 dark:text-zinc-400"
        >
            {{ t("Don't recognize something?") }}
            <Link
                :href="updatePasswordUrl"
                class="font-medium text-zinc-900 underline underline-offset-4 hover:no-underline dark:text-zinc-100"
            >
                {{ t("Change your password") }}
            </Link>
        </p>
    </AuthenticatedLayout>
</template>
