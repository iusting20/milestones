<?php

namespace App\Livewire;

use App\Models\Skill;
use App\Support\JobApplicationWriter;
use App\Support\SkillWriter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Secret (login-protected) Skills page, opened from Gigs. */
#[Title('Skills')]
class Skills extends Component
{
    /** List filter: all, software or ai. Default all is omitted from the URL. */
    #[Url(as: 'category', history: true, except: 'all')]
    public string $category = 'all';

    public ?string $flash = null;

    /** @var array<string, string> */
    public array $fieldErrors = [];

    public function mount(): void
    {
        $this->normalizeCategoryFilter();
    }

    public function updatedCategory(): void
    {
        $this->normalizeCategoryFilter();
    }

    public function moveSkill(int $id, string $section): void
    {
        $section = SkillWriter::canonicalSection($section);
        if ($section === null) {
            return;
        }

        $skill = Skill::query()->find($id);
        if (! $skill) {
            return;
        }

        $skill->section = $section;
        $skill->save();
        $this->flash = 'Moved '.$skill->name.' to '.($section === Skill::SECTION_VALUABLE ? 'My valuable skills' : 'Desirable skills').'.';
        $this->dispatch('skill-field-saved', id: $id, field: 'section');
    }

    /**
     * Save one inline-edited table field. Empty values are stored as null.
     * Unchanged values are ignored so a mention scan-style no-op does not rewrite the row.
     */
    public function saveField(int $id, string $field, mixed $value = null): void
    {
        $allowed = ['name', 'projects_used', 'impact', 'note', 'category'];
        if (! in_array($field, $allowed, true)) {
            return;
        }

        $skill = Skill::query()->find($id);
        if (! $skill) {
            return;
        }

        $next = is_string($value) ? $value : (is_scalar($value) || $value === null ? (string) ($value ?? '') : '');
        $current = (string) ($skill->{$field} ?? '');
        if (trim($current) === trim($next)) {
            return;
        }

        $errorKey = $id.':'.$field;
        unset($this->fieldErrors[$errorKey]);

        try {
            $patched = SkillWriter::patch($skill, [$field => $next]);
        } catch (ValidationException $e) {
            $this->fieldErrors[$errorKey] = $e->validator->errors()->first($field) ?: 'Could not save this field.';
            $this->fieldErrors = $this->fieldErrors;

            return;
        }

        $this->flash = null;
        $this->dispatch('skill-field-saved', id: $patched->id, field: $field);
    }

    public function render()
    {
        $this->normalizeCategoryFilter();
        $skills = Skill::query()->forCategoryFilter($this->category)->ordered()->get();

        return view('livewire.skills', [
            'valuable' => $skills->where('section', Skill::SECTION_VALUABLE)->values(),
            'desirable' => $skills->where('section', Skill::SECTION_DESIRABLE)->values(),
            'categories' => JobApplicationWriter::CATEGORY_LABELS,
        ])->layout('layouts.app');
    }

    private function normalizeCategoryFilter(): void
    {
        if (! in_array($this->category, ['all', ...JobApplicationWriter::CATEGORIES], true)) {
            $this->category = 'all';
        }
    }
}
