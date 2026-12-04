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
        <header className={variant === 'small' ? '' : 'mb-6 md:mb-8'}>
            <h2
                className={
                    variant === 'small'
                        ? 'mb-0.5 text-base font-semibold'
                        : 'text-2xl font-bold tracking-tight md:text-[1.75rem] md:leading-tight'
                }
            >
                {title}
            </h2>
            {description && (
                <p
                    className={
                        variant === 'small'
                            ? 'text-sm text-muted-foreground'
                            : 'mt-2 text-sm text-muted-foreground'
                    }
                >
                    {description}
                </p>
            )}
        </header>
    );
}
