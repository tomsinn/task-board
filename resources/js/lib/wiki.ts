import { NONE_VALUE } from '@/lib/task-form';
import type {
    WikiBreadcrumb,
    WikiPage,
    WikiPageFormValues,
} from '@/types/wiki';

/** Rough reading speed (words per minute) used for the reading-time estimate. */
const WORDS_PER_MINUTE = 200;

/** Curated emoji presets for wiki page icons (B2B documentation oriented). */
export const WIKI_ICON_PRESETS: string[] = [
    '📄',
    '📚',
    '🚀',
    '💡',
    '⚙️',
    '🛠️',
    '📋',
    '✅',
    '🔒',
    '📊',
    '🧭',
    '🐛',
    '✨',
    '📌',
    '📁',
    '💬',
    '🎯',
    '🧪',
    '📦',
    '🔑',
    '📝',
    '🌐',
    '⚡',
    '🛡️',
    '📈',
    '🗺️',
    '🧩',
    '🚦',
    '📣',
    '🤝',
    '🏁',
    '🧠',
];

/**
 * Build empty form values for the wiki create flow, optionally pre-selecting
 * the parent page the user clicked "New subpage" under.
 */
export function defaultWikiFormValues(
    defaultParentId: number | null = null,
): WikiPageFormValues {
    return {
        title: '',
        content: '',
        icon: '',
        parent_id:
            defaultParentId !== null ? String(defaultParentId) : NONE_VALUE,
        is_pinned: false,
    };
}

/**
 * Convert a wiki page into select-safe form values for the inline editor.
 */
export function wikiPageToFormValues(page: WikiPage): WikiPageFormValues {
    return {
        title: page.title,
        content: page.content ?? '',
        icon: page.icon ?? '',
        parent_id:
            page.parent_id !== null ? String(page.parent_id) : NONE_VALUE,
        is_pinned: page.is_pinned,
    };
}

/**
 * Normalize wiki form values back into the POST/PATCH /wiki payload.
 */
export function wikiFormValuesToPayload(
    values: WikiPageFormValues,
): Record<string, string | boolean> {
    return {
        title: values.title.trim(),
        content: values.content.trim() === '' ? '' : values.content,
        icon: values.icon.trim(),
        parent_id: values.parent_id === NONE_VALUE ? '' : values.parent_id,
        is_pinned: values.is_pinned,
    };
}

/**
 * Collect the IDs of a page and all of its descendants, so parent selects
 * can exclude the subtree and prevent circular parent selection.
 */
export function collectWikiSubtreeIds(
    tree: WikiPage[],
    pageId: number,
): Set<number> {
    const ids = new Set<number>();

    const visit = (page: WikiPage): void => {
        ids.add(page.id);
        page.children.forEach(visit);
    };

    const findPage = (pages: WikiPage[]): WikiPage | null => {
        for (const page of pages) {
            if (page.id === pageId) {
                return page;
            }

            const nested = findPage(page.children);

            if (nested !== null) {
                return nested;
            }
        }

        return null;
    };

    const page = findPage(tree);

    if (page !== null) {
        visit(page);
    }

    return ids;
}

/**
 * Flatten the wiki tree into depth-indented select options, excluding the
 * given page and its descendants (circular-parent guard).
 */
export function flattenWikiTreeOptions(
    tree: WikiPage[],
    excludePageId: number | null = null,
): { value: string; label: string }[] {
    const excludedIds =
        excludePageId !== null
            ? collectWikiSubtreeIds(tree, excludePageId)
            : new Set<number>();
    const options: { value: string; label: string }[] = [];

    const visit = (pages: WikiPage[], depth: number): void => {
        pages.forEach((page) => {
            if (excludedIds.has(page.id)) {
                return;
            }

            options.push({
                value: String(page.id),
                label: `${'\u2013 '.repeat(depth)}${page.title}`,
            });

            visit(page.children, depth + 1);
        });
    };

    visit(tree, 0);

    return options;
}

/**
 * Find the breadcrumb trail (root to page, inclusive) for a page ID.
 * Returns an empty array when the page is not part of the tree.
 */
export function findWikiBreadcrumbTrail(
    tree: WikiPage[],
    pageId: number,
): WikiBreadcrumb[] {
    const trail: WikiBreadcrumb[] = [];

    const visit = (pages: WikiPage[], ancestry: WikiBreadcrumb[]): boolean => {
        for (const page of pages) {
            const nextAncestry = [
                ...ancestry,
                { id: page.id, title: page.title, slug: page.slug },
            ];

            if (page.id === pageId) {
                trail.push(...nextAncestry);

                return true;
            }

            if (visit(page.children, nextAncestry)) {
                return true;
            }
        }

        return false;
    };

    visit(tree, []);

    return trail;
}

/**
 * Filter the wiki tree by a case-insensitive term matched against titles and
 * slugs. Matching pages keep their full subtree; non-matching ancestors of
 * matches are kept so the branch stays visible.
 */
export function filterWikiTree(tree: WikiPage[], term: string): WikiPage[] {
    const normalized = term.trim().toLowerCase();

    if (normalized === '') {
        return tree;
    }

    const filterNode = (page: WikiPage): WikiPage | null => {
        const matches =
            page.title.toLowerCase().includes(normalized) ||
            page.slug.toLowerCase().includes(normalized);

        if (matches) {
            return page;
        }

        const children = page.children
            .map(filterNode)
            .filter((child): child is WikiPage => child !== null);

        return children.length > 0 ? { ...page, children } : null;
    };

    return tree
        .map(filterNode)
        .filter((page): page is WikiPage => page !== null);
}

/**
 * Estimate the reading time of a wiki page in whole minutes (minimum 1).
 */
export function estimateReadingTimeMinutes(content: string | null): number {
    const words = (content ?? '')
        .trim()
        .split(/\s+/)
        .filter((word) => word !== '').length;

    return Math.max(1, Math.ceil(words / WORDS_PER_MINUTE));
}

/**
 * Find a wiki page anywhere in the tree by its ID.
 */
export function findWikiPageById(
    tree: WikiPage[],
    pageId: number,
): WikiPage | null {
    for (const page of tree) {
        if (page.id === pageId) {
            return page;
        }

        const nested = findWikiPageById(page.children, pageId);

        if (nested !== null) {
            return nested;
        }
    }

    return null;
}
