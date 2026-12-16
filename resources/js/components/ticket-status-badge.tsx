import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

const statusStyles: Record<string, string> = {
    open: 'bg-[#EFF6FF] text-[#1D4ED8] dark:bg-blue-500/15 dark:text-blue-300',
    in_progress:
        'bg-[#EEF2FF] text-[#4338CA] dark:bg-indigo-500/15 dark:text-indigo-300',
    pending:
        'bg-[#FFFBEB] text-[#B45309] dark:bg-amber-500/15 dark:text-amber-300',
    resolved:
        'bg-[#ECFDF5] text-[#047857] dark:bg-emerald-500/15 dark:text-emerald-300',
    closed: 'bg-[#F1F5F9] text-[#475569] dark:bg-slate-500/15 dark:text-slate-300',
};

export function TicketStatusBadge({
    status,
    label,
}: {
    status: string;
    label: string;
}) {
    return (
        <Badge
            className={cn(
                'inline-flex items-center gap-1.5 border-transparent font-medium',
                statusStyles[status] ?? statusStyles.closed,
            )}
        >
            <span
                aria-hidden="true"
                className="size-1.5 shrink-0 rounded-full bg-current"
            />
            {label}
        </Badge>
    );
}
