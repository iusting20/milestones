<?php

namespace Tests\Feature;

use App\Livewire\JobApplications;
use App\Livewire\JobApplyByPlatform;
use App\Models\JobApplication;
use App\Support\JobPlatform;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JobApplyByPlatformTest extends TestCase
{
    use RefreshDatabase;

    private function url(array $query = []): string
    {
        $path = '/x/'.config('jobs.page_token').'/apply-by-platform';

        return $query ? $path.'?'.http_build_query($query) : $path;
    }

    private function gigsUrl(): string
    {
        return '/x/'.config('jobs.page_token');
    }

    private function job(string $key, array $attrs = []): JobApplication
    {
        return JobApplication::query()->create(array_merge([
            'key' => $key,
            'company' => 'Co '.$key,
            'role' => 'Engineer '.$key,
            'category' => 'software',
            'status' => 'To apply',
            'type' => 'Contract',
            'date_added' => '2026-11-01',
        ], $attrs));
    }

    public function test_page_needs_login_and_secret_token(): void
    {
        $this->assertNotEmpty(config('jobs.page_token'));
        $this->get($this->url())
            ->assertOk()
            ->assertSee('Apply by platform')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->get('/x/wrong-token-wrong-token/apply-by-platform')->assertNotFound();

        $this->flushSession();
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_gigs_page_links_to_apply_by_platform(): void
    {
        $html = $this->get($this->gigsUrl())->assertOk()->assertSee('Next Steps:')->assertSee('Apply by platform')->getContent();
        $this->assertStringContainsString($this->url(), $html);
        $this->get($this->gigsUrl().'?category=ai')->assertOk()
            ->assertSee($this->url(['category' => 'ai']), false);
    }

    public function test_groups_match_next_step_queue_and_mark_applied_removes_the_row(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00', 'UTC'));
        $reed = $this->job('reed1', ['link' => 'https://www.reed.co.uk/jobs/one', 'rate' => '£700/day', 'company' => 'ReedCo']);
        $this->job('reed2', ['link' => 'https://reed.co.uk/jobs/two', 'rate' => '£600/day']);
        $this->job('indeed', ['link' => 'https://uk.indeed.com/viewjob?jk=abc', 'rate' => '£650/day', 'company' => 'IndeedCo']);
        $this->job('mail', ['link' => 'mailto:jobs@example.com', 'company' => 'MailCo']);
        $this->job('ai-reed', ['link' => 'https://www.reed.co.uk/jobs/ai', 'category' => 'ai', 'company' => 'AiReedCo']);
        $this->job('applied', ['link' => 'https://www.reed.co.uk/jobs/done', 'status' => 'Applied', 'date_applied' => '2026-11-02']);
        $this->job('closed', ['link' => 'https://www.linkedin.com/jobs/view/1', 'status' => 'closed']);

        $queue = JobApplications::nextStepQueue(JobApplication::query()->get());
        $expected = $queue->groupBy(fn (JobApplication $a) => JobPlatform::name($a))
            ->map->count()
            ->all();
        $this->assertSame(['Reed' => 3, 'Indeed' => 1, 'Email' => 1], $expected);

        $this->get($this->url())->assertOk()
            ->assertSee('5 roles to apply to, in 3 platforms')
            ->assertSee('data-platform-group="Reed"', false)
            ->assertSee('data-platform-group="Indeed"', false)
            ->assertSee('data-platform-group="Email"', false)
            ->assertSee('ReedCo')
            ->assertSee('IndeedCo')
            ->assertSee('MailCo')
            ->assertSee('AiReedCo')
            ->assertSee('Open job ↗')
            ->assertSee('Done, I applied')
            ->assertDontSee('data-platform-group="LinkedIn"', false);

        $this->get($this->url(['category' => 'software']))->assertOk()
            ->assertSee('4 roles to apply to, in 3 platforms')
            ->assertDontSee('AiReedCo');

        Livewire::test(JobApplyByPlatform::class)
            ->assertSee('ReedCo')
            ->assertSeeHtml('href="https://www.reed.co.uk/jobs/one" target="_blank" rel="noopener noreferrer"')
            ->call('openView', $reed->id)
            ->assertSee('Open job ↗')
            ->assertSee('Mark as closed')
            ->call('markApplied', $reed->id)
            ->assertSee('as applied')
            ->assertSet('viewingId', null)
            ->assertDontSee('data-platform-job="'.$reed->id.'"', false);

        $reed->refresh();
        $this->assertSame('Applied', $reed->status);
        $this->assertSame('2026-11-30', $reed->date_applied->toDateString());

        $this->get($this->url())->assertOk()
            ->assertSee('4 roles to apply to, in 3 platforms')
            ->assertDontSee('Engineer reed1');
        Carbon::setTestNow();
    }
}
