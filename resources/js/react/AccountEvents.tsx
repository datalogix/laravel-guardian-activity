import { Link, router } from "@inertiajs/react";
import { useState } from "react";
import Button from "./components/Button";
import AuthenticatedLayout from "./components/AuthenticatedLayout";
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

interface Props {
    events: AccountEventEntry[];
    nextCursor: number | null;
    updatePasswordUrl: string | null;
    status: string | null;
}

export default function AccountEvents({
    events,
    nextCursor,
    updatePasswordUrl,
    status,
}: Props) {
    const t = useTranslator();
    const [loading, setLoading] = useState(false);

    // `events` is merged on the server: the next page is added to those shown.
    const loadMore = () =>
        router.reload({
            data: { before: nextCursor },
            only: ["events", "nextCursor"],
            preserveUrl: true,
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });

    return (
        <AuthenticatedLayout
            title={t("Account activity")}
            description={t("What happened to your account.")}
            status={status}
            wide
        >
            {events.length === 0 ? (
                <p className="text-sm text-zinc-600 dark:text-zinc-400">
                    {t("Nothing happened to your account yet.")}
                </p>
            ) : (
                <ul className="divide-y divide-zinc-200 dark:divide-zinc-700">
                    {events.map((event) => (
                        <li
                            key={event.id}
                            className="flex items-start justify-between gap-4 py-3 text-sm"
                        >
                            <div>
                                <p
                                    className={`font-medium ${event.failure ? "text-red-600 dark:text-red-400" : "text-zinc-900 dark:text-zinc-100"}`}
                                >
                                    {event.description}
                                </p>
                                <p className="text-zinc-600 dark:text-zinc-400">
                                    {event.device ?? t("Unknown device")} ·{" "}
                                    {event.ip_address ?? t("Unknown IP")}
                                    {event.location && ` · ${event.location}`}
                                </p>
                            </div>

                            {event.time && (
                                <time
                                    title={event.time.at}
                                    className="shrink-0 text-zinc-600 dark:text-zinc-400"
                                >
                                    {event.time.ago}
                                </time>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {nextCursor !== null && (
                <div className="mt-4">
                    <Button
                        variant="secondary"
                        processing={loading}
                        onClick={loadMore}
                    >
                        {t("Load more")}
                    </Button>
                </div>
            )}

            {updatePasswordUrl && (
                <p className="mt-6 text-sm text-zinc-600 dark:text-zinc-400">
                    {t("Don't recognize something?")}{" "}
                    <Link
                        href={updatePasswordUrl}
                        className="font-medium text-zinc-900 underline underline-offset-4 hover:no-underline dark:text-zinc-100"
                    >
                        {t("Change your password")}
                    </Link>
                </p>
            )}
        </AuthenticatedLayout>
    );
}
