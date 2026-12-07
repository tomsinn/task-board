import { router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
} from '@/components/ui/select';
import boardRoutes from '@/routes/board';
import type { BoardProjectSummary } from '@/types/board';

type Props = {
    projects: BoardProjectSummary[];
    currentProject: BoardProjectSummary;
};

export function ProjectSwitcher({ projects, currentProject }: Props) {
    return (
        <Select
            value={String(currentProject.id)}
            onValueChange={(value) =>
                router.get(boardRoutes.show.url({ project: Number(value) }))
            }
        >
            <SelectTrigger className="w-64 gap-2">
                <Badge variant="secondary" className="font-mono text-xs">
                    {currentProject.key}
                </Badge>
                <span className="truncate">{currentProject.name}</span>
            </SelectTrigger>
            <SelectContent>
                {projects.map((project) => (
                    <SelectItem key={project.id} value={String(project.id)}>
                        <Badge
                            variant="secondary"
                            className="font-mono text-xs"
                        >
                            {project.key}
                        </Badge>
                        <span className="truncate">{project.name}</span>
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
