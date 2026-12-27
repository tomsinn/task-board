<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;
use Illuminate\Database\Seeder;

class WikiPageSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $author = User::query()->where('email', 'admin@example.com')->first()
            ?? User::query()->orderBy('id')->first();

        $platform = Team::query()->where('name', 'Platform Engineering')->first();
        $design = Team::query()->where('name', 'Product Design')->first();
        $growth = Team::query()->where('name', 'Growth & Analytics')->first();

        if ($author === null || $platform === null || $design === null || $growth === null) {
            return;
        }

        $authorId = (int) $author->getKey();
        $api = Project::query()->where('key', 'API')->first();

        $handbook = $this->createPage($platform, null, null, $authorId, 0, [
            'title' => 'Platform Engineering Handbook',
            'slug' => 'platform-engineering-handbook',
            'icon' => '🧭',
            'is_pinned' => true,
            'content' => $this->platformHandbookContent(),
        ]);

        $this->createPage($platform, $api, $handbook, $authorId, 1, [
            'title' => 'On-Call Runbook',
            'slug' => 'on-call-runbook',
            'icon' => '🚨',
            'is_pinned' => false,
            'content' => $this->onCallRunbookContent(),
        ]);

        $this->createPage($platform, null, $handbook, $authorId, 2, [
            'title' => 'Deployment Guide',
            'slug' => 'deployment-guide',
            'icon' => '🚀',
            'is_pinned' => false,
            'content' => $this->deploymentGuideContent(),
        ]);

        $designSystem = $this->createPage($design, null, null, $authorId, 0, [
            'title' => 'Product Design System',
            'slug' => 'product-design-system',
            'icon' => '🎨',
            'is_pinned' => true,
            'content' => $this->designSystemContent(),
        ]);

        $this->createPage($design, null, $designSystem, $authorId, 1, [
            'title' => 'Accessibility Checklist',
            'slug' => 'accessibility-checklist',
            'icon' => '♿',
            'is_pinned' => false,
            'content' => $this->accessibilityChecklistContent(),
        ]);

        $playbook = $this->createPage($growth, null, null, $authorId, 0, [
            'title' => 'Growth Playbook',
            'slug' => 'growth-playbook',
            'icon' => '📈',
            'is_pinned' => true,
            'content' => $this->growthPlaybookContent(),
        ]);

        $this->createPage($growth, null, $playbook, $authorId, 1, [
            'title' => 'Experiment Backlog',
            'slug' => 'experiment-backlog',
            'icon' => '🧪',
            'is_pinned' => false,
            'content' => $this->experimentBacklogContent(),
        ]);
    }

    /**
     * Idempotently create a wiki page keyed by its team-scoped slug.
     *
     * @param  array{title: string, slug: string, icon: string, is_pinned: bool, content: string}  $spec
     */
    private function createPage(Team $team, ?Project $project, ?WikiPage $parent, int $authorId, int $position, array $spec): WikiPage
    {
        return WikiPage::firstOrCreate(
            ['team_id' => $team->getKey(), 'slug' => $spec['slug']],
            [
                'project_id' => $project?->getKey(),
                'parent_id' => $parent?->getKey(),
                'author_id' => $authorId,
                'updated_by_id' => $authorId,
                'title' => $spec['title'],
                'content' => $spec['content'],
                'icon' => $spec['icon'],
                'position' => $position,
                'is_pinned' => $spec['is_pinned'],
            ],
        );
    }

    /**
     * Root handbook for the Platform Engineering team.
     */
    private function platformHandbookContent(): string
    {
        return <<<'MD'
# Platform Engineering Handbook

Welcome to the **Platform Engineering** team wiki. Start here for onboarding,
conventions, and the services we operate.

## Team Charter

- We own the public API, the deployment pipeline, and the observability stack.
- Every service must have an owner, a runbook, and dashboards before launch.
- Incidents are blameless; postmortems are published within 48 hours.

## Quick Links

- On-Call Runbook — escalation and triage playbook
- Deployment Guide — pipeline stages and rollback procedure

> Questions? Ping `#platform` before opening an incident channel.
MD;
    }

    /**
     * Project-scoped on-call runbook for the Core API service.
     */
    private function onCallRunbookContent(): string
    {
        return <<<'MD'
# On-Call Runbook — Core API

Escalation and response playbook for the **Core API** service.

## Incident Response Checklist

- [ ] Acknowledge the alert within 10 minutes
- [ ] Open an incident channel and post an impact summary
- [ ] Check the Grafana dashboard: request rate, latency, error budget
- [ ] Roll back the last deploy if the regression started after a release

## Triage Commands

```bash
# Tail recent API errors
docker compose logs api --since 15m | grep ERROR

# Check Redis limiter health
redis-cli --latency
```

## Escalation Matrix

| Severity | Response time | Escalate to        |
|----------|---------------|--------------------|
| SEV-1    | 10 minutes    | Head of Platform   |
| SEV-2    | 30 minutes    | Team lead          |
| SEV-3    | Same day      | On-call rotation   |
MD;
    }

    /**
     * Deployment pipeline and rollback guide.
     */
    private function deploymentGuideContent(): string
    {
        return <<<'MD'
# Deployment Guide

## Pipeline Stages

1. Lint and static analysis
2. Test suite
3. Build the Docker image
4. Deploy to staging and run smoke tests
5. Promote to production

## Rollback Procedure

```bash
./vendor/bin/sail artisan down
git checkout <last-good-tag>
./vendor/bin/sail up -d --build
./vendor/bin/sail artisan migrate --force
./vendor/bin/sail artisan up
```

## Pre-Ship Checklist

- [ ] Changelog entry written
- [ ] Feature flags verified against the current rollout plan
- [ ] Post-deploy smoke test is green
MD;
    }

    /**
     * Root page for the Product Design team's design system.
     */
    private function designSystemContent(): string
    {
        return <<<'MD'
# Product Design System

The shared visual language for all customer-facing products.

## Foundations

- **Color**: 8-step tokens for each hue, WCAG AA contrast minimum
- **Spacing**: 4px base grid
- **Typography**: Inter for UI, Lora for marketing

## Components

Every component ships with light/dark variants, keyboard support, and
documented props before it is marked stable.

| Component   | Status | Owner          |
|-------------|--------|----------------|
| Button      | Stable | Design Systems |
| Dialog      | Stable | Design Systems |
| Command Bar | Beta   | Growth         |
MD;
    }

    /**
     * Pre-ship accessibility checklist for UI changes.
     */
    private function accessibilityChecklistContent(): string
    {
        return <<<'MD'
# Accessibility Checklist

Run through this checklist before shipping any UI change.

- [ ] All interactive elements are reachable with the keyboard
- [ ] Focus order follows the visual layout
- [ ] Color contrast meets WCAG AA (4.5:1 for body text)
- [ ] Form inputs have associated labels
- [ ] Motion respects `prefers-reduced-motion`
- [ ] Screen reader pass completed with VoiceOver and NVDA

## Resources

- axe-core scans run on every pull request
- Contrast linting lives in the design system repo
MD;
    }

    /**
     * Root page for the Growth & Analytics team's experiment process.
     */
    private function growthPlaybookContent(): string
    {
        return <<<'MD'
# Growth Playbook

How Growth & Analytics runs experiments and reports results.

## North-Star Metrics

- Weekly active workspaces
- Activation rate (signup to first project)
- Expansion revenue

## Experiment Cadence

1. Propose hypotheses in the experiment backlog
2. Score with ICE (Impact, Confidence, Ease)
3. Ship the A/B test with an 80% power target
4. Report results in the weekly digest

## Reporting Template

| Metric | Baseline | Variant | Lift | p-value |
|--------|----------|---------|------|---------|
MD;
    }

    /**
     * Prioritized experiment queue for the Growth & Analytics team.
     */
    private function experimentBacklogContent(): string
    {
        return <<<'MD'
# Experiment Backlog

Prioritized list of experiments awaiting design.

## Active Queue

- [ ] Onboarding checklist nudge (impact: high, ease: medium)
- [ ] Pricing page social proof module
- [ ] Digest email subject line test

## Backlog

| Idea                    | ICE score | Owner     |
|-------------------------|-----------|-----------|
| Referral incentive v2   | 7.2       | Growth PM |
| Trial extension flow    | 6.8       | Lifecycle |

> The scoring rubric lives in the Growth Playbook.
MD;
    }
}
