import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Button } from '@/components/ui/button';
import {
    DEFAULT_BOARD_FILTERS,
    hasActiveBoardFilters,
} from '@/lib/board-utils';
import type { BoardEpic, BoardFilters, BoardMember } from '@/types/board';

type Props = {
    filters: BoardFilters;
    onChange: (filters: BoardFilters) => void;
    members: BoardMember[];
    epics: BoardEpic[];
};

const TASK_TYPES: Array<{ value: string; label: string }> = [
    { value: 'story', label: 'Story' },
    { value: 'task', label: 'Task' },
    { value: 'bug', label: 'Bug' },
    { value: 'subtask', label: 'Subtask' },
];

export function BoardFilterBar({ filters, onChange, members, epics }: Props) {
    const update = (patch: Partial<BoardFilters>): void => {
        onChange({ ...filters, ...patch });
    };

    return (
        <div
            className="flex flex-wrap items-center gap-2"
            data-testid="board-filter-bar"
        >
            <Input
                value={filters.search}
                onChange={(event) => update({ search: event.target.value })}
                placeholder="Search key or title…"
                className="h-8 w-56"
                data-testid="board-filter-search"
            />
            <Button
                variant={filters.myIssuesOnly ? 'secondary' : 'outline'}
                size="sm"
                onClick={() => update({ myIssuesOnly: !filters.myIssuesOnly })}
                data-testid="board-filter-my-issues"
            >
                My issues
            </Button>
            <Select
                value={filters.assigneeId}
                onValueChange={(value) => update({ assigneeId: value })}
            >
                <SelectTrigger size="sm" className="w-40">
                    <SelectValue placeholder="All assignees" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All assignees</SelectItem>
                    <SelectItem value="unassigned">Unassigned</SelectItem>
                    {members.map((member) => (
                        <SelectItem key={member.id} value={String(member.id)}>
                            <span className="truncate">{member.name}</span>
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <Select
                value={filters.type}
                onValueChange={(value) => update({ type: value })}
            >
                <SelectTrigger size="sm" className="w-32">
                    <SelectValue placeholder="All types" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All types</SelectItem>
                    {TASK_TYPES.map((taskType) => (
                        <SelectItem key={taskType.value} value={taskType.value}>
                            {taskType.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <Select
                value={filters.epicId}
                onValueChange={(value) => update({ epicId: value })}
            >
                <SelectTrigger size="sm" className="w-40">
                    <SelectValue placeholder="All epics" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All epics</SelectItem>
                    <SelectItem value="none">No epic</SelectItem>
                    {epics.map((epic) => (
                        <SelectItem key={epic.id} value={String(epic.id)}>
                            <span className="truncate">{epic.name}</span>
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            {hasActiveBoardFilters(filters) && (
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={() => onChange(DEFAULT_BOARD_FILTERS)}
                    data-testid="board-filter-clear"
                >
                    Clear
                </Button>
            )}
        </div>
    );
}
