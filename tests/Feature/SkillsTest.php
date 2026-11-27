<?php

namespace Tests\Feature;

use App\Livewire\Skills;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SkillsTest extends TestCase
{
    use RefreshDatabase;

    private function url(array $query = []): string
    {
        $path = '/x/'.config('jobs.page_token').'/skills';

        return $query === [] ? $path : $path.'?'.http_build_query($query);
    }

    private function gigsUrl(): string
    {
        return '/x/'.config('jobs.page_token');
    }

    private function skill(array $attrs = []): Skill
    {
        return Skill::query()->create(array_merge([
            'name' => 'Laravel',
            'section' => Skill::SECTION_VALUABLE,
            'category' => Skill::CATEGORY_SOFTWARE,
            'mentions' => 3,
            'last_seen' => '2026-11-20',
            'examples' => ['https://example.com/jobs/laravel'],
            'note' => null,
        ], $attrs));
    }

    public function test_page_needs_login_and_secret_token(): void
    {
        $this->assertNotEmpty(config('jobs.page_token'));
        $this->get($this->url())
            ->assertOk()
            ->assertSee('Skills')
            ->assertSee('My valuable skills')
            ->assertSee('Desirable skills')
            ->assertSee('All')
            ->assertSee('Software Engineer')
            ->assertSee('AI Engineer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->get('/x/wrong-token-wrong-token/skills')->assertNotFound();

        $this->flushSession();
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_gigs_page_links_to_skills_next_to_cover_letters(): void
    {
        $html = $this->get($this->gigsUrl())->assertOk()->assertSee('My cover letters')->getContent();
        $this->assertStringContainsString('Skills', $html);
        $this->assertStringContainsString($this->url(), $html);
        $this->assertTrue(
            strpos($html, 'Skills') < strpos($html, 'My cover letters'),
            'The Skills button should sit next to My cover letters.'
        );

        $this->get($this->gigsUrl().'?category=ai')
            ->assertOk()
            ->assertSee($this->url(['category' => 'ai']), false);
    }

    public function test_category_filter_includes_both_and_hides_the_other_track(): void
    {
        $this->skill(['name' => 'PHP', 'category' => Skill::CATEGORY_SOFTWARE, 'mentions' => 5, 'section' => Skill::SECTION_VALUABLE]);
        $this->skill(['name' => 'LangGraph', 'category' => Skill::CATEGORY_AI, 'mentions' => 4, 'section' => Skill::SECTION_DESIRABLE]);
        $this->skill(['name' => 'Python', 'category' => Skill::CATEGORY_BOTH, 'mentions' => 2, 'section' => Skill::SECTION_VALUABLE]);

        $this->get($this->url())
            ->assertOk()
            ->assertSee('PHP')
            ->assertSee('LangGraph')
            ->assertSee('Python');

        Livewire::test(Skills::class, ['category' => 'software'])
            ->assertSee('PHP')
            ->assertSee('Python')
            ->assertDontSee('LangGraph')
            ->assertSee('My valuable skills');

        Livewire::test(Skills::class, ['category' => 'ai'])
            ->assertSee('LangGraph')
            ->assertSee('Python')
            ->assertDontSee('PHP');

        $this->get($this->url(['category' => 'software']))->assertOk()->assertSee('PHP')->assertDontSee('LangGraph');
    }

    public function test_skills_are_sorted_by_mentions_and_can_be_moved(): void
    {
        $this->skill(['name' => 'Redis', 'mentions' => 2, 'section' => Skill::SECTION_VALUABLE]);
        $higher = $this->skill(['name' => 'PostgreSQL', 'mentions' => 9, 'section' => Skill::SECTION_VALUABLE]);
        $this->skill(['name' => 'Kubernetes', 'mentions' => 1, 'section' => Skill::SECTION_DESIRABLE]);

        $html = $this->get($this->url())->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'Redis'), strpos($html, 'PostgreSQL'));

        Livewire::test(Skills::class)
            ->call('moveSkill', $higher->id, Skill::SECTION_DESIRABLE)
            ->assertSee('Moved PostgreSQL to Desirable skills.')
            ->assertSee('Desirable skills');

        $this->assertSame(Skill::SECTION_DESIRABLE, $higher->fresh()->section);
    }
}
