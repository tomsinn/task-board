import { describe, expect, it } from 'vite-plus/test';
import {
    docsModules,
    docsQueryMatches,
    docsRoleCapabilities,
    docsRoles,
    docsShortcuts,
    filterDocsModules,
    filterDocsRoleCapabilities,
    filterDocsRoles,
    filterDocsShortcuts,
} from '@/lib/docs-content';

describe('docsQueryMatches', () => {
    it('matches an empty or whitespace-only query against everything', () => {
        expect(docsQueryMatches('', 'anything')).toBe(true);
        expect(docsQueryMatches('   ')).toBe(true);
    });

    it('matches case-insensitively across joined fields', () => {
        expect(docsQueryMatches('Kanban', 'kanban board')).toBe(true);
        expect(docsQueryMatches('BOARD', 'columns board')).toBe(true);
    });

    it('does not match across field boundaries', () => {
        expect(docsQueryMatches('board task')).toBe(false);
    });

    it('returns false for non-matching queries', () => {
        expect(docsQueryMatches('zebra', 'kanban board')).toBe(false);
    });
});

describe('filterDocsModules', () => {
    it('returns every module for an empty query', () => {
        expect(filterDocsModules(docsModules, '')).toHaveLength(
            docsModules.length,
        );
    });

    it('matches the teams module by title and keywords', () => {
        const filtered = filterDocsModules(docsModules, 'roster');

        expect(filtered.map((module) => module.id)).toEqual(['teams']);
    });

    it('matches modules by keyword only', () => {
        const filtered = filterDocsModules(docsModules, 'scrum');

        expect(filtered.map((module) => module.id)).toEqual([
            'sprints-backlog',
        ]);
    });

    it('matches modules by capability text', () => {
        const filtered = filterDocsModules(docsModules, 'DomPDF');

        expect(filtered.map((module) => module.id)).toEqual([
            'client-invoicing',
        ]);
    });

    it('returns nothing when no module matches', () => {
        expect(filterDocsModules(docsModules, 'zzz-no-match')).toEqual([]);
    });
});

describe('filterDocsShortcuts', () => {
    it('matches shortcuts by key names', () => {
        const filtered = filterDocsShortcuts(docsShortcuts, 'Cmd');

        expect(filtered.map((shortcut) => shortcut.id)).toEqual([
            'global-search',
        ]);
    });

    it('matches shortcuts by scope', () => {
        const filtered = filterDocsShortcuts(docsShortcuts, 'Kanban board');

        expect(filtered.map((shortcut) => shortcut.id)).toEqual([
            'quick-create-task',
            'task-deep-link',
        ]);
    });

    it('returns nothing when no shortcut matches', () => {
        expect(filterDocsShortcuts(docsShortcuts, 'zzz')).toEqual([]);
    });
});

describe('filterDocsRoles', () => {
    it('matches roles by name', () => {
        const filtered = filterDocsRoles(docsRoles, 'viewer');

        expect(filtered.map((role) => role.name)).toEqual(['viewer']);
    });

    it('matches roles by summary text', () => {
        const filtered = filterDocsRoles(docsRoles, 'Read-only');

        expect(filtered.map((role) => role.name)).toEqual(['viewer']);
    });
});

describe('filterDocsRoleCapabilities', () => {
    it('matches capabilities by name', () => {
        const filtered = filterDocsRoleCapabilities(
            docsRoleCapabilities,
            'invoices',
        );

        expect(filtered.map((capability) => capability.capability)).toEqual([
            'Manage clients & invoices',
        ]);
    });

    it('matches capabilities by allowed role names', () => {
        const filtered = filterDocsRoleCapabilities(
            docsRoleCapabilities,
            'super-admin',
        );

        expect(filtered).toHaveLength(docsRoleCapabilities.length);
    });

    it('returns nothing when no capability matches', () => {
        expect(filterDocsRoleCapabilities(docsRoleCapabilities, 'zzz')).toEqual(
            [],
        );
    });
});
