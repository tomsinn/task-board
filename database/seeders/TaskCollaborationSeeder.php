<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskSubtask;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskCollaborationSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ($this->collaborationData() as $taskKey => $collaboration) {
            $task = Task::query()->where('key', $taskKey)->first();

            if ($task === null) {
                continue;
            }

            $taskId = (int) $task->getKey();

            foreach ($collaboration['subtasks'] as $subtask) {
                TaskSubtask::firstOrCreate(
                    ['task_id' => $taskId, 'title' => $subtask['title']],
                    [
                        'is_completed' => $subtask['is_completed'],
                        'position' => $subtask['position'],
                    ],
                );
            }

            foreach ($collaboration['comments'] as $comment) {
                $authorId = User::query()->where('email', $comment['author_email'])->value('id');

                if ($authorId === null) {
                    continue;
                }

                TaskComment::firstOrCreate([
                    'task_id' => $taskId,
                    'user_id' => $authorId,
                    'body' => $comment['body'],
                ]);
            }
        }
    }

    /**
     * Checklist items and discussion for the active demo tasks.
     *
     * @return array<string, array{
     *     subtasks: list<array{title: string, is_completed: bool, position: int}>,
     *     comments: list<array{author_email: string, body: string}>,
     * }>
     */
    private function collaborationData(): array
    {
        return [
            'PORT-1' => [
                'subtasks' => [
                    ['title' => 'Map the current signup journey and audit drop-off points', 'is_completed' => true, 'position' => 1],
                    ['title' => 'Wireframe the new three-step onboarding flow', 'is_completed' => true, 'position' => 2],
                    ['title' => 'Draft empty states for workspace creation', 'is_completed' => false, 'position' => 3],
                    ['title' => 'Review mockups with the support team', 'is_completed' => false, 'position' => 4],
                ],
                'comments' => [
                    [
                        'author_email' => 'admin@example.com',
                        'body' => 'Kickoff notes are in the epic. Please keep the flow to three steps max — anything longer tests poorly with new workspaces.',
                    ],
                    [
                        'author_email' => 'editor@example.com',
                        'body' => 'First wireframes are up in Figma. The invite-teammates step can probably be optional; watching the funnel data, most solo users skip it.',
                    ],
                ],
            ],
            'PORT-3' => [
                'subtasks' => [
                    ['title' => 'Aggregate usage events into monthly totals', 'is_completed' => true, 'position' => 1],
                    ['title' => 'Design the billing summary table', 'is_completed' => true, 'position' => 2],
                    ['title' => 'Add the upcoming invoice estimate callout', 'is_completed' => false, 'position' => 3],
                ],
                'comments' => [
                    [
                        'author_email' => 'member@example.com',
                        'body' => 'Heads up: the estimate callout needs the tax basis points from the draft invoice, not the last paid one. I hit this on staging.',
                    ],
                ],
            ],
            'PORT-4' => [
                'subtasks' => [
                    ['title' => 'Reproduce the 500 with a legacy invoice fixture', 'is_completed' => true, 'position' => 1],
                    ['title' => 'Null-check legacy plan fixtures in the PDF renderer', 'is_completed' => false, 'position' => 2],
                    ['title' => 'Add a regression test for invoices older than 12 months', 'is_completed' => false, 'position' => 3],
                ],
                'comments' => [
                    [
                        'author_email' => 'member@example.com',
                        'body' => 'Confirmed the repro: the legacy plan fixture serializes to null and the Blade template dereferences it directly. Fix is a one-liner plus a guard in the action.',
                    ],
                    [
                        'author_email' => 'admin@example.com',
                        'body' => 'Let\'s ship the guard behind the hotfix flag so support can regenerate invoices for affected customers today.',
                    ],
                ],
            ],
            'API-1' => [
                'subtasks' => [
                    ['title' => 'Define the URI versioning scheme and router middleware', 'is_completed' => true, 'position' => 1],
                    ['title' => 'Generate the OpenAPI 3.1 spec from the routes', 'is_completed' => false, 'position' => 2],
                    ['title' => 'Write the v1 deprecation policy', 'is_completed' => false, 'position' => 3],
                ],
                'comments' => [
                    [
                        'author_email' => 'editor@example.com',
                        'body' => 'Proposal: version in the path (/v2/...) instead of headers. Easier to cache, and the developer portal can group endpoints per version automatically.',
                    ],
                ],
            ],
            'API-3' => [
                'subtasks' => [
                    ['title' => 'Cap Redis limiter key TTL', 'is_completed' => true, 'position' => 1],
                    ['title' => 'Add a load regression test for disconnecting clients', 'is_completed' => false, 'position' => 2],
                ],
                'comments' => [
                    [
                        'author_email' => 'viewer@example.com',
                        'body' => 'Profiling shows the leak is the sliding-window cleanup job holding references for aborted requests. TTL cap plus explicit release on kernel terminate should fix it.',
                    ],
                    [
                        'author_email' => 'editor@example.com',
                        'body' => 'Please also log the key count every minute — we got burned by this silently in May and had no metric to catch it.',
                    ],
                ],
            ],
            'MOB-1' => [
                'subtasks' => [
                    ['title' => 'Choose the SQLite schema for the cached board', 'is_completed' => true, 'position' => 1],
                    ['title' => 'Implement the sync-on-reconnect mutation queue', 'is_completed' => false, 'position' => 2],
                    ['title' => 'Handle schema migrations while offline', 'is_completed' => false, 'position' => 3],
                ],
                'comments' => [
                    [
                        'author_email' => 'admin@example.com',
                        'body' => 'Cache keeps only columns visible on the board plus the tasks in the active sprint — full-project sync blows past the 50MB budget on large boards.',
                    ],
                ],
            ],
        ];
    }
}
