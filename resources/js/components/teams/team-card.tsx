import { FolderKanban, Pencil, Trash2, Users } from 'lucide-react';
import { useState } from 'react';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useInitials } from '@/hooks/use-initials';
import type { WorkspaceTeam } from '@/types/teams';

const MAX_VISIBLE_MEMBERS = 5;

type Props = {
    team: WorkspaceTeam;
    onEdit: (team: WorkspaceTeam) => void;
    onDelete: (team: WorkspaceTeam) => void;
};

/**
 * Card summarizing a workspace team: its member and project counts, a
 * member avatar list with email tooltips (with overflow), the linked
 * projects, and policy-gated edit/delete actions. Delete requires a
 * second-step confirmation before the mutation is dispatched.
 */
export function TeamCard({ team, onEdit, onDelete }: Props) {
    const getInitials = useInitials();
    const [confirmingDelete, setConfirmingDelete] = useState(false);

    const members = team.members ?? [];
    const projects = team.projects ?? [];
    const visibleMembers = members.slice(0, MAX_VISIBLE_MEMBERS);
    const overflowCount = members.length - visibleMembers.length;

    return (
        <Card className="gap-3" data-testid={`team-card-${team.id}`}>
            <CardHeader className="flex-row items-start justify-between gap-2 space-y-0">
                <CardTitle className="min-w-0 truncate text-base">
                    {team.name}
                </CardTitle>
                <div className="flex shrink-0 items-center gap-1.5">
                    <Badge variant="secondary">
                        <Users aria-hidden="true" />
                        {team.users_count}
                    </Badge>
                    <Badge variant="secondary">
                        <FolderKanban aria-hidden="true" />
                        {team.projects_count}
                    </Badge>
                </div>
            </CardHeader>

            <CardContent className="grid gap-3">
                <div className="flex items-center gap-1.5">
                    {visibleMembers.map((member) => (
                        <Tooltip key={member.id}>
                            <TooltipTrigger asChild>
                                <span className="cursor-default">
                                    <Avatar className="size-8">
                                        <AvatarFallback className="rounded-lg bg-neutral-200 text-xs text-black dark:bg-neutral-700 dark:text-white">
                                            {getInitials(member.name)}
                                        </AvatarFallback>
                                    </Avatar>
                                </span>
                            </TooltipTrigger>
                            <TooltipContent>
                                {member.name} · {member.email}
                            </TooltipContent>
                        </Tooltip>
                    ))}
                    {overflowCount > 0 && (
                        <Badge variant="outline">+{overflowCount} more</Badge>
                    )}
                    {members.length === 0 && (
                        <span className="text-xs text-muted-foreground">
                            No members yet.
                        </span>
                    )}
                </div>

                <div className="flex flex-wrap items-center gap-1.5">
                    {projects.length === 0 ? (
                        <span className="text-xs text-muted-foreground">
                            No projects assigned
                        </span>
                    ) : (
                        projects.map((project) => (
                            <Badge key={project.id} variant="outline">
                                {project.name}
                            </Badge>
                        ))
                    )}
                </div>
            </CardContent>
            {(team.can.update || team.can.delete) && (
                <CardFooter className="justify-end gap-2">
                    {confirmingDelete ? (
                        <>
                            <span className="mr-auto text-xs text-muted-foreground">
                                Delete {team.name}?
                            </span>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setConfirmingDelete(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="button"
                                variant="destructive"
                                size="sm"
                                data-testid={`team-delete-confirm-${team.id}`}
                                onClick={() => {
                                    setConfirmingDelete(false);
                                    onDelete(team);
                                }}
                            >
                                Confirm
                            </Button>
                        </>
                    ) : (
                        <>
                            {team.can.update && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    data-testid={`team-edit-${team.id}`}
                                    onClick={() => onEdit(team)}
                                >
                                    <Pencil aria-hidden="true" />
                                    Edit
                                </Button>
                            )}
                            {team.can.delete && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive hover:text-destructive"
                                    data-testid={`team-delete-${team.id}`}
                                    onClick={() => setConfirmingDelete(true)}
                                >
                                    <Trash2 aria-hidden="true" />
                                    Delete
                                </Button>
                            )}
                        </>
                    )}
                </CardFooter>
            )}
        </Card>
    );
}
