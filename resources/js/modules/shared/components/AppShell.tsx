import { PropsWithChildren } from 'react';
import { AppSidebar } from '@/modules/shared/components/AppSidebar';
import { AppTopbar } from '@/modules/shared/components/AppTopbar';

type AppShellProps = PropsWithChildren<{
    title: string;
    subtitle?: string;
}>;

export function AppShell({ title, subtitle, children }: AppShellProps) {
    return (
        <div className="min-h-screen bg-[var(--color-app)] text-[var(--color-text)]">
            <div className="mx-auto grid min-h-screen max-w-[1600px] lg:grid-cols-[280px_minmax(0,1fr)]">
                <AppSidebar />
                <div className="min-w-0">
                    <AppTopbar title={title} subtitle={subtitle} />
                    <main className="px-4 py-6 lg:px-8">{children}</main>
                </div>
            </div>
        </div>
    );
}
