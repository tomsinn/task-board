import { usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

export function usePermission() {
    const { auth } = usePage<PageProps>().props;
    const roles = auth?.roles ?? [];
    const permissions = auth?.permissions ?? [];

    const hasRole = (role: string): boolean => {
        return roles.includes(role);
    };

    const hasAnyRole = (roleList: string[]): boolean => {
        return roleList.some((role) => roles.includes(role));
    };

    const can = (permission: string): boolean => {
        if (hasRole('super-admin')) {
            return true;
        }

        return permissions.includes(permission);
    };

    const canManageOwned = (
        ownerId: number | null | undefined,
        permission: string,
    ): boolean => {
        if (hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        const userId = auth?.user?.id;

        return ownerId !== null && ownerId === userId && can(permission);
    };

    const hasAnyPermission = (permissionList: string[]): boolean => {
        if (hasRole('super-admin')) {
            return true;
        }

        return permissionList.some((permission) =>
            permissions.includes(permission),
        );
    };

    return {
        roles,
        permissions,
        hasRole,
        hasAnyRole,
        can,
        canManageOwned,
        hasAnyPermission,
    };
}
