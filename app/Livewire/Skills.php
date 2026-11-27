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

    public ?int $editingNoteId = null;

    public string $editingNote = '';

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
        $this->editingNoteId = null;
    }

    public function startEditNote(int $id): void
    {
        $skill = Skill::query()->find($id);
        if (! $skill) {
            return;
        }

        $this->editingNoteId = $id;
        $this->editingNote = (string) ($skill->note ?? '');
        $this->flash = null;
    }

    public function cancelEditNote(): void
    {
        $this->editingNoteId = null;
        $this->editingNote = '';
    }

    public function saveNote(int $id): void
    {
        $skill = Skill::query()->find($id);
        if (! $skill) {
            return;
        }

        try {
            $patched = SkillWriter::patch($skill, ['note' => $this->editingNote]);
        } catch (ValidationException $e) {
            $this->addError('editingNote', $e->validator->errors()->first('note') ?: 'Invalid note.');

            return;
        }

        $this->editingNoteId = null;
        $this->editingNote = '';
        $this->flash = 'Saved note for '.$patched->name.'.';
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
