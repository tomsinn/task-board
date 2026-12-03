import { ReactNode } from 'react';
import { usePermission } from '@/hooks/use-permission';

interface CanProps {
    permission?: string;
    anyPermission?: string[];
    role?: string;
    anyRole?: string[];
    fallback?: ReactNode;
    children: ReactNode;
}

export function Can({
    permission,
    anyPermission,
    role,
    anyRole,
    fallback = null,
    children,
}: CanProps) {
    const { can, hasAnyPermission, hasRole, hasAnyRole } = usePermission();

    let allowed = true;

    if (permission && !can(permission)) allowed = false;
    if (anyPermission && !hasAnyPermission(anyPermission)) allowed = false;
    if (role && !hasRole(role)) allowed = false;
    if (anyRole && !hasAnyRole(anyRole)) allowed = false;

    return <>{allowed ? children : fallback}</>;
}
