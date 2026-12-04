<?php

namespace App\Livewire;

use App\Enums\WeekBoardStatus;
use App\Models\Project;
use App\Models\TodoItem;
use App\Models\WeekBoardItem;
use App\Support\Clock;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

class SyncTaskToWeekBoard extends Component
{
    public ?int $todoId = null;

    /** 'partners' (client) or 'assets'. */
    public string $hub = 'partners';

    #[On('open-weekboard-sync')]
    public function open(int $todoId): void
    {
        $todo = TodoItem::query()->find($todoId);

        if ($todo === null || $todo->is_separator) {
            return;
        }

        $this->todoId = $todo->id;
        $this->hub = 'partners';
    }

    public function close(): void
    {
        $this->todoId = null;
    }

    public function setHub(string $hub): void
    {
        $this->hub = $hub === 'assets' ? 'assets' : 'partners';
    }

    /**
     * Put this milestone on the current week's board under the chosen client or asset.
     * A finished task lands in Done. Anything else lands in WIP. The timer is left alone;
     * a timer already running on the milestone stays linked to the card.
     */
    public function sync(int $projectId): void
    {
        $todo = TodoItem::query()->find($this->todoId);

        if ($todo === null || $todo->is_separator) {
            $this->close();

            return;
        }

        $project = Project::query()
            ->whereKey($projectId)
            ->where('hub', $this->hub)
            ->where('is_delimiter', false)
            ->where('is_archived', false)
            ->first();

        if ($project === null) {
            return;
        }

        $status = $todo->is_completed ? WeekBoardStatus::Done : WeekBoardStatus::Wip;
        $week = Clock::currentWeek();

        $card = WeekBoardItem::query()->where('todo_item_id', $todo->id)->first();

        $max = (int) WeekBoardItem::query()
            ->where('project_id', $project->id)
            ->where('status', $status)
            ->when($card !== null, fn ($query) => $query->whereKeyNot($card->id))
            ->max('position');

        $attributes = [
            'project_id' => $project->id,
            'title' => $todo->title,
            'status' => $status,
            'position' => $max + 1,
            'week' => $week,
            'todo_item_id' => $todo->id,
        ];

        if ($card === null) {
            $card = WeekBoardItem::query()->create($attributes);
        } else {
            $card->update($attributes);
        }

        $this->redirect(route('week-board', [
            'view' => $project->hub,
            'week' => $week,
            'spot' => $card->id,
        ]), navigate: true);
    }

    public function render()
    {
        $todo = $this->todoId === null ? null : TodoItem::query()->find($this->todoId);

        return view('livewire.sync-task-to-week-board', [
            'todo' => $todo,
            'projects' => $this->projects(),
        ]);
    }

    /**
     * @return Collection<int, Project>
     */
    private function projects(): Collection
    {
        if ($this->todoId === null) {
            return collect();
        }

        return Project::query()
            ->where('hub', $this->hub)
            ->where('is_delimiter', false)
            ->where('is_archived', false)
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }
}
