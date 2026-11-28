<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Support\SkillWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** JSON API for the Skills page (same Bearer token as /api/jobs). */
class SkillController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Skill::query()->ordered();

        if ($request->filled('section')) {
            $section = SkillWriter::canonicalSection((string) $request->query('section'));
            if ($section) {
                $query->where('section', $section);
            } else {
                $query->whereRaw('0 = 1');
            }
        }

        if ($request->filled('category')) {
            $category = SkillWriter::canonicalCategory((string) $request->query('category'));
            if ($category) {
                $query->forCategoryFilter($category);
            } elseif (strtolower(trim((string) $request->query('category'))) === 'all') {
                // no filter
            } else {
                $query->whereRaw('0 = 1');
            }
        }

        $skills = $query->get();

        return response()->json([
            'data' => $skills->map(fn (Skill $s) => self::present($s))->values(),
            'meta' => ['count' => $skills->count()],
        ]);
    }

    public function upsert(Request $request): JsonResponse
    {
        [$skill, $created] = SkillWriter::upsert($this->payload($request));

        return response()->json(['data' => self::present($skill)], $created ? 201 : 200);
    }

    public function update(Request $request, string $skill): JsonResponse
    {
        $model = $this->resolve($skill);
        $model = SkillWriter::patch($model, $this->payload($request));

        return response()->json(['data' => self::present($model)]);
    }

    public function resolve(string $skill): Skill
    {
        if (ctype_digit($skill)) {
            $found = Skill::query()->find((int) $skill);
            if ($found) {
                return $found;
            }
        }

        return Skill::query()->where('name_key', Skill::keyFor($skill))->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function payload(Request $request): array
    {
        $data = $request->json()->all() ?: $request->request->all();

        return is_array($data) ? $data : [];
    }

    /** @return array<string, mixed> */
    public static function present(Skill $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'section' => $s->section,
            'category' => $s->category,
            'mentions' => (int) $s->mentions,
            'last_seen' => $s->last_seen?->toDateString(),
            'examples' => array_values($s->examples ?? []),
            'note' => $s->note,
            'projects_used' => $s->projects_used,
            'impact' => $s->impact,
            'created_at' => $s->created_at?->toIso8601ZuluString(),
            'updated_at' => $s->updated_at?->toIso8601ZuluString(),
        ];
    }
}
