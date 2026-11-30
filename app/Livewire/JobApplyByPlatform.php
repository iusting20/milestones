<?php

namespace App\Livewire;

use App\Models\JobApplication;
use App\Support\Clock;
use App\Support\JobApplicationWriter;
use App\Support\JobPlatform;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Secret (login-protected) list of jobs still to apply to, grouped by platform. */
#[Title('Apply by platform')]
class JobApplyByPlatform extends Component
{
    /** List filter: all, software or ai. Default all is omitted from the URL. */
    #[Url(as: 'category', history: true, except: 'all')]
    public string $category = 'all';

    public ?string $flash = null;

    /** Job shown in the read-only details modal. */
    public ?int $viewingId = null;

    public function mount(): void
    {
        $this->normalizeCategoryFilter();
    }

    public function updatedCategory(): void
    {
        $this->normalizeCategoryFilter();
        $this->viewingId = null;
    }

    public function openView(int $id): void
    {
        $this->viewingId = JobApplication::query()->findOrFail($id)->id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    /** Same "Done, I applied" action as Next Steps. */
    public function markApplied(int $id): void
    {
        $app = JobApplication::query()->find($id);
        if (! $app || ! JobApplications::isNextStepCandidate($app)) {
            $this->flash = 'That role is no longer waiting to be applied to.';

            return;
        }
        JobApplicationWriter::update($app, ['status' => 'Applied', 'date_applied' => Clock::todayString()], 'manual');
        $this->flash = 'Marked '.$app->fresh()->label().' as applied.';
        if ($this->viewingId === $id) {
            $this->viewingId = null;
        }
    }

    public function markClosed(int $id): void
    {
        $app = JobApplication::query()->findOrFail($id);
        if ($app->isClosed()) {
            $this->flash = $app->label().' is already closed.';

            return;
        }

        JobApplicationWriter::update($app, ['status' => 'closed'], 'manual');
        $this->flash = 'Marked '.$app->fresh()->label().' as closed.';
        if ($this->viewingId === $id) {
            $this->viewingId = null;
        }
    }

    public function render()
    {
        $this->normalizeCategoryFilter();
        $apps = JobApplication::query()->whereNull('removed_at')
            ->when($this->category !== 'all', fn ($q) => $q->where('category', $this->category))
            ->withCount('messages')
            ->get();
        $queue = JobApplications::nextStepQueue($apps);
        $grouped = $queue->groupBy(fn (JobApplication $a) => JobPlatform::name($a));
        $order = $grouped->keys()->sort(function ($a, $b) use ($grouped) {
            return [-$grouped[$a]->count(), mb_strtolower($a)] <=> [-$grouped[$b]->count(), mb_strtolower($b)];
        });
        $groups = $order->mapWithKeys(fn ($name) => [$name => $grouped[$name]->values()]);

        return view('livewire.job-apply-by-platform', [
            'groups' => $groups,
            'total' => $queue->count(),
            'categories' => JobApplicationWriter::CATEGORY_LABELS,
            'viewing' => $this->viewingId
                ? JobApplication::query()->withCount('messages')->find($this->viewingId)
                : null,
        ])->layout('layouts.app');
    }

    private function normalizeCategoryFilter(): void
    {
        if (! in_array($this->category, ['all', ...JobApplicationWriter::CATEGORIES], true)) {
            $this->category = 'all';
        }
    }
}
