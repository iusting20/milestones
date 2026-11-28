@php
    use App\Models\Skill;
    $categoryLabels = $categories + [Skill::CATEGORY_BOTH => 'Both'];
    $gigsUrl = route('jobs.secret', array_filter([
        'token' => config('jobs.page_token'),
        'category' => $category === 'all' ? null : $category,
    ]));
@endphp
<div class="mx-auto max-w-6xl px-3 py-6 sm:px-4"
     x-data="{
        glowed: {},
        flash(id, field) {
            const key = id + ':' + field;
            this.glowed[key] = true;
            setTimeout(() => { this.glowed[key] = false }, 1000);
        }
     }"
     x-on:skill-field-saved.window="flash($event.detail.id, $event.detail.field)">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ $gigsUrl }}" class="text-sm text-muted no-underline hover:text-link">← Gigs</a>
    </div>

    @if ($flash)
        <p class="mb-2 text-xs text-[#39c5cf]" wire:key="flash">{{ $flash }}</p>
    @endif

    <h2 class="mb-6 text-center text-2xl font-bold uppercase tracking-widest text-body sm:text-3xl">Skills</h2>

    <div class="mb-8 flex flex-wrap justify-center gap-2" role="group" aria-label="Filter by category">
        @foreach (['all' => 'All'] + $categories as $value => $label)
            <button type="button" wire:click="$set('category', '{{ $value }}')"
                    class="rounded border px-3 py-1.5 text-sm {{ $category === $value ? 'border-[#39c5cf]/70 bg-[#39c5cf]/10 font-medium text-body' : 'border-white/15 text-muted hover:border-white/30 hover:text-body' }}"
                    @if ($category === $value) aria-current="true" @endif>
                {{ $label }}
            </button>
        @endforeach
    </div>

    @foreach ([
        ['title' => 'My valuable skills', 'items' => $valuable, 'empty' => 'No valuable skills yet in this filter.', 'move' => Skill::SECTION_DESIRABLE, 'moveLabel' => 'Move to desirable'],
        ['title' => 'Desirable skills', 'items' => $desirable, 'empty' => 'No desirable skills yet in this filter.', 'move' => Skill::SECTION_VALUABLE, 'moveLabel' => 'Move to valuable'],
    ] as $section)
        <section class="mb-10" wire:key="section-{{ $section['move'] }}">
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-[0.16em] text-muted">{{ $section['title'] }}</h3>
            <div class="overflow-x-auto rounded-lg border border-white/10 bg-sidebar">
                <table class="skills-table w-full min-w-[56rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-white/10 text-xs font-semibold uppercase tracking-[0.14em] text-muted">
                            <th scope="col" class="px-3 py-2">Skill</th>
                            <th scope="col" class="px-3 py-2">Mentions</th>
                            <th scope="col" class="px-3 py-2">Projects used in</th>
                            <th scope="col" class="px-3 py-2">Impact created</th>
                            <th scope="col" class="px-3 py-2">Note</th>
                            <th scope="col" class="px-3 py-2"><span class="sr-only">Move</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @forelse ($section['items'] as $skill)
                            <tr class="align-top" wire:key="skill-{{ $skill->id }}">
                                <td class="px-3 py-2">
                                    <div class="min-w-[10rem]">
                                        @include('livewire.partials.skill-edit-cell', [
                                            'asCell' => false,
                                            'skill' => $skill,
                                            'field' => 'name',
                                            'value' => $skill->name,
                                            'label' => 'name',
                                            'placeholder' => 'Skill name',
                                            'multiline' => false,
                                            'displayClass' => 'text-sm font-semibold text-body',
                                            'fieldErrors' => $fieldErrors,
                                        ])
                                        <div class="mt-1 flex flex-wrap items-center gap-2 px-1 text-xs text-muted">
                                            <label class="inline-flex items-center gap-1">
                                                <span class="sr-only">Category for {{ $skill->name }}</span>
                                                <select class="rounded border border-white/10 bg-panel px-1.5 py-0.5 text-xs text-muted focus:border-link focus:outline-none"
                                                        aria-label="Category for {{ $skill->name }}"
                                                        x-on:change="$wire.saveField({{ $skill->id }}, 'category', $event.target.value)">
                                                    @foreach ([Skill::CATEGORY_SOFTWARE, Skill::CATEGORY_AI, Skill::CATEGORY_BOTH] as $cat)
                                                        <option value="{{ $cat }}" @selected($skill->category === $cat)>{{ $categoryLabels[$cat] ?? $cat }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                        </div>
                                        @if (! empty($skill->examples))
                                            <ul class="mt-1 flex flex-wrap gap-x-3 gap-y-1 px-1 text-xs">
                                                @foreach ($skill->examples as $example)
                                                    <li>
                                                        @if (preg_match('#^https?://#i', $example))
                                                            <a href="{{ $example }}" class="text-link no-underline hover:underline" target="_blank" rel="noopener noreferrer">{{ $example }}</a>
                                                        @else
                                                            <span class="text-muted">{{ $example }}</span>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap text-muted">
                                    <span class="tabular-nums text-body">{{ $skill->mentions }}</span>
                                    @if ($skill->last_seen)
                                        <div class="mt-0.5 text-xs">last seen {{ $skill->last_seen->format('j M Y') }}</div>
                                    @endif
                                </td>
                                @include('livewire.partials.skill-edit-cell', [
                                    'skill' => $skill,
                                    'field' => 'projects_used',
                                    'value' => $skill->projects_used,
                                    'label' => 'Projects used in',
                                    'placeholder' => 'Add projects…',
                                    'multiline' => true,
                                    'fieldErrors' => $fieldErrors,
                                ])
                                @include('livewire.partials.skill-edit-cell', [
                                    'skill' => $skill,
                                    'field' => 'impact',
                                    'value' => $skill->impact,
                                    'label' => 'Impact created',
                                    'placeholder' => 'Add impact…',
                                    'multiline' => true,
                                    'fieldErrors' => $fieldErrors,
                                ])
                                @include('livewire.partials.skill-edit-cell', [
                                    'skill' => $skill,
                                    'field' => 'note',
                                    'value' => $skill->note,
                                    'label' => 'Note',
                                    'placeholder' => 'Add a note…',
                                    'multiline' => true,
                                    'fieldErrors' => $fieldErrors,
                                ])
                                <td class="px-3 py-2 whitespace-nowrap">
                                    <button type="button" wire:click="moveSkill({{ $skill->id }}, '{{ $section['move'] }}')"
                                            class="rounded border border-white/10 px-2 py-0.5 text-xs text-muted hover:border-[#39c5cf]/60 hover:text-body">
                                        {{ $section['moveLabel'] }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-4 text-sm text-muted">{{ $section['empty'] }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>
