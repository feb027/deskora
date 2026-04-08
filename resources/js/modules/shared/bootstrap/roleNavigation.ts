export type RoleNavigationItem = {
    label: string;
    href: string;
    roles: string[];
    icon: 'home' | 'ticket' | 'approval' | 'pulse' | 'asset' | 'report';
    summary: string;
    activePrefixes: string[];
};

const NAV_ITEMS: RoleNavigationItem[] = [
    {
        label: 'Dashboard',
        href: '/dashboard',
        roles: ['admin', 'technician', 'user'],
        icon: 'home',
        summary: 'Ringkasan workload dan queue utama.',
        activePrefixes: ['/dashboard'],
    },
    {
        label: 'Tickets',
        href: '/tickets',
        roles: ['admin', 'technician', 'user'],
        icon: 'ticket',
        summary: 'Kelola ticket, update status, dan detail kasus.',
        activePrefixes: ['/tickets'],
    },
    {
        label: 'Approvals',
        href: '/approvals/pending',
        roles: ['admin', 'technician'],
        icon: 'approval',
        summary: 'Queue keputusan approval yang masih menunggu.',
        activePrefixes: ['/approvals'],
    },
    {
        label: 'SLA',
        href: '/sla/dashboard',
        roles: ['admin', 'technician'],
        icon: 'pulse',
        summary: 'Pantau health, risk, dan breach SLA.',
        activePrefixes: ['/sla'],
    },
    {
        label: 'Assets',
        href: '/assets',
        roles: ['admin', 'technician'],
        icon: 'asset',
        summary: 'Inventory, assignment, dan status asset.',
        activePrefixes: ['/assets'],
    },
    {
        label: 'Reporting',
        href: '/reports/exports/history',
        roles: ['admin', 'technician'],
        icon: 'report',
        summary: 'Export request, history, dan hasil download.',
        activePrefixes: ['/reports'],
    },
];

export function buildRoleNavigation(roles: string[]): RoleNavigationItem[] {
    return NAV_ITEMS.filter((item) => item.roles.some((role) => roles.includes(role)));
}

export function isRoleNavigationItemActive(item: RoleNavigationItem, currentUrl: string): boolean {
    return item.activePrefixes.some((prefix) => currentUrl === prefix || currentUrl.startsWith(`${prefix}/`) || currentUrl.startsWith(prefix));
}
