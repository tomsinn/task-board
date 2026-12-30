import { Link } from '@inertiajs/react';
import {
    BookOpen,
    Clock,
    House,
    LayoutGrid,
    ListChecks,
    NotebookPen,
    Receipt,
    ShieldCheck,
    SquareKanban,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermission } from '@/hooks/use-permission';
import boardRoutes from '@/routes/board';
import { dashboard } from '@/routes';
import invoicesRoutes from '@/routes/invoices';
import timeEntriesRoutes from '@/routes/time-entries';
import wikiRoutes from '@/routes/wiki';
import teamsRoutes from '@/routes/teams';
import docsRoutes from '@/routes/docs';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Board',
        href: boardRoutes.show.url(),
        icon: SquareKanban,
    },
    {
        title: 'Backlog',
        href: boardRoutes.backlog.url(),
        icon: ListChecks,
    },
    {
        title: 'Time Tracking',
        href: timeEntriesRoutes.index(),
        icon: Clock,
    },
    {
        title: 'Invoices',
        href: invoicesRoutes.index(),
        icon: Receipt,
    },
    {
        title: 'Wiki',
        href: wikiRoutes.index(),
        icon: NotebookPen,
    },
    {
        title: 'Teams',
        href: teamsRoutes.index(),
        icon: Users,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Welcome Page',
        href: '/',
        icon: House,
    },
    {
        title: 'Documentation',
        href: docsRoutes.index(),
        icon: BookOpen,
    },
];

const adminPanelNavItem: NavItem = {
    title: 'Admin Panel',
    href: '/admin',
    icon: ShieldCheck,
};

/**
 * Permission required to display each navigation item. Items without an
 * entry are visible to every authenticated user.
 */
const NAV_ITEM_PERMISSIONS: Record<string, string> = {
    Board: 'tasks.view',
    Backlog: 'tasks.view',
    'Time Tracking': 'time-entries.view',
    Invoices: 'invoices.view',
    Wiki: 'wiki.view',
    Teams: 'teams.view',
};

export function AppSidebar() {
    const { can, hasAnyRole } = usePermission();

    const visibleNavItems = mainNavItems.filter((item) => {
        const permission = NAV_ITEM_PERMISSIONS[item.title];

        return permission === undefined || can(permission);
    });

    const visibleFooterNavItems = hasAnyRole(['admin', 'super-admin'])
        ? [...footerNavItems, adminPanelNavItem]
        : footerNavItems;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={visibleNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={visibleFooterNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
