import { Skeleton } from '@/components/ui/skeleton';

const widths = ['72%', '58%', '48%', '54%', '42%', '38%', '34%', '30%'];

export function TableSkeleton({
    columns,
    rows = 5,
}: {
    columns: number;
    rows?: number;
}) {
    return (
        <>
            {Array.from({ length: rows }).map((_, rowIndex) => (
                <tr key={rowIndex} aria-hidden="true">
                    {Array.from({ length: columns }).map((_, columnIndex) => (
                        <td key={columnIndex} className="px-4 py-3">
                            <Skeleton
                                className="h-4"
                                style={{
                                    width: widths[columnIndex % widths.length],
                                }}
                            />
                        </td>
                    ))}
                </tr>
            ))}
        </>
    );
}
