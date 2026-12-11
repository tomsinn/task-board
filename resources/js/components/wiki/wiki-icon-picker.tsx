import { SmilePlus } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { WIKI_ICON_PRESETS } from '@/lib/wiki';
import { cn } from '@/lib/utils';

type Props = {
    value: string;
    onChange: (icon: string) => void;
    id?: string;
};

/**
 * Clickable icon picker for wiki pages: a compact trigger showing the
 * selected emoji, a grid of curated presets, a remove action, and an
 * optional free-form paste input. Closes on preset selection, outside
 * click, or Escape.
 */
export function WikiIconPicker({ value, onChange, id }: Props) {
    const [open, setOpen] = useState(false);
    const containerRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        const handlePointerDown = (event: MouseEvent): void => {
            if (
                containerRef.current !== null &&
                !containerRef.current.contains(event.target as Node)
            ) {
                setOpen(false);
            }
        };

        const handleKeyDown = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('mousedown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [open]);

    const selectPreset = (icon: string): void => {
        onChange(icon);
        setOpen(false);
    };

    return (
        <div ref={containerRef} className="relative">
            <Button
                id={id}
                type="button"
                variant="outline"
                className="w-full justify-start gap-2 font-normal"
                aria-haspopup="dialog"
                aria-expanded={open}
                onClick={() => setOpen((previous) => !previous)}
                data-testid="wiki-icon-picker-trigger"
            >
                {value !== '' ? (
                    <span aria-hidden="true">{value}</span>
                ) : (
                    <SmilePlus
                        className="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                )}
                <span className="truncate text-muted-foreground">
                    {value !== '' ? 'Change icon' : 'Pick an icon'}
                </span>
            </Button>

            {open && (
                <div
                    className="absolute z-50 mt-2 w-80 rounded-lg border bg-popover p-3 text-popover-foreground shadow-md"
                    data-testid="wiki-icon-picker-panel"
                >
                    <div className="grid grid-cols-8 gap-1">
                        {WIKI_ICON_PRESETS.map((preset) => (
                            <button
                                key={preset}
                                type="button"
                                className={cn(
                                    'flex size-8 cursor-pointer items-center justify-center rounded-md text-base transition-colors hover:bg-accent',
                                    value === preset &&
                                        'bg-accent ring-1 ring-border',
                                )}
                                aria-pressed={value === preset}
                                onClick={() => selectPreset(preset)}
                            >
                                <span aria-hidden="true">{preset}</span>
                            </button>
                        ))}
                    </div>

                    {value !== '' && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="mt-2 w-full justify-start text-muted-foreground"
                            onClick={() => selectPreset('')}
                            data-testid="wiki-icon-picker-remove"
                        >
                            Remove icon
                        </Button>
                    )}

                    <div className="mt-2 border-t pt-2">
                        <Input
                            value={value}
                            maxLength={16}
                            onChange={(event) => onChange(event.target.value)}
                            placeholder="Or paste an emoji…"
                            aria-label="Custom icon"
                        />
                    </div>
                </div>
            )}
        </div>
    );
}
