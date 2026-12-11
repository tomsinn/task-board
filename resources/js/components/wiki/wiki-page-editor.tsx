import { useMemo } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { NONE_VALUE } from '@/lib/task-form';
import { flattenWikiTreeOptions } from '@/lib/wiki';
import type { WikiPage, WikiPageFormValues } from '@/types/wiki';

type Props = {
    page: WikiPage;
    tree: WikiPage[];
    values: WikiPageFormValues;
    errors: Partial<Record<keyof WikiPageFormValues, string>>;
    processing: boolean;
    canSubmit: boolean;
    setValue: <K extends keyof WikiPageFormValues>(
        key: K,
        value: WikiPageFormValues[K],
    ) => void;
    onSubmit: () => void;
    onCancel: () => void;
};

const TEXTAREA_CLASSNAME =
    'flex min-h-40 w-full flex-1 rounded-md border border-input bg-transparent px-3 py-2 font-mono text-sm shadow-xs transition-colors outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50';

/**
 * Inline markdown editor for an existing wiki page: title, icon, parent
 * page (self and descendants excluded to prevent circular nesting), pinned
 * flag, and the content textarea.
 */
export function WikiPageEditor({
    page,
    tree,
    values,
    errors,
    processing,
    canSubmit,
    setValue,
    onSubmit,
    onCancel,
}: Props) {
    const parentOptions = useMemo(
        () => [
            { value: NONE_VALUE, label: 'No parent (root level)' },
            ...flattenWikiTreeOptions(tree, page.id),
        ],
        [tree, page.id],
    );

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        onSubmit();
    };

    return (
        <form
            onSubmit={handleSubmit}
            className="flex h-full flex-col gap-4 rounded-xl border bg-card p-6"
            data-testid="wiki-page-editor"
        >
            <div className="grid gap-4 md:grid-cols-2">
                <div className="grid gap-1.5">
                    <Label htmlFor="wiki-title">Title</Label>
                    <Input
                        id="wiki-title"
                        value={values.title}
                        maxLength={200}
                        onChange={(event) =>
                            setValue('title', event.target.value)
                        }
                        placeholder="Page title"
                        data-testid="wiki-title-input"
                    />
                    <InputError message={errors.title} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="wiki-icon">Icon</Label>
                    <Input
                        id="wiki-icon"
                        value={values.icon}
                        maxLength={16}
                        onChange={(event) =>
                            setValue('icon', event.target.value)
                        }
                        placeholder="Optional emoji, e.g. 📘"
                    />
                    <InputError message={errors.icon} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="wiki-parent">Parent page</Label>
                    <Select
                        value={values.parent_id}
                        onValueChange={(value) => setValue('parent_id', value)}
                    >
                        <SelectTrigger id="wiki-parent" className="w-full">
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
                    <InputError message={errors.parent_id} />
                </div>

                <div className="flex items-center gap-2 md:pt-6">
                    <Checkbox
                        id="wiki-pinned"
                        checked={values.is_pinned}
                        onCheckedChange={(checked) =>
                            setValue('is_pinned', checked === true)
                        }
                    />
                    <Label htmlFor="wiki-pinned" className="font-normal">
                        Pin to the top of the tree
                    </Label>
                </div>
            </div>

            <div className="grid min-h-0 flex-1 gap-1.5">
                <Label htmlFor="wiki-content">Content</Label>
                <textarea
                    id="wiki-content"
                    rows={14}
                    className={TEXTAREA_CLASSNAME}
                    value={values.content}
                    onChange={(event) =>
                        setValue('content', event.target.value)
                    }
                    placeholder="Write in Markdown…"
                    data-testid="wiki-content-input"
                />
                <InputError message={errors.content} />
            </div>

            <div className="flex items-center justify-end gap-2">
                <Button
                    type="button"
                    variant="secondary"
                    onClick={onCancel}
                    disabled={processing}
                >
                    Cancel
                </Button>
                <Button
                    type="submit"
                    disabled={processing || !canSubmit}
                    data-testid="wiki-save-button"
                >
                    {processing ? 'Saving…' : 'Save changes'}
                </Button>
            </div>
        </form>
    );
}
