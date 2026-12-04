<?php

namespace Tests\Feature;

use App\Enums\WeekBoardStatus;
use App\Livewire\ClientWeekBoard;
use App\Livewire\SyncTaskToWeekBoard;
use App\Models\Project;
use App\Models\TodoItem;
use App\Models\WeekBoardItem;
use App\Support\Clock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SyncTaskToWeekBoardTest extends TestCase
{
    use RefreshDatabase;

    private function project(string $hub, string $name): Project
    {
        return Project::query()->create([
            'hub' => $hub,
            'name' => $name,
            'slug' => Project::uniqueSlug($hub, $name),
            'position' => 1,
        ]);
    }

    public function test_open_task_syncs_as_wip_without_starting_the_timer(): void
    {
        $client = $this->project('partners', 'Acme');
        $todo = TodoItem::query()->create([
            'date' => Clock::todayString(),
            'title' => 'Ship the report',
            'position' => 1,
            'is_completed' => false,
        ]);

        Livewire::test(SyncTaskToWeekBoard::class)
            ->dispatch('open-weekboard-sync', todoId: $todo->id)
            ->assertSee('Ship the report')
            ->call('sync', $client->id)
            ->assertRedirect();

        $card = WeekBoardItem::query()->where('todo_item_id', $todo->id)->first();

        $this->assertNotNull($card);
        $this->assertSame($client->id, $card->project_id);
        $this->assertSame('Ship the report', $card->title);
        $this->assertSame(WeekBoardStatus::Wip, $card->status);
        $this->assertSame(Clock::currentWeek(), $card->week);
        $this->assertFalse($todo->fresh()->isLogging());
    }

    public function test_running_timer_is_left_running(): void
    {
        $client = $this->project('partners', 'Acme');
        $todo = TodoItem::query()->create([
            'date' => Clock::todayString(),
            'title' => 'Draft notes',
            'position' => 1,
        ]);
        $todo->startLogging();

        Livewire::test(SyncTaskToWeekBoard::class)
            ->dispatch('open-weekboard-sync', todoId: $todo->id)
            ->call('sync', $client->id);

        $this->assertTrue($todo->fresh()->isLogging());
        $this->assertSame(WeekBoardStatus::Wip, WeekBoardItem::query()->first()->status);
    }

    public function test_finished_task_syncs_as_done_without_starting_a_timer(): void
    {
        $asset = $this->project('assets', 'Site');
        $todo = TodoItem::query()->create([
            'date' => Clock::todayString(),
            'title' => 'Publish',
            'position' => 1,
            'is_completed' => true,
        ]);

        Livewire::test(SyncTaskToWeekBoard::class)
            ->dispatch('open-weekboard-sync', todoId: $todo->id)
            ->call('setHub', 'assets')
            ->call('sync', $asset->id);

        $card = WeekBoardItem::query()->first();

        $this->assertSame($asset->id, $card->project_id);
        $this->assertSame(WeekBoardStatus::Done, $card->status);
        $this->assertFalse($todo->fresh()->isLogging());
    }

    public function test_syncing_again_updates_the_existing_card(): void
    {
        $first = $this->project('partners', 'Acme');
        $second = Project::query()->create([
            'hub' => 'partners',
            'name' => 'Globex',
            'slug' => Project::uniqueSlug('partners', 'Globex'),
            'position' => 2,
        ]);
        $todo = TodoItem::query()->create([
            'date' => Clock::todayString(),
            'title' => 'Call',
            'position' => 1,
        ]);

        $component = Livewire::test(SyncTaskToWeekBoard::class);
        $component->dispatch('open-weekboard-sync', todoId: $todo->id)->call('sync', $first->id);
        $component->dispatch('open-weekboard-sync', todoId: $todo->id)->call('sync', $second->id);

        $this->assertSame(1, WeekBoardItem::query()->count());
        $this->assertSame($second->id, WeekBoardItem::query()->first()->project_id);
    }

    public function test_rejects_a_project_from_the_other_hub(): void
    {
        $asset = $this->project('assets', 'Site');
        $todo = TodoItem::query()->create([
            'date' => Clock::todayString(),
            'title' => 'Call',
            'position' => 1,
        ]);

        Livewire::test(SyncTaskToWeekBoard::class)
            ->dispatch('open-weekboard-sync', todoId: $todo->id)
            ->call('sync', $asset->id);

        $this->assertSame(0, WeekBoardItem::query()->count());
    }

    public function test_week_board_glows_and_marks_the_spotted_card(): void
    {
        $client = $this->project('partners', 'Acme');
        $card = WeekBoardItem::query()->create([
            'project_id' => $client->id,
            'title' => 'Ship the report',
            'status' => WeekBoardStatus::Wip,
            'position' => 1,
        ]);

        Livewire::test(ClientWeekBoard::class)
            ->set('spot', $card->id)
            ->assertSeeHtml('data-spotted-card')
            ->assertSeeHtml('box-shadow: 0 0 18px #58a6ff');
    }
}
