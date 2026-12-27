import WikiPageController from '@/actions/App/Http/Controllers/WikiPageController';
import { CreateWikiPageDialog } from '@/components/wiki/create-wiki-page-dialog';
import { WikiPageEditor } from '@/components/wiki/wiki-page-editor';
import { WikiPageViewer } from '@/components/wiki/wiki-page-viewer';
import { WikiTreeSidebar } from '@/components/wiki/wiki-tree-sidebar';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/hooks/use-permission';
import { useWikiNavigation } from '@/hooks/use-wiki-navigation';
import { useWikiPageEditor } from '@/hooks/use-wiki-page-editor';
import wikiRoutes from '@/routes/wiki';
import type { WikiIndexPageProps, WikiPage } from '@/types/wiki';
import { Head, router, usePage } from '@inertiajs/react';
import { NotebookPen } from 'lucide-react';
import { useState } from 'react';

type CreateTarget = {
    open: boolean;
    parentId: number | null;
};

export default function WikiIndex() {
    const { teams, tree, activePage } = usePage<WikiIndexPageProps>().props;
    const { can } = usePermission();
    const { activeTeamId, selectTeam, selectPage } = useWikiNavigation();
    const editor = useWikiPageEditor();
    const [create, setCreate] = useState<CreateTarget>({
        open: false,
        parentId: null,
    });

    const canCreateWiki = activeTeamId !== null && can('wiki.create');
    const canEditWiki = can('wiki.update');
    const canDeleteWiki = can('wiki.delete');

    const confirmDiscardEdits = (): boolean => {
        if (!editor.isEditing) {
            return true;
        }

        if (
            editor.isDirty &&
            !window.confirm('Discard your unsaved changes to this wiki page?')
        ) {
            return false;
        }

        editor.cancelEditing();

        return true;
    };

    const handleSelectTeam = (teamId: number): void => {
        if (teamId === activeTeamId || !confirmDiscardEdits()) {
            return;
        }

        selectTeam(teamId);
    };

    const handleSelectPage = (page: Pick<WikiPage, 'id' | 'slug'>): void => {
        if (page.id === activePage?.id && !editor.isEditing) {
            return;
        }

        if (!confirmDiscardEdits()) {
            return;
        }

        selectPage(page);
    };

    const openCreate = (parentId: number | null): void => {
        if (!confirmDiscardEdits()) {
            return;
        }

        setCreate({ open: true, parentId });
    };

    const handleEdit = (page: WikiPage): void => {
        if (!canEditWiki) {
            return;
        }

        editor.startEditing(page);
    };

    const handleDelete = (page: WikiPage): void => {
        if (!canDeleteWiki) {
            return;
        }

        editor.cancelEditing();

        router.delete(WikiPageController.destroy.url({ wikiPage: page.id }), {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head
                title={
                    activePage !== null ? `Wiki — ${activePage.title}` : 'Wiki'
                }
            />
            <div className="grid h-full flex-1 gap-4 overflow-hidden p-4 lg:grid-cols-[17rem_minmax(0,1fr)]">
                <WikiTreeSidebar
                    teams={teams}
                    activeTeamId={activeTeamId}
                    tree={tree}
                    activePageId={activePage?.id ?? null}
                    canCreate={canCreateWiki}
                    onSelectTeam={handleSelectTeam}
                    onSelectPage={handleSelectPage}
                    onCreate={() => openCreate(null)}
                />

                {activePage === null ? (
                    <div className="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed bg-card p-8 text-center">
                        <NotebookPen
                            className="size-8 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <p className="text-sm text-muted-foreground">
                            {teams.length === 0
                                ? 'Join a team to start a knowledge base.'
                                : activeTeamId === null
                                    ? 'Select a team to view its wiki.'
                                    : tree.length === 0
                                        ? 'This team has no wiki pages yet. Create the first one.'
                                        : 'Pick a page from the tree, or create a new one.'}
                        </p>
                        {canCreateWiki && tree.length === 0 && (
                            <Button onClick={() => openCreate(null)}>
                                Create the first page
                            </Button>
                        )}
                    </div>
                ) : editor.isEditing &&
                editor.editingPage !== null &&
                editor.editingPage.id === activePage.id &&
                canEditWiki ? (
                    <WikiPageEditor
                        page={editor.editingPage}
                        tree={tree}
                        values={editor.values}
                        errors={editor.errors}
                        processing={editor.processing}
                        canSubmit={editor.canSubmit}
                        setValue={editor.setValue}
                        onSubmit={() => editor.submitUpdate()}
                        onCancel={editor.cancelEditing}
                    />
                ) : (
                    <WikiPageViewer
                        page={activePage}
                        tree={tree}
                        onEdit={() => handleEdit(activePage)}
                        onDelete={() => handleDelete(activePage)}
                        onSelectPage={handleSelectPage}
                        onCreateSubpage={() => openCreate(activePage.id)}
                    />
                )}
            </div>

            {activeTeamId !== null && canCreateWiki && (
                <CreateWikiPageDialog
                    open={create.open}
                    onOpenChange={(open) =>
                        setCreate((current) => ({ ...current, open }))
                    }
                    teamId={activeTeamId}
                    defaultParentId={create.parentId}
                    tree={tree}
                />
            )}
        </>
    );
}

WikiIndex.layout = {
    breadcrumbs: [
        {
            title: 'Wiki',
            href: wikiRoutes.index(),
        },
    ],
};
