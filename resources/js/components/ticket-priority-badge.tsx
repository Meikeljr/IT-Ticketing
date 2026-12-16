import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

const priorityStyles: Record<string, string> = {
    low: 'border-transparent bg-[#F1F5F9] text-[#475569] dark:bg-slate-500/15 dark:text-slate-300',
    medium: 'border-transparent bg-[#EFF6FF] text-[#1D4ED8] dark:bg-blue-500/15 dark:text-blue-300',
    high: 'border-transparent bg-[#FFF7ED] text-[#C2410C] dark:bg-orange-500/15 dark:text-orange-300',
    critical:
        'border-transparent bg-[#FEF2F2] text-[#B91C1C] dark:bg-red-500/15 dark:text-red-300',
};

export function TicketPriorityBadge({
    priority,
    label,
}: {
    priority: string | null;
    label: string | null;
}) {
    if (!priority) {
        return (
            <Badge variant="outline" className="border-dashed text-meta">
                {label ?? 'Belum ditetapkan'}
            </Badge>
        );
    }

    return (
        <Badge
            variant="outline"
            className={cn(priorityStyles[priority] ?? priorityStyles.medium)}
        >
            {label ?? priority}
        </Badge>
    );
}
