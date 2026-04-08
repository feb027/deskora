import { usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

export function useRoleAccess() {
    const props = usePage<PageProps>().props;
    const roles = props.auth?.roles ?? [];
    const permissions = props.auth?.permissions ?? [];

    return {
        roles,
        permissions,
        isAdmin: roles.includes('admin'),
        isTechnician: roles.includes('technician'),
        isUser: roles.includes('user'),
        hasRole: (role: string) => roles.includes(role),
        hasPermission: (permission: string) => permissions.includes(permission),
    };
}
