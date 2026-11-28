<?php

namespace App\Support;

use App\Models\Skill;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Validates and applies skill upserts and patches for the JSON API and the Skills page. */
class SkillWriter
{
    public const FIELDS = ['name', 'section', 'category', 'mentions', 'last_seen', 'examples', 'note', 'projects_used', 'impact'];

    public const DEFAULT_SECTION = Skill::SECTION_DESIRABLE;

    public const DEFAULT_CATEGORY = Skill::CATEGORY_BOTH;

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public static function validate(array $input, bool $nameRequired): array
    {
        $unknown = array_diff(array_keys($input), self::FIELDS);
        if ($unknown) {
            throw ValidationException::withMessages([
                'fields' => 'Unknown field(s): '.implode(', ', $unknown).'. Allowed: '.implode(', ', self::FIELDS).'.',
            ]);
        }

        $data = [];
        foreach ($input as $k => $v) {
            if (is_string($v)) {
                $v = trim($v);
                $v = $v === '' ? null : $v;
            }
            $data[$k] = $v;
        }

        $rules = [
            'name' => ($nameRequired ? 'required' : 'sometimes|required').'|string|max:255',
            'section' => ['sometimes', 'required', 'string', function ($attr, $value, $fail) {
                if (self::canonicalSection($value) === null) {
                    $fail('The section must be valuable or desirable.');
                }
            }],
            'category' => ['sometimes', 'required', 'string', function ($attr, $value, $fail) {
                if (self::canonicalCategory($value) === null) {
                    $fail('The category must be software, ai, or both.');
                }
            }],
            'mentions' => 'sometimes|required|integer|min:0|max:1000000',
            'last_seen' => 'sometimes|nullable|date_format:Y-m-d',
            'examples' => 'sometimes|nullable|array|max:20',
            'examples.*' => 'nullable',
            'note' => 'sometimes|nullable|string|max:2000',
            'projects_used' => 'sometimes|nullable|string|max:5000',
            'impact' => 'sometimes|nullable|string|max:5000',
        ];
        $messages = ['date_format' => 'The :attribute must be a date in YYYY-MM-DD format.'];

        $data = Validator::make($data, $rules, $messages)->validate();

        if (array_key_exists('examples', $data)) {
            if ($data['examples'] === null) {
                $data['examples'] = [];
            } else {
                $normalized = [];
                foreach ($data['examples'] as $i => $item) {
                    $example = self::normalizeExample($item);
                    if ($item !== null && $item !== '' && $example === null) {
                        throw ValidationException::withMessages([
                            "examples.$i" => 'Each example must be a job link or id (string or number).',
                        ]);
                    }
                    if ($example !== null) {
                        $normalized[] = $example;
                    }
                }
                $data['examples'] = $normalized;
            }
        }

        if (array_key_exists('section', $data) && $data['section'] !== null) {
            $data['section'] = self::canonicalSection($data['section']);
        }
        if (array_key_exists('category', $data) && $data['category'] !== null) {
            $data['category'] = self::canonicalCategory($data['category']);
        }
        if (array_key_exists('mentions', $data)) {
            $data['mentions'] = (int) $data['mentions'];
        }

        return $data;
    }

    public static function canonicalSection(?string $value): ?string
    {
        $v = strtolower(trim((string) $value));

        return in_array($v, Skill::SECTIONS, true) ? $v : null;
    }

    /** Normalise to software|ai|both; also accepts the Gigs display labels. */
    public static function canonicalCategory(?string $value): ?string
    {
        $v = strtolower(trim((string) $value));
        $v = str_replace(['_', '-'], ' ', $v);

        return match ($v) {
            'software', 'software engineer' => Skill::CATEGORY_SOFTWARE,
            'ai', 'ai engineer' => Skill::CATEGORY_AI,
            'both' => Skill::CATEGORY_BOTH,
            default => null,
        };
    }

    public static function normalizeExample(mixed $item): ?string
    {
        if (is_int($item) || is_float($item)) {
            $item = (string) $item;
        }
        if (! is_string($item)) {
            return null;
        }
        $item = trim($item);
        if ($item === '' || strlen($item) > 2000) {
            return null;
        }

        return $item;
    }

    /**
     * @param  list<string>  $existing
     * @param  list<string>  $incoming
     * @return list<string>
     */
    public static function mergeExamples(array $existing, array $incoming, int $limit = Skill::EXAMPLES_LIMIT): array
    {
        $out = array_values(array_filter($existing, fn ($e) => is_string($e) && $e !== ''));
        foreach ($incoming as $item) {
            $out = array_values(array_filter($out, fn ($e) => $e !== $item));
            $out[] = $item;
        }
        if (count($out) > $limit) {
            $out = array_slice($out, -$limit);
        }

        return array_values($out);
    }

    /**
     * Create or update a skill by name. Mentions are incremented (default +1).
     * Section is set on create, and only changed later when explicitly provided.
     *
     * @param  array<string, mixed>  $input
     * @return array{0: Skill, 1: bool}  skill and whether it was just created
     */
    public static function upsert(array $input): array
    {
        $data = self::validate($input, true);
        $key = Skill::keyFor($data['name']);
        $increment = array_key_exists('mentions', $data) ? $data['mentions'] : 1;
        $today = Clock::todayString();

        return DB::transaction(function () use ($data, $key, $increment, $today) {
            $skill = Skill::query()->where('name_key', $key)->lockForUpdate()->first();
            $created = $skill === null;
            if ($created) {
                $skill = new Skill;
                $skill->name = $data['name'];
                $skill->section = $data['section'] ?? self::DEFAULT_SECTION;
                $skill->category = $data['category'] ?? self::DEFAULT_CATEGORY;
                $skill->mentions = $increment;
                $skill->last_seen = $data['last_seen'] ?? $today;
                $skill->examples = self::mergeExamples([], $data['examples'] ?? []);
                $skill->note = $data['note'] ?? null;
                $skill->projects_used = $data['projects_used'] ?? null;
                $skill->impact = $data['impact'] ?? null;
                $skill->save();

                return [$skill->fresh(), true];
            }

            $skill->mentions = (int) $skill->mentions + $increment;
            if (array_key_exists('section', $data)) {
                $skill->section = $data['section'];
            }
            if (array_key_exists('category', $data)) {
                $skill->category = $data['category'];
            }
            if (array_key_exists('note', $data)) {
                $skill->note = $data['note'];
            }
            if (array_key_exists('projects_used', $data)) {
                $skill->projects_used = $data['projects_used'];
            }
            if (array_key_exists('impact', $data)) {
                $skill->impact = $data['impact'];
            }
            if (array_key_exists('examples', $data)) {
                $skill->examples = self::mergeExamples($skill->examples ?? [], $data['examples']);
            }
            $incomingSeen = $data['last_seen'] ?? $today;
            $existingSeen = $skill->last_seen?->toDateString();
            $skill->last_seen = self::maxDate($existingSeen, $incomingSeen);
            $skill->save();

            return [$skill->fresh(), false];
        });
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function patch(Skill $skill, array $input): Skill
    {
        $data = self::validate($input, false);
        if ($data === []) {
            return $skill->fresh();
        }

        return DB::transaction(function () use ($skill, $data) {
            $skill = Skill::query()->whereKey($skill->id)->lockForUpdate()->firstOrFail();
            if (array_key_exists('name', $data)) {
                $key = Skill::keyFor($data['name']);
                $clash = Skill::query()->where('name_key', $key)->where('id', '!=', $skill->id)->exists();
                if ($clash) {
                    throw ValidationException::withMessages([
                        'name' => 'A skill with this name already exists.',
                    ]);
                }
                $skill->name = $data['name'];
            }
            foreach (['section', 'category', 'note', 'mentions', 'projects_used', 'impact'] as $field) {
                if (array_key_exists($field, $data)) {
                    $skill->{$field} = $data[$field];
                }
            }
            if (array_key_exists('examples', $data)) {
                $skill->examples = self::mergeExamples([], $data['examples']);
            }
            if (array_key_exists('last_seen', $data)) {
                $skill->last_seen = $data['last_seen'];
            }
            $skill->save();

            return $skill->fresh();
        });
    }

    public static function maxDate(?string $a, ?string $b): ?string
    {
        $dates = array_values(array_filter([$a, $b]));
        if ($dates === []) {
            return null;
        }
        usort($dates, fn ($x, $y) => strcmp($x, $y));

        return $dates[array_key_last($dates)];
    }
}
