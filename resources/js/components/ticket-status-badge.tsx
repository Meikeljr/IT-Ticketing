import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

const statusStyles: Record<string, string> = {
    open: 'border-transparent bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200',
    in_progress:
        'border-transparent bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
    pending:
        'border-transparent bg-orange-100 text-orange-800 dark:bg-orange-950 dark:text-orange-200',
    resolved:
        'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    closed: 'border-transparent bg-neutral-200 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-200',
    reopened:
        'border-transparent bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200',
};

export function TicketStatusBadge({
    status,
    label,
}: {
    status: string;
    label: string;
}) {
    return (
        <Badge className={cn(statusStyles[status] ?? statusStyles.closed)}>
            {label}
        </Badge>
    );
}
