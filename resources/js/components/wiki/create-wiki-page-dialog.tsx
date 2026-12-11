import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useCreateWikiPage } from '@/hooks/use-create-wiki-page';
import { NONE_VALUE } from '@/lib/task-form';
import { flattenWikiTreeOptions } from '@/lib/wiki';
import type { WikiPage } from '@/types/wiki';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    teamId: number;
    defaultParentId: number | null;
    tree: WikiPage[];
};

const TEXTAREA_CLASSNAME =
    'flex min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 font-mono text-sm shadow-xs transition-colors outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50';

/**
 * Modal for creating a wiki page inside the active team, optionally nested
 * under a parent page ("New subpage" flow).
 */
export function CreateWikiPageDialog({
    open,
    onOpenChange,
    teamId,
    defaultParentId,
    tree,
}: Props) {
    const create = useCreateWikiPage(teamId, defaultParentId, open);

    const parentOptions = [
        { value: NONE_VALUE, label: 'No parent (root level)' },
        ...flattenWikiTreeOptions(tree),
    ];

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        create.submitCreate(() => onOpenChange(false));
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogTitle>New wiki page</DialogTitle>
                <DialogDescription>
                    Markdown is supported. The page is added to the selected
                    team&rsquo;s wiki tree.
                </DialogDescription>

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="create-wiki-title">Title</Label>
                        <Input
                            id="create-wiki-title"
                            value={create.values.title}
                            maxLength={200}
                            onChange={(event) =>
                                create.setValue('title', event.target.value)
                            }
                            placeholder="Page title"
                            data-testid="create-wiki-title"
                        />
                        <InputError message={create.errors.title} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="create-wiki-parent">
                                Parent page
                            </Label>
                            <Select
                                value={create.values.parent_id}
                                onValueChange={(value) =>
                                    create.setValue('parent_id', value)
                                }
                            >
                                <SelectTrigger
                                    id="create-wiki-parent"
                                    className="w-full"
                                >
                                    <SelectValue placeholder="No parent" />
                                </SelectTrigger>
                                <SelectContent>
                                    {parentOptions.map((option) => (
                                        <SelectItem
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={create.errors.parent_id} />
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="create-wiki-icon">Icon</Label>
                            <Input
                                id="create-wiki-icon"
                                value={create.values.icon}
                                maxLength={16}
                                onChange={(event) =>
                                    create.setValue('icon', event.target.value)
                                }
                                placeholder="Optional emoji, e.g. 📘"
                            />
                            <InputError message={create.errors.icon} />
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="create-wiki-content">Content</Label>
                        <textarea
                            id="create-wiki-content"
                            rows={6}
                            className={TEXTAREA_CLASSNAME}
                            value={create.values.content}
                            onChange={(event) =>
                                create.setValue('content', event.target.value)
                            }
                            placeholder="Write in Markdown… (optional)"
                        />
                        <InputError message={create.errors.content} />
                    </div>

                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="create-wiki-pinned"
                            checked={create.values.is_pinned}
                            onCheckedChange={(checked) =>
                                create.setValue('is_pinned', checked === true)
                            }
                        />
                        <Label
                            htmlFor="create-wiki-pinned"
                            className="font-normal"
                        >
                            Pin to the top of the tree
                        </Label>
                    </div>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button type="button" variant="secondary">
                                Cancel
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            disabled={create.processing || !create.canSubmit}
                            data-testid="confirm-create-wiki-page"
                        >
                            {create.processing ? 'Creating…' : 'Create page'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
