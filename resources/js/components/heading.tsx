export default function Heading({
    title,
    description,
    variant = 'default',
}: {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
}) {
    return (
        <header className={variant === 'small' ? '' : 'mb-8 space-y-1'}>
            {variant === 'small' ? (
                <h2 className="mb-0.5 text-base font-medium text-ink">
                    {title}
                </h2>
            ) : (
                <h1 className="text-2xl font-bold tracking-[-0.02em] text-ink">
                    {title}
                </h1>
            )}
            {description && <p className="text-sm text-meta">{description}</p>}
        </header>
    );
}
