import { Link } from '@inertiajs/react';
import { SectionCard } from '@/modules/shared/components/SectionCard';

type DashboardQuickAction = {
    label: string;
    href: string;
};

type DashboardQuickActionsProps = {
    quickLinks: DashboardQuickAction[];
};

export function DashboardQuickActions({ quickLinks }: DashboardQuickActionsProps) {
    return (
        <SectionCard
            title="Aksi Cepat"
            description="Shortcut ke workspace yang paling sering dipakai tim saat operasional berjalan."
        >
            <div className="space-y-3">
                {quickLinks.map((link) => (
                    <Link
                        key={link.href}
                        href={link.href}
                        className="flex items-center justify-between rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm font-medium text-[var(--color-text)] transition-colors duration-200 hover:border-[var(--color-accent)] hover:text-[var(--color-accent)]"
                    >
                        <span>{link.label}</span>
                        <span aria-hidden="true" className="text-xs uppercase tracking-[0.22em] text-[var(--color-text-muted)]">
                            Open
                        </span>
                    </Link>
                ))}
            </div>
        </SectionCard>
    );
}
