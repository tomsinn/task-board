/**
 * Compact currentColor marks for the "Built with" technology showcase.
 * Every mark inherits its color from the surrounding text so it adapts
 * to light and dark themes without extra classes.
 */

type MarkProps = { className?: string };

export function ReactMark({ className }: MarkProps) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            className={className}
            aria-hidden="true"
        >
            <circle cx="12" cy="12" r="1.9" fill="currentColor" />
            <g stroke="currentColor" strokeWidth="1.1">
                <ellipse cx="12" cy="12" rx="9.5" ry="3.8" />
                <ellipse
                    cx="12"
                    cy="12"
                    rx="9.5"
                    ry="3.8"
                    transform="rotate(60 12 12)"
                />
                <ellipse
                    cx="12"
                    cy="12"
                    rx="9.5"
                    ry="3.8"
                    transform="rotate(120 12 12)"
                />
            </g>
        </svg>
    );
}

/** Inertia.js — double chevron. */
export function InertiaMark({ className }: MarkProps) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2.4"
            strokeLinecap="round"
            strokeLinejoin="round"
            className={className}
            aria-hidden="true"
        >
            <path d="m4 5 7 7-7 7" />
            <path d="m13 5 7 7-7 7" />
        </svg>
    );
}

/** shadcn/ui — two diagonal lines on the authentic 0 0 256 256 grid. */
export function ShadcnUiMark({ className }: MarkProps) {
    return (
        <svg
            viewBox="0 0 256 256"
            fill="none"
            stroke="currentColor"
            strokeWidth="40"
            strokeLinecap="square"
            className={className}
            aria-hidden="true"
        >
            <path d="M24 232 232 24" />
            <path d="M120 232 232 120" />
        </svg>
    );
}

/** Filament — layered "F" bars with decreasing opacity. */
export function FilamentMark({ className }: MarkProps) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="currentColor"
            className={className}
            aria-hidden="true"
        >
            <rect x="4" y="3" width="4" height="18" rx="1" />
            <rect x="8" y="3" width="12" height="4" rx="1" opacity="0.75" />
            <rect x="8" y="10" width="8" height="4" rx="1" opacity="0.45" />
        </svg>
    );
}
