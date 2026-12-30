import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DocsHeader } from '@/components/docs/docs-header';
import { DocsModuleGrid } from '@/components/docs/docs-module-grid';
import { DocsShortcutsAndRoles } from '@/components/docs/docs-shortcuts-and-roles';
import { DocsTableOfContents } from '@/components/docs/docs-table-of-contents';
import { DocsTechStack } from '@/components/docs/docs-tech-stack';
import type { DocsPageProps } from '@/lib/docs-content';
import docsRoutes from '@/routes/docs';

/**
 * Internal application documentation & technical overview page.
 * A thin shell: all structured content and filtering logic lives in
 * resources/js/lib/docs-content.ts and the docs components.
 */
export default function DocsIndex() {
    const { runtime } = usePage<DocsPageProps>().props;
    const [query, setQuery] = useState('');

    return (
        <>
            <Head title="Documentation" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <DocsHeader
                    runtime={runtime}
                    query={query}
                    onQueryChange={setQuery}
                />

                <div className="flex items-start gap-8">
                    <div className="flex min-w-0 flex-1 flex-col gap-10 pb-10">
                        <DocsModuleGrid query={query} />
                        <DocsShortcutsAndRoles query={query} />
                        <DocsTechStack query={query} />
                    </div>

                    <aside className="hidden w-56 shrink-0 self-start lg:sticky lg:top-20 lg:block">
                        <DocsTableOfContents />
                    </aside>
                </div>
            </div>
        </>
    );
}

DocsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Documentation',
            href: docsRoutes.index.url(),
        },
    ],
};
