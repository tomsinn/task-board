import { describe, expect, it } from 'vite-plus/test';
import { cn, toUrl } from '@/lib/utils';

describe('cn', () => {
    it('joins class strings', () => {
        expect(cn('px-2', 'py-1')).toBe('px-2 py-1');
    });

    it('skips falsy values', () => {
        expect(cn('px-2', false, undefined, null, 'py-1')).toBe('px-2 py-1');
        expect(cn(false, 0, '')).toBe('');
    });

    it('merges conditional objects', () => {
        expect(cn({ 'px-2': true, hidden: false, 'py-1': 1 })).toBe(
            'px-2 py-1',
        );
    });

    it('dedupes conflicting tailwind utilities via tailwind-merge', () => {
        expect(cn('px-2', 'px-4')).toBe('px-4');
        expect(cn('text-sm font-bold', 'font-semibold')).toBe(
            'text-sm font-semibold',
        );
    });

    it('returns an empty string for no inputs', () => {
        expect(cn()).toBe('');
    });
});

describe('toUrl', () => {
    it('passes string URLs through', () => {
        expect(toUrl('/teams')).toBe('/teams');
        expect(toUrl('https://example.com/board')).toBe(
            'https://example.com/board',
        );
    });

    it('unwraps Inertia link objects to their url', () => {
        expect(toUrl({ url: '/teams', method: 'get' })).toBe('/teams');
        expect(toUrl({ url: '/teams', method: 'post' })).toBe('/teams');
    });
});
