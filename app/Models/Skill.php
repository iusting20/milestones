<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Skill extends Model
{
    public const SECTION_VALUABLE = 'valuable';

    public const SECTION_DESIRABLE = 'desirable';

    public const SECTIONS = [self::SECTION_VALUABLE, self::SECTION_DESIRABLE];

    public const CATEGORY_SOFTWARE = 'software';

    public const CATEGORY_AI = 'ai';

    public const CATEGORY_BOTH = 'both';

    public const CATEGORIES = [self::CATEGORY_SOFTWARE, self::CATEGORY_AI, self::CATEGORY_BOTH];

    public const EXAMPLES_LIMIT = 5;

    protected $fillable = [
        'name',
        'name_key',
        'section',
        'category',
        'mentions',
        'last_seen',
        'examples',
        'note',
        'projects_used',
        'impact',
    ];

    protected function casts(): array
    {
        return [
            'mentions' => 'integer',
            'last_seen' => 'date',
            'examples' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Skill $skill): void {
            $skill->name_key = self::keyFor($skill->name);
            if (! is_array($skill->examples)) {
                $skill->examples = [];
            }
        });
    }

    public static function keyFor(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('mentions')->orderBy('name')->orderBy('id');
    }

    /** @param  Builder<Skill>  $query */
    public function scopeForCategoryFilter(Builder $query, ?string $category): Builder
    {
        if ($category === null || $category === '' || $category === 'all') {
            return $query;
        }

        if ($category === self::CATEGORY_SOFTWARE) {
            return $query->whereIn('category', [self::CATEGORY_SOFTWARE, self::CATEGORY_BOTH]);
        }

        if ($category === self::CATEGORY_AI) {
            return $query->whereIn('category', [self::CATEGORY_AI, self::CATEGORY_BOTH]);
        }

        if ($category === self::CATEGORY_BOTH) {
            return $query->where('category', self::CATEGORY_BOTH);
        }

        return $query->whereRaw('0 = 1');
    }
}
