<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Support\Clock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkillsApiTest extends TestCase
{
    use RefreshDatabase;

    private function auth(): array
    {
        return ['Authorization' => 'Bearer '.config('jobs.api_token'), 'Accept' => 'application/json'];
    }

    private function skill(array $attrs = []): Skill
    {
        return Skill::query()->create(array_merge([
            'name' => 'Laravel',
            'section' => Skill::SECTION_VALUABLE,
            'category' => Skill::CATEGORY_SOFTWARE,
            'mentions' => 2,
            'last_seen' => '2026-11-01',
            'examples' => ['https://example.com/a'],
            'note' => 'Keep me',
        ], $attrs));
    }

    public function test_api_requires_a_valid_bearer_token(): void
    {
        $this->assertNotEmpty(config('jobs.api_token'));
        $this->assertNotSame(config('jobs.api_token'), config('jobs.page_token'));
        $skill = $this->skill();

        $this->flushSession();
        $this->getJson('/api/skills')->assertUnauthorized()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->getJson('/api/skills', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
        $this->postJson('/api/skills/upsert', ['name' => 'PHP'])->assertUnauthorized();
        $this->patchJson('/api/skills/'.$skill->id, ['section' => 'desirable'], ['Authorization' => 'Bearer '.config('jobs.page_token')])->assertUnauthorized();
        $this->assertSame(Skill::SECTION_VALUABLE, $skill->fresh()->section);
        $this->assertSame(1, Skill::query()->count());
    }

    public function test_upsert_creates_then_increments_and_merges(): void
    {
        $this->flushSession();
        $today = Clock::todayString();

        $created = $this->postJson('/api/skills/upsert', [
            'name' => 'Laravel',
            'section' => 'valuable',
            'category' => 'Software Engineer',
            'examples' => ['https://example.com/jobs/1', 42],
            'note' => 'Core stack',
        ], $this->auth());

        $created->assertCreated()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertJsonPath('data.name', 'Laravel')
            ->assertJsonPath('data.section', 'valuable')
            ->assertJsonPath('data.category', 'software')
            ->assertJsonPath('data.mentions', 1)
            ->assertJsonPath('data.last_seen', $today)
            ->assertJsonPath('data.examples', ['https://example.com/jobs/1', '42'])
            ->assertJsonPath('data.note', 'Core stack')
            ->assertJsonPath('data.projects_used', null)
            ->assertJsonPath('data.impact', null);

        $id = $created->json('data.id');

        $updated = $this->postJson('/api/skills/upsert', [
            'name' => 'laravel',
            'mentions' => 3,
            'last_seen' => '2020-01-01',
            'examples' => ['https://example.com/jobs/2', 'https://example.com/jobs/3', 'https://example.com/jobs/4', 'https://example.com/jobs/5'],
            'category' => 'both',
        ], $this->auth());

        $updated->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.name', 'Laravel')
            ->assertJsonPath('data.section', 'valuable')
            ->assertJsonPath('data.category', 'both')
            ->assertJsonPath('data.mentions', 4)
            ->assertJsonPath('data.last_seen', $today)
            ->assertJsonPath('data.note', 'Core stack')
            ->assertJsonPath('data.projects_used', null)
            ->assertJsonPath('data.impact', null);

        $examples = $updated->json('data.examples');
        $this->assertSame([
            '42',
            'https://example.com/jobs/2',
            'https://example.com/jobs/3',
            'https://example.com/jobs/4',
            'https://example.com/jobs/5',
        ], $examples);
        $this->assertCount(5, $examples);
        $this->assertSame(1, Skill::query()->count());
    }

    public function test_upsert_section_is_sticky_unless_provided(): void
    {
        $this->flushSession();
        $this->postJson('/api/skills/upsert', ['name' => 'Go'], $this->auth())
            ->assertCreated()
            ->assertJsonPath('data.section', 'desirable')
            ->assertJsonPath('data.category', 'both')
            ->assertJsonPath('data.mentions', 1);

        $this->postJson('/api/skills/upsert', ['name' => 'Go'], $this->auth())
            ->assertOk()
            ->assertJsonPath('data.section', 'desirable')
            ->assertJsonPath('data.mentions', 2);

        $this->postJson('/api/skills/upsert', ['name' => 'Go', 'section' => 'valuable'], $this->auth())
            ->assertOk()
            ->assertJsonPath('data.section', 'valuable')
            ->assertJsonPath('data.mentions', 3);
    }

    public function test_list_filters_and_sorts(): void
    {
        $this->flushSession();
        $this->skill(['name' => 'PHP', 'section' => Skill::SECTION_VALUABLE, 'category' => Skill::CATEGORY_SOFTWARE, 'mentions' => 5]);
        $this->skill(['name' => 'LangGraph', 'section' => Skill::SECTION_DESIRABLE, 'category' => Skill::CATEGORY_AI, 'mentions' => 8]);
        $this->skill(['name' => 'Python', 'section' => Skill::SECTION_VALUABLE, 'category' => Skill::CATEGORY_BOTH, 'mentions' => 3]);

        $this->getJson('/api/skills', $this->auth())
            ->assertOk()
            ->assertJsonPath('meta.count', 3)
            ->assertJsonPath('data.0.name', 'LangGraph')
            ->assertJsonPath('data.1.name', 'PHP')
            ->assertJsonPath('data.2.name', 'Python');

        $this->getJson('/api/skills?section=valuable', $this->auth())
            ->assertJsonPath('meta.count', 2)
            ->assertJsonPath('data.0.name', 'PHP');

        $this->getJson('/api/skills?category=software', $this->auth())
            ->assertJsonPath('meta.count', 2)
            ->assertJsonPath('data.0.name', 'PHP')
            ->assertJsonPath('data.1.name', 'Python');

        $this->getJson('/api/skills?category=AI%20Engineer&section=desirable', $this->auth())
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('data.0.name', 'LangGraph');

        $this->getJson('/api/skills?category=unknown', $this->auth())->assertJsonPath('meta.count', 0);
        $this->getJson('/api/skills?section=maybe', $this->auth())->assertJsonPath('meta.count', 0);
    }

    public function test_patch_moves_section_by_id_or_name_without_bumping_mentions(): void
    {
        $this->flushSession();
        $skill = $this->skill(['name' => 'Redis', 'mentions' => 4, 'section' => Skill::SECTION_DESIRABLE, 'last_seen' => '2026-11-01']);

        $this->patchJson('/api/skills/'.$skill->id, [
            'section' => 'valuable',
            'note' => 'Used in production',
        ], $this->auth())
            ->assertOk()
            ->assertJsonPath('data.section', 'valuable')
            ->assertJsonPath('data.mentions', 4)
            ->assertJsonPath('data.note', 'Used in production')
            ->assertJsonPath('data.last_seen', '2026-11-01');

        $this->patchJson('/api/skills/redis', ['section' => 'desirable', 'category' => 'both'], $this->auth())
            ->assertOk()
            ->assertJsonPath('data.id', $skill->id)
            ->assertJsonPath('data.section', 'desirable')
            ->assertJsonPath('data.category', 'both')
            ->assertJsonPath('data.mentions', 4);

        $this->patchJson('/api/skills/missing-skill', ['section' => 'valuable'], $this->auth())->assertNotFound();
        $this->patchJson('/api/skills/'.$skill->id, ['unknown' => 'nope'], $this->auth())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fields');
        $this->assertSame(4, $skill->fresh()->mentions);
    }
    public function test_projects_used_and_impact_are_returned_and_not_overwritten_when_omitted(): void
    {
        $this->flushSession();
        $skill = $this->skill([
            'name' => 'PostgreSQL',
            'projects_used' => 'Reech',
            'impact' => 'Faster reporting',
        ]);

        $this->getJson('/api/skills', $this->auth())
            ->assertOk()
            ->assertJsonPath('data.0.projects_used', 'Reech')
            ->assertJsonPath('data.0.impact', 'Faster reporting');

        $this->postJson('/api/skills/upsert', [
            'name' => 'PostgreSQL',
            'mentions' => 2,
        ], $this->auth())
            ->assertOk()
            ->assertJsonPath('data.mentions', 4)
            ->assertJsonPath('data.projects_used', 'Reech')
            ->assertJsonPath('data.impact', 'Faster reporting')
            ->assertJsonPath('data.note', 'Keep me');

        $this->patchJson('/api/skills/'.$skill->id, [
            'projects_used' => 'Reech, Milestones',
            'impact' => 'Cut query time by 40%',
        ], $this->auth())
            ->assertOk()
            ->assertJsonPath('data.projects_used', 'Reech, Milestones')
            ->assertJsonPath('data.impact', 'Cut query time by 40%')
            ->assertJsonPath('data.mentions', 4)
            ->assertJsonPath('data.note', 'Keep me');

        $this->postJson('/api/skills/upsert', [
            'name' => 'New Skill',
            'section' => 'valuable',
            'projects_used' => 'On create',
            'impact' => 'Early win',
        ], $this->auth())
            ->assertCreated()
            ->assertJsonPath('data.projects_used', 'On create')
            ->assertJsonPath('data.impact', 'Early win');
    }
}
