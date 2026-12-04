<?php

namespace Tests\Unit;

use App\Support\Docmost;
use Tests\TestCase;

class DocmostPagesTest extends TestCase
{
    public function test_nests_only_the_first_level_of_child_pages(): void
    {
        $pages = $this->nest([
            (object) ['title' => 'Handbook', 'slug_id' => 'parent', 'icon' => '📘'],
            (object) ['title' => '', 'slug_id' => 'bare', 'icon' => null],
        ], [
            (object) ['parent_slug_id' => 'parent', 'title' => 'Onboarding', 'slug_id' => 'child', 'icon' => null],
            (object) ['parent_slug_id' => 'missing', 'title' => 'Orphan', 'slug_id' => 'nope', 'icon' => null],
        ]);

        $this->assertSame('Handbook', $pages[0]['title']);
        $this->assertSame('📘', $pages[0]['icon']);
        $this->assertCount(1, $pages[0]['children']);
        $this->assertSame('Onboarding', $pages[0]['children'][0]['title']);
        $this->assertStringContainsString('/s/demo/p/onboarding-child', $pages[0]['children'][0]['url']);
        $this->assertSame('Untitled', $pages[1]['title']);
        $this->assertSame([], $pages[1]['children']);
    }

    /**
     * @param  list<object{title: ?string, slug_id: string, icon: ?string}>  $pages
     * @param  list<object{parent_slug_id: string, title: ?string, slug_id: string, icon: ?string}>  $children
     * @return list<array{title: string, url: string, icon: ?string, children: list<array{title: string, url: string, icon: ?string}>}>
     */
    private function nest(array $pages, array $children): array
    {
        return Docmost::nestPages('demo', $pages, $children);
    }
}
