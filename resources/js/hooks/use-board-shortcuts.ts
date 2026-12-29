import { useEffect } from 'react';

export type UseBoardShortcutsOptions = {
    canEdit: boolean;
    isBlocked: boolean;
    onCreateTask: () => void;
};

const EDITABLE_TAGS = new Set(['INPUT', 'TEXTAREA', 'SELECT']);

function isEditableTarget(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    return EDITABLE_TAGS.has(target.tagName) || target.isContentEditable;
}

/**
 * Registers keyboard shortcuts for the Kanban board. Pressing "c" opens
 * the create task sheet, unless editing is disabled, a modifier key is
 * held, focus is inside an editable element, or a sheet/dialog is open.
 */
export function useBoardShortcuts({
    canEdit,
    isBlocked,
    onCreateTask,
}: UseBoardShortcutsOptions): void {
    useEffect(() => {
        const handleKeyDown = (event: KeyboardEvent): void => {
            if (
                !canEdit ||
                isBlocked ||
                event.metaKey ||
                event.ctrlKey ||
                event.altKey ||
                event.key.toLowerCase() !== 'c' ||
                isEditableTarget(event.target)
            ) {
                return;
            }

            event.preventDefault();
            onCreateTask();
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [canEdit, isBlocked, onCreateTask]);
}
