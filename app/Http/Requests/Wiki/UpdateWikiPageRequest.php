<?php

declare(strict_types=1);

namespace App\Http\Requests\Wiki;

use App\Models\Project;
use App\Models\WikiPage;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Stringable;

class UpdateWikiPageRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Page authorization is enforced by the controller via the WikiPagePolicy.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $page = $this->wikiPage();

                    if ($value === null || $page === null) {
                        return;
                    }

                    $belongs = Project::query()
                        ->whereKey((int) $value)
                        ->whereHas('teams', fn (Builder $query): Builder => $query->whereKey((int) $page->team_id))
                        ->exists();

                    if (! $belongs) {
                        $fail('The selected project does not belong to the page team.');
                    }
                },
            ],
            'parent_id' => $this->parentRules(),
            'title' => ['required', 'string', 'max:200'],
            'content' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:16'],
            'is_pinned' => ['boolean'],
        ];
    }

    /**
     * Build the validation rules for the optional parent page assignment.
     *
     * The parent must belong to the page team and must not introduce a cycle.
     *
     * @return array<int, ValidationRule|Stringable|Closure|string>
     */
    private function parentRules(): array
    {
        return [
            'nullable',
            'integer',
            Rule::exists('wiki_pages', 'id'),
            function (string $attribute, mixed $value, Closure $fail): void {
                $page = $this->wikiPage();

                if ($value === null || $page === null) {
                    return;
                }

                $parent = WikiPage::query()->whereKey((int) $value)->first();

                if ($parent === null) {
                    return;
                }

                if ((int) $parent->team_id !== (int) $page->team_id) {
                    $fail('The selected parent page does not belong to the page team.');

                    return;
                }

                if ($this->isSelfOrDescendant($parent, $page)) {
                    $fail('The selected parent page cannot be the page itself or one of its descendants.');
                }
            },
        ];
    }

    /**
     * Resolve the wiki page bound to the current route, if any.
     */
    private function wikiPage(): ?WikiPage
    {
        $page = $this->route('wikiPage');

        return $page instanceof WikiPage ? $page : null;
    }

    /**
     * Determine whether the candidate parent is the page itself or one of its descendants.
     */
    private function isSelfOrDescendant(WikiPage $candidate, WikiPage $page): bool
    {
        if ((int) $candidate->getKey() === (int) $page->getKey()) {
            return true;
        }

        $currentId = $candidate->parent_id;
        $visited = [];

        while ($currentId !== null && ! isset($visited[(int) $currentId])) {
            if ((int) $currentId === (int) $page->getKey()) {
                return true;
            }

            $visited[(int) $currentId] = true;
            $currentId = WikiPage::query()->whereKey($currentId)->value('parent_id');
        }

        return false;
    }
}
