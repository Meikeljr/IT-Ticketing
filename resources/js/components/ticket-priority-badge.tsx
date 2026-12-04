import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

const priorityStyles: Record<string, string> = {
    low: 'border-transparent bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-200',
    medium: 'border-transparent bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-200',
    high: 'border-transparent bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
    critical:
        'border-transparent bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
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
            <Badge
                variant="outline"
                className="border-dashed text-muted-foreground"
            >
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
