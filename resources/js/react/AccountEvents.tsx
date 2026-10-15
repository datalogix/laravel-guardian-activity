import SignedInLayout from './components/SignedInLayout'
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

interface Props {
    events: AccountEventEntry[]
    status: string | null
}

export default function AccountEvents({ events, status }: Props) {
    const t = useTranslator()

    return (
        <SignedInLayout
            title={t('Account activity')}
            description={t("What happened to your account. If you don't recognize something, change your password.")}
            status={status}
            wide
        >
            {events.length === 0 ? (
                <p className="text-sm text-zinc-600 dark:text-zinc-400">{t('Nothing happened to your account yet.')}</p>
            ) : (
                <ul className="divide-y divide-zinc-200 dark:divide-zinc-700">
                    {events.map((event) => (
                        <li key={event.id} className="flex items-start justify-between gap-4 py-3 text-sm">
                            <div>
                                <p
                                    className={`font-medium ${event.failure ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100'}`}
                                >
                                    {event.description}
                                </p>
                                <p className="text-zinc-600 dark:text-zinc-400">
                                    {event.device ?? t('Unknown device')} · {event.ip_address ?? t('Unknown IP')}
                                </p>
                            </div>

                            {event.time && (
                                <time title={event.time.at} className="shrink-0 text-zinc-600 dark:text-zinc-400">
                                    {event.time.ago}
                                </time>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </SignedInLayout>
    )
}
