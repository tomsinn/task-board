import { Link } from '@inertiajs/react';
import {
    BookOpen,
    Clock,
    FolderGit2,
    LayoutGrid,
    ListChecks,
    NotebookPen,
    Receipt,
    SquareKanban,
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
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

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
};

export function AppSidebar() {
    const { can } = usePermission();

    const visibleNavItems = mainNavItems.filter((item) => {
        const permission = NAV_ITEM_PERMISSIONS[item.title];

        return permission === undefined || can(permission);
    });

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
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
