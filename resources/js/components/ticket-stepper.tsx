import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

const stages = [
    { key: 'open', label: 'Dibuat' },
    { key: 'in_progress', label: 'Sedang Ditangani' },
    { key: 'resolved', label: 'Selesai' },
    { key: 'closed', label: 'Ditutup' },
] as const;

const statusIndex: Record<string, number> = {
    open: 0,
    in_progress: 1,
    pending: 1,
    resolved: 2,
    closed: 3,
};

/**
 * Stepper empat tahap sesuai design.md §4.6. Pending tetap berada di tahap
 * "Sedang Ditangani" dengan aksen amber.
 */
export function TicketStepper({
    status,
    className,
}: {
    status: string;
    className?: string;
}) {
    const currentIndex = statusIndex[status] ?? 0;
    const isWaiting = status === 'pending';

    return (
        <ol
            aria-label="Tahapan tiket"
            className={cn('flex w-full items-start', className)}
        >
            {stages.map((stage, index) => {
                const isDone = index < currentIndex;
                const isCurrent = index === currentIndex;
                const waiting = isCurrent && isWaiting;

                return (
                    <li
                        key={stage.key}
                        className="flex min-w-0 flex-1 flex-col"
                        aria-current={isCurrent ? 'step' : undefined}
                    >
                        <div className="flex items-center">
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'flex size-6 shrink-0 items-center justify-center rounded-full border-2 text-[10px] font-semibold transition-colors duration-200',
                                    isDone &&
                                        'border-primary bg-primary text-primary-foreground',
                                    isCurrent &&
                                        !waiting &&
                                        'border-primary bg-card text-primary ring-4 ring-primary/15',
                                    waiting &&
                                        'border-amber-500 bg-card text-amber-600 ring-4 ring-amber-500/15 dark:text-amber-400',
                                    !isDone &&
                                        !isCurrent &&
                                        'border-border bg-muted text-quiet',
                                )}
                            >
                                {isDone ? (
                                    <Check
                                        className="size-3.5"
                                        strokeWidth={3}
                                    />
                                ) : (
                                    <span className="size-1.5 rounded-full bg-current" />
                                )}
                            </span>

                            {index < stages.length - 1 && (
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'mx-1 h-0.5 flex-1 rounded-full',
                                        isDone ? 'bg-primary' : 'bg-border',
                                    )}
                                />
                            )}
                        </div>

                        <span
                            className={cn(
                                'mt-1.5 pr-1 text-[11px] leading-tight font-medium',
                                isCurrent && !waiting && 'text-ink',
                                waiting && 'text-amber-600 dark:text-amber-400',
                                isDone && 'text-body',
                                !isDone && !isCurrent && 'text-quiet',
                            )}
                        >
                            {stage.label}
                            {waiting && (
                                <span className="sr-only"> — Menunggu</span>
                            )}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}
