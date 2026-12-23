import { LaravelArtwork } from './laravel-artwork';
import {
    FilamentMark,
    InertiaMark,
    ReactMark,
    ShadcnUiMark,
} from './tech-stack-marks';

const technologies = [
    { name: 'React 19', role: 'Typed component UI', mark: ReactMark },
    {
        name: 'Inertia.js v3',
        role: 'Server-driven SPA routing',
        mark: InertiaMark,
    },
    {
        name: 'shadcn/ui',
        role: 'Accessible component primitives',
        mark: ShadcnUiMark,
    },
    {
        name: 'Filament v5',
        role: 'Admin panel & resources',
        mark: FilamentMark,
    },
];

/**
 * "Built with" strip shown at the bottom of the welcome page, right
 * above the footer. Pairs the layered Laravel 13 artwork with compact
 * currentColor marks for the rest of the stack.
 */
export function TechStackShowcase() {
    return (
        <section className="pb-16">
            <div className="rounded-xl border bg-card p-6 shadow-xs sm:p-8">
                <div className="flex flex-col items-center gap-8 lg:flex-row lg:gap-12">
                    <LaravelArtwork />
                    <div className="w-full">
                        <p className="text-xs font-semibold tracking-widest text-muted-foreground uppercase">
                            Built with
                        </p>
                        <h2 className="mt-2 text-xl font-semibold tracking-tight sm:text-2xl">
                            A modern, production-grade stack
                        </h2>
                        <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                            Laravel 13 on the server, React 19 with Inertia.js
                            on the client, and shadcn/ui with Tailwind CSS v4
                            for the interface — with Filament v5 powering the
                            admin panel.
                        </p>
                        <div className="mt-6 grid gap-3 sm:grid-cols-2">
                            {technologies.map(({ name, role, mark: Mark }) => (
                                <div
                                    key={name}
                                    className="flex items-center gap-3 rounded-lg bg-muted/60 p-3"
                                >
                                    <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-card text-foreground/80 shadow-xs">
                                        <Mark className="size-4.5" />
                                    </span>
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-semibold">
                                            {name}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {role}
                                        </p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}
