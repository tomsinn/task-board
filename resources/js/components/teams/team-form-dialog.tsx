import { usePage } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { TeamMember, WorkspaceTeam } from '@/types/teams';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    availableUsers: TeamMember[];
    team?: WorkspaceTeam | null;
    onSubmit: (name: string, memberIds: number[]) => void;
};

/**
 * Dialog for creating a new team or editing an existing one: a name field
 * with validation errors and a searchable member checklist driven by the
 * workspace users offered by BuildTeamsPropsAction.
 */
export function TeamFormDialog({
    open,
    onOpenChange,
    availableUsers,
    team = null,
    onSubmit,
}: Props) {
    const { errors } = usePage().props;
    const [name, setName] = useState('');
    const [memberIds, setMemberIds] = useState<number[]>([]);
    const [search, setSearch] = useState('');
    const [nameError, setNameError] = useState<string | null>(null);

    // Reset whenever the dialog (re)opens or targets another team.
    useEffect(() => {
        if (!open) {
            return;
        }

        setName(team?.name ?? '');
        setMemberIds(team?.members?.map((member) => member.id) ?? []);
        setSearch('');
        setNameError(null);
    }, [open, team]);

    const visibleUsers = useMemo(() => {
        const needle = search.trim().toLowerCase();

        if (needle === '') {
            return availableUsers;
        }

        return availableUsers.filter(
            (user) =>
                user.name.toLowerCase().includes(needle) ||
                user.email.toLowerCase().includes(needle),
        );
    }, [availableUsers, search]);

    const toggleMember = (userId: number): void => {
        setMemberIds((current) =>
            current.includes(userId)
                ? current.filter((id) => id !== userId)
                : [...current, userId],
        );
    };

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        const trimmedName = name.trim();

        if (trimmedName === '') {
            setNameError('Enter a team name.');

            return;
        }

        onSubmit(trimmedName, memberIds);
    };

    const rawNameError = errors.name;
    const serverNameError = Array.isArray(rawNameError)
        ? (rawNameError[0] ?? null)
        : (rawNameError ?? null);
    const displayNameError = nameError ?? serverNameError;
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {team !== null ? 'Edit team' : 'New team'}
                    </DialogTitle>
                    <DialogDescription>
                        {team !== null
                            ? 'Update this team’s name and membership.'
                            : 'Create a team and pick its members.'}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={handleSubmit} className="grid gap-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="team-name">Name</Label>
                        <Input
                            id="team-name"
                            value={name}
                            onChange={(event) => {
                                setName(event.target.value);
                                setNameError(null);
                            }}
                            placeholder="Team name"
                            maxLength={120}
                        />
                        {displayNameError !== null && (
                            <p className="text-xs text-destructive">
                                {displayNameError}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-1.5">
                        <div className="flex items-center justify-between">
                            <Label htmlFor="team-member-search">Members</Label>
                            <Badge variant="secondary">
                                {memberIds.length} selected
                            </Badge>
                        </div>

                        <div className="relative">
                            <Search
                                className="absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <Input
                                id="team-member-search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Search members…"
                                className="pl-8"
                            />
                        </div>

                        {visibleUsers.length === 0 ? (
                            <p className="rounded-md border px-3 py-4 text-center text-sm text-muted-foreground">
                                No users match your search.
                            </p>
                        ) : (
                            <div
                                className="grid max-h-48 gap-0 overflow-y-auto rounded-md border"
                                data-testid="team-member-list"
                            >
                                {visibleUsers.map((user) => (
                                    <label
                                        key={user.id}
                                        className="flex cursor-pointer items-center gap-3 border-b px-3 py-2 last:border-b-0 hover:bg-muted/50"
                                    >
                                        <Checkbox
                                            checked={memberIds.includes(
                                                user.id,
                                            )}
                                            onCheckedChange={() =>
                                                toggleMember(user.id)
                                            }
                                            data-testid={`team-member-option-${user.id}`}
                                        />
                                        <span className="grid min-w-0 flex-1 gap-0.5">
                                            <span className="truncate text-sm">
                                                {user.name}
                                            </span>
                                            <span className="truncate text-xs text-muted-foreground">
                                                {user.email}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                            </div>
                        )}
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" data-testid="team-submit">
                            {team !== null ? 'Save changes' : 'Create team'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
