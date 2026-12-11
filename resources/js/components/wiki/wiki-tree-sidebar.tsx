import { Plus, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { WikiTreeNode } from '@/components/wiki/wiki-tree-node';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { filterWikiTree } from '@/lib/wiki';
import type { WikiPage, WikiTeamOption } from '@/types/wiki';

type Props = {
    teams: WikiTeamOption[];
    activeTeamId: number | null;
    tree: WikiPage[];
    activePageId: number | null;
    canCreate: boolean;
    onSelectTeam: (teamId: number) => void;
    onSelectPage: (page: WikiPage) => void;
    onCreate: () => void;
};

/**
 * Wiki sidebar: team switcher, page filter, "New page" action, and the
 * collapsible page tree for the active team.
 */
export function WikiTreeSidebar({
    teams,
    activeTeamId,
    tree,
    activePageId,
    canCreate,
    onSelectTeam,
    onSelectPage,
    onCreate,
}: Props) {
    const [filter, setFilter] = useState('');
    const filteredTree = useMemo(
        () => filterWikiTree(tree, filter),
        [tree, filter],
    );

    return (
        <div className="flex h-full flex-col gap-3 rounded-xl border bg-card p-3">
            {teams.length > 0 && (
                <div className="grid gap-1.5">
                    <Label
                        htmlFor="wiki-team"
                        className="text-xs text-muted-foreground"
                    >
                        Team
                    </Label>
                    <Select
                        value={
                            activeTeamId !== null ? String(activeTeamId) : ''
                        }
                        onValueChange={(value) => onSelectTeam(Number(value))}
                    >
                        <SelectTrigger id="wiki-team" className="w-full">
                            <SelectValue placeholder="Select a team" />
                        </SelectTrigger>
                        <SelectContent>
                            {teams.map((team) => (
                                <SelectItem
                                    key={team.id}
                                    value={String(team.id)}
                                >
                                    {team.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            )}

            <div className="relative">
                <Search className="absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-muted-foreground" />
                <Input
                    value={filter}
                    onChange={(event) => setFilter(event.target.value)}
                    placeholder="Filter pages…"
                    aria-label="Filter wiki pages"
                    className="h-8 pl-8 text-sm"
                />
            </div>

            <Button
                size="sm"
                variant="outline"
                disabled={!canCreate}
                onClick={onCreate}
                className="w-full justify-start"
                data-testid="wiki-create-button"
            >
                <Plus className="size-4" />
                New page
            </Button>

            <div className="-mr-1 min-h-0 flex-1 overflow-y-auto pr-1">
                {filteredTree.length === 0 ? (
                    <p className="px-1 py-6 text-center text-xs text-muted-foreground">
                        {filter.trim() !== ''
                            ? 'No pages match your filter.'
                            : teams.length === 0
                              ? 'You are not a member of any team yet.'
                              : 'No pages yet. Create the first one.'}
                    </p>
                ) : (
                    <div className="space-y-0.5">
                        {filteredTree.map((page) => (
                            <WikiTreeNode
                                key={page.id}
                                page={page}
                                activePageId={activePageId}
                                onSelect={onSelectPage}
                            />
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}
