type PageHeaderProps = {
    eyebrow?: string;
    title: string;
    description?: string;
};

export function PageHeader({ eyebrow, title, description }: PageHeaderProps) {
    return (
        <div className="mb-6">
            {eyebrow ? <p className="text-xs uppercase tracking-[0.22em] text-[var(--color-accent)]">{eyebrow}</p> : null}
            <h2 className="mt-2 text-3xl font-semibold text-[var(--color-text)]">{title}</h2>
            {description ? <p className="mt-2 max-w-3xl text-sm text-[var(--color-text-muted)]">{description}</p> : null}
        </div>
    );
}
