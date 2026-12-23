import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Sparkles } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { CapabilitiesGrid } from '@/components/welcome/capabilities-grid';
import { TechStackShowcase } from '@/components/welcome/tech-stack-showcase';
import { WorkspacePreview } from '@/components/welcome/workspace-preview';
import { ThemeToggle } from '@/components/theme-toggle';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard, home, login, register } from '@/routes';
import type { PageProps } from '@/types';

export default function Welcome() {
    const { auth, name, canRegister } = usePage<PageProps>().props;

    // Registration is enabled by default (Fortify ships with the
    // registration feature on) but can be disabled per deployment by
    // sharing an explicit canRegister prop.
    const showRegister = auth.user === null && canRegister !== false;
    const primaryCta = auth.user
        ? dashboard()
        : showRegister
          ? register()
          : login();
    const primaryCtaLabel = auth.user
        ? 'Open dashboard'
        : showRegister
          ? 'Get started free'
          : 'Log in';

    return (
        <>
            <Head title="Welcome" />
            <div className="min-h-screen bg-background text-foreground">
                <header className="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-6 py-4">
                    <Link
                        href={home()}
                        className="flex items-center rounded-md focus-visible:ring-2 focus-visible:ring-ring/50 focus-visible:outline-2 focus-visible:outline-offset-2"
                    >
                        <AppLogo />
                    </Link>
                    <nav className="flex items-center gap-2">
                        <ThemeToggle />
                        {auth.user ? (
                            <Button asChild size="sm">
                                <Link href={dashboard()}>Dashboard</Link>
                            </Button>
                        ) : (
                            <>
                                <Button asChild variant="ghost" size="sm">
                                    <Link href={login()}>Log in</Link>
                                </Button>
                                {showRegister && (
                                    <Button asChild size="sm">
                                        <Link href={register()}>
                                            Get started
                                        </Link>
                                    </Button>
                                )}
                            </>
                        )}
                    </nav>
                </header>

                <main className="mx-auto w-full max-w-6xl px-6">
                    <section className="flex flex-col items-center pt-12 pb-14 text-center sm:pt-20">
                        <Badge
                            variant="secondary"
                            className="mb-5 gap-1.5 py-1 pr-3 pl-2.5"
                        >
                            <Sparkles className="size-3.5" />
                            Your team&apos;s work, one workspace
                        </Badge>
                        <h1 className="max-w-3xl text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
                            Plan sprints, track time, and bill clients — all in{' '}
                            {name}
                        </h1>
                        <p className="mt-5 max-w-2xl text-base leading-relaxed text-muted-foreground sm:text-lg">
                            {name} brings your Kanban boards, sprint planning,
                            time tracking, client invoicing, and team wiki
                            together in one fast, role-aware workspace.
                        </p>
                        <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                            <Button asChild size="lg">
                                <Link href={primaryCta}>
                                    {primaryCtaLabel}
                                    <ArrowRight className="size-4" />
                                </Link>
                            </Button>
                            <Button asChild variant="outline" size="lg">
                                <a href="#preview">See it in action</a>
                            </Button>
                        </div>
                    </section>
                    <section id="preview" className="scroll-mt-6 pb-16">
                        <WorkspacePreview />
                    </section>

                    <section className="pb-16">
                        <div className="mx-auto max-w-2xl text-center">
                            <h2 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                                Everything your team needs
                            </h2>
                            <p className="mt-3 text-sm text-muted-foreground sm:text-base">
                                Purpose-built tools for delivery teams, from
                                first backlog grooming to final invoice.
                            </p>
                        </div>
                        <div className="mt-10">
                            <CapabilitiesGrid />
                        </div>
                    </section>

                    <section className="pb-16">
                        <div className="flex flex-col items-center gap-5 rounded-xl border bg-card px-6 py-12 text-center shadow-sm">
                            <h2 className="max-w-xl text-2xl font-semibold tracking-tight text-balance sm:text-3xl">
                                Ready to ship faster?
                            </h2>
                            <p className="max-w-lg text-sm text-muted-foreground sm:text-base">
                                Set up your first board in minutes. Invite your
                                team, start a sprint, and keep every hour
                                billable.
                            </p>
                            <Button asChild size="lg">
                                <Link href={primaryCta}>
                                    {primaryCtaLabel}
                                    <ArrowRight className="size-4" />
                                </Link>
                            </Button>
                        </div>
                    </section>

                    <TechStackShowcase />
                </main>

                <footer className="border-t">
                    <div className="mx-auto flex w-full max-w-6xl flex-col items-center justify-between gap-3 px-6 py-6 text-sm text-muted-foreground sm:flex-row">
                        <div className="flex items-center">
                            <AppLogo />
                        </div>
                        <p>
                            © {new Date().getFullYear()} {name}. Built with
                            Laravel &amp; React.
                        </p>
                    </div>
                </footer>
            </div>
        </>
    );
}
