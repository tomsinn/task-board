import { Search } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { docsSections, type DocsPageProps } from '@/lib/docs-content';

type DocsHeaderProps = {
    runtime: DocsPageProps['runtime'];
    query: string;
    onQueryChange: (query: string) => void;
};

/**
 * Page title, overview, runtime version badges, and the live client-side
 * documentation filter together with quick section anchors.
 */
export function DocsHeader({ runtime, query, onQueryChange }: DocsHeaderProps) {
    return (
        <div className="flex flex-col gap-5">
            <div className="flex flex-col gap-2">
                <div className="flex items-center gap-2">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Application Documentation
                    </h1>
                    <Badge variant="secondary">Internal</Badge>
                </div>
                <p className="max-w-2xl text-sm text-muted-foreground">
                    A technical overview of the workspace: core modules &amp;
                    workflows, keyboard shortcuts, roles &amp; access control,
                    and how the application is built. Use the filter below to
                    narrow everything down instantly.
                </p>
                <div className="flex flex-wrap gap-1.5">
                    <Badge variant="outline">PHP {runtime.phpVersion}</Badge>
                    <Badge variant="outline">
                        Laravel {runtime.laravelVersion}
                    </Badge>
                </div>
            </div>

            <div className="flex flex-wrap items-center gap-3">
                <div className="relative w-full max-w-xs">
                    <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={query}
                        onChange={(event) => onQueryChange(event.target.value)}
                        placeholder="Filter documentation…"
                        aria-label="Filter documentation"
                        className="pl-9"
                    />
                </div>
                <nav aria-label="Sections" className="flex flex-wrap gap-1.5">
                    {docsSections.map((section) => (
                        <a key={section.id} href={`#${section.id}`}>
                            <Badge
                                variant="outline"
                                className="cursor-pointer hover:bg-accent hover:text-accent-foreground"
                            >
                                {section.title}
                            </Badge>
                        </a>
                    ))}
                </nav>
            </div>
        </div>
    );
}
