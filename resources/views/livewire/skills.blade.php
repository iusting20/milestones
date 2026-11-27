@php
    use App\Models\Skill;
    $categoryLabels = $categories + [Skill::CATEGORY_BOTH => 'Both'];
    $gigsUrl = route('jobs.secret', array_filter([
        'token' => config('jobs.page_token'),
        'category' => $category === 'all' ? null : $category,
    ]));
@endphp
<div class="mx-auto max-w-4xl px-3 py-6 sm:px-4">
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
            <div class="overflow-hidden rounded-lg border border-white/10 bg-sidebar">
                <ul class="divide-y divide-white/10">
                    @forelse ($section['items'] as $skill)
                        <li class="px-4 py-3 text-sm" wire:key="skill-{{ $skill->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-semibold text-body">{{ $skill->name }}</div>
                                    <div class="mt-0.5 text-xs text-muted">
                                        {{ $categoryLabels[$skill->category] ?? $skill->category }}
                                        · <span class="tabular-nums">{{ $skill->mentions }}</span> {{ $skill->mentions === 1 ? 'mention' : 'mentions' }}
                                        @if ($skill->last_seen)
                                            · last seen {{ $skill->last_seen->format('j M Y') }}
                                        @endif
                                    </div>
                                </div>
                                <button type="button" wire:click="moveSkill({{ $skill->id }}, '{{ $section['move'] }}')"
                                        class="rounded border border-white/10 px-2 py-0.5 text-xs text-muted hover:border-[#39c5cf]/60 hover:text-body">
                                    {{ $section['moveLabel'] }}
                                </button>
                            </div>
                            @if (! empty($skill->examples))
                                <ul class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs">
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
                            @if ($editingNoteId === $skill->id)
                                <div class="mt-2">
                                    <label class="block">
                                        <span class="sr-only">Note for {{ $skill->name }}</span>
                                        <textarea wire:model="editingNote" rows="2"
                                                  class="w-full rounded border border-white/10 bg-panel px-3 py-2 text-sm text-body focus:border-link focus:outline-none"
                                                  placeholder="Short note…"></textarea>
                                    </label>
                                    @error('editingNote')<span class="mt-1 block text-xs text-[#da3633]">{{ $message }}</span>@enderror
                                    <div class="mt-2 flex gap-2">
                                        <button type="button" wire:click="saveNote({{ $skill->id }})"
                                                class="rounded border border-white/15 bg-panel px-3 py-1.5 text-xs font-medium text-body hover:border-[#39c5cf]/60">Save note</button>
                                        <button type="button" wire:click="cancelEditNote"
                                                class="rounded border border-white/10 px-3 py-1.5 text-xs text-muted hover:text-body">Cancel</button>
                                    </div>
                                </div>
                            @else
                                <div class="mt-2 flex flex-wrap items-start justify-between gap-2">
                                    @if ($skill->note)
                                        <p class="text-xs text-muted">{{ $skill->note }}</p>
                                    @else
                                        <p class="text-xs text-faint">No note</p>
                                    @endif
                                    <button type="button" wire:click="startEditNote({{ $skill->id }})"
                                            class="shrink-0 rounded border border-white/10 px-2 py-0.5 text-xs text-muted hover:border-[#39c5cf]/60 hover:text-body">
                                        {{ $skill->note ? 'Edit note' : 'Add note' }}
                                    </button>
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="px-4 py-4 text-sm text-muted">{{ $section['empty'] }}</li>
                    @endforelse
                </ul>
            </div>
        </section>
    @endforeach
</div>
