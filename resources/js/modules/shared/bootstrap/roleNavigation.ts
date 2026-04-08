export type RoleNavigationItem = {
    label: string;
    href: string;
    roles: string[];
};

const NAV_ITEMS: RoleNavigationItem[] = [
    { label: 'Tickets', href: '/tickets', roles: ['admin', 'technician', 'user'] },
    { label: 'Approvals', href: '/approvals/pending', roles: ['admin', 'technician'] },
    { label: 'SLA', href: '/sla/dashboard', roles: ['admin', 'technician'] },
    { label: 'Assets', href: '/assets', roles: ['admin', 'technician'] },
    { label: 'Reports', href: '/reports/exports/history', roles: ['admin', 'technician'] },
];

export function buildRoleNavigation(roles: string[]): RoleNavigationItem[] {
    return NAV_ITEMS.filter((item) => item.roles.some((role) => roles.includes(role)));
}
