import { ArrowUpRight, Check } from 'lucide-react';
import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    docsModules,
    filterDocsModules,
    type DocsModuleRouteKey,
} from '@/lib/docs-content';
import boardRoutes from '@/routes/board';
import invoicesRoutes from '@/routes/invoices';
import teamsRoutes from '@/routes/teams';
import timeEntriesRoutes from '@/routes/time-entries';
import wikiRoutes from '@/routes/wiki';

const ADMIN_PANEL_URL = '/admin';

const moduleHrefByRouteKey: Record<DocsModuleRouteKey, string> = {
    teams: teamsRoutes.index.url(),
    board: boardRoutes.show.url(),
    backlog: boardRoutes.backlog.url(),
    'time-entries': timeEntriesRoutes.index.url(),
    invoices: invoicesRoutes.index.url(),
    wiki: wikiRoutes.index.url(),
    admin: ADMIN_PANEL_URL,
};

type DocsModuleGridProps = {
    query: string;
};

/**
 * Responsive grid of core module cards with capability lists and Wayfinder
 * typed "Try it" links, filtered live by the docs search query.
 */
export function DocsModuleGrid({ query }: DocsModuleGridProps) {
    const modules = filterDocsModules(docsModules, query);

    return (
        <section id="modules" className="flex scroll-mt-24 flex-col gap-4">
            <div className="flex flex-col gap-1">
                <h2 className="text-xl font-semibold tracking-tight">
                    Core Modules &amp; Workflows
                </h2>
                <p className="text-sm text-muted-foreground">
                    What the workspace does and where to do it.
                </p>
            </div>

            {modules.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    No modules match “{query}”.
                </p>
            )}

            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                {modules.map((module) => (
                    <Card key={module.id} className="flex flex-col">
                        <CardHeader>
                            <div className="flex items-start justify-between gap-2">
                                <CardTitle className="text-base">
                                    {module.title}
                                </CardTitle>
                                <Badge
                                    variant="secondary"
                                    className="shrink-0 font-mono text-[11px]"
                                >
                                    {module.routeLabel}
                                </Badge>
                            </div>
                            <CardDescription>{module.summary}</CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-1 flex-col gap-3">
                            <ul className="flex flex-1 flex-col gap-1.5 text-sm">
                                {module.capabilities.map((capability) => (
                                    <li
                                        key={capability}
                                        className="flex items-start gap-2 text-muted-foreground"
                                    >
                                        <Check className="mt-0.5 size-3.5 shrink-0 text-green-600" />
                                        <span>{capability}</span>
                                    </li>
                                ))}
                            </ul>
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="self-start"
                            >
                                <Link
                                    href={moduleHrefByRouteKey[module.routeKey]}
                                >
                                    Try it
                                    <ArrowUpRight />
                                </Link>
                            </Button>
                        </CardContent>
                    </Card>
                ))}
            </div>
        </section>
    );
}
