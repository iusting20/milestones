@php
    use App\Livewire\JobApplications as JA;
    $gigsUrl = route('jobs.secret', array_filter([
        'token' => config('jobs.page_token'),
        'category' => $category === 'all' ? null : $category,
    ]));
@endphp
<div class="mx-auto max-w-4xl px-3 py-6 sm:px-4"
     x-data="{
        key: 'milestones.applyByPlatform.open',
        open: {},
        init() {
            try { this.open = JSON.parse(localStorage.getItem(this.key) || '{}') || {} } catch (e) { this.open = {} }
        },
        isOpen(name) { return this.open[name] === true },
        toggle(name) {
            this.open[name] = !this.isOpen(name);
            localStorage.setItem(this.key, JSON.stringify(this.open));
        }
     }">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ $gigsUrl }}" class="text-sm text-muted no-underline hover:text-link">← Gigs</a>
    </div>

    @if ($flash)
        <p class="mb-2 text-xs text-[#39c5cf]" wire:key="flash">{{ $flash }}</p>
    @endif

    <h2 class="mb-2 text-center text-2xl font-bold uppercase tracking-widest text-body sm:text-3xl">Apply by platform</h2>
    <p class="mb-6 text-center text-sm text-muted">
        @if ($total === 0)
            Nothing left to apply to{{ $category !== 'all' ? ' in this category' : '' }}.
        @else
            {{ $total }} {{ $total === 1 ? 'role' : 'roles' }} to apply to, in {{ $groups->count() }} {{ $groups->count() === 1 ? 'platform' : 'platforms' }}{{ $category !== 'all' ? ' in this category' : '' }}.
        @endif
    </p>

    <div class="mb-8 flex flex-wrap justify-center gap-2" role="group" aria-label="Filter by category">
        @foreach (['all' => 'All'] + $categories as $value => $label)
            <button type="button" wire:click="$set('category', '{{ $value }}')"
                    class="rounded border px-3 py-1.5 text-sm {{ $category === $value ? 'border-[#39c5cf]/70 bg-[#39c5cf]/10 font-medium text-body' : 'border-white/15 text-muted hover:border-white/30 hover:text-body' }}"
                    @if ($category === $value) aria-current="true" @endif>
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="space-y-3">
        @forelse ($groups as $platform => $jobs)
            @php $panelId = 'platform-list-'.\Illuminate\Support\Str::slug($platform); @endphp
            <section class="rounded-lg border border-white/10 bg-sidebar" wire:key="platform-{{ $platform }}" data-platform-group="{{ $platform }}">
                <button type="button"
                        class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left"
                        @click="toggle({{ \Illuminate\Support\Js::from($platform) }})"
                        :aria-expanded="isOpen({{ \Illuminate\Support\Js::from($platform) }}) ? 'true' : 'false'"
                        aria-controls="{{ $panelId }}">
                    <span class="flex min-w-0 items-baseline gap-2">
                        <span class="truncate text-sm font-semibold uppercase tracking-[0.16em] text-body">{{ $platform }}</span>
                        <span class="tabular-nums text-xs text-faint">({{ $jobs->count() }})</span>
                    </span>
                    <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0 text-muted transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" :class="isOpen({{ \Illuminate\Support\Js::from($platform) }}) ? 'rotate-180' : ''"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <ul id="{{ $panelId }}" class="divide-y divide-white/10 border-t border-white/10" x-show="isOpen({{ \Illuminate\Support\Js::from($platform) }})" x-cloak>
                    @foreach ($jobs as $a)
                        <li class="px-4 py-3 text-sm" wire:key="platform-job-{{ $a->id }}" data-platform-job="{{ $a->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <button type="button" wire:click="openView({{ $a->id }})"
                                        class="flex min-w-0 items-center gap-2 text-left font-semibold text-body hover:text-link">
                                    @include('livewire.partials.job-avatar', ['job' => $a])
                                    <span>
                                        <span class="block">{{ $a->role ?: 'Role' }}</span>
                                        <span class="block text-sm font-normal text-muted">{{ $a->company }}</span>
                                    </span>
                                </button>
                                <span class="flex shrink-0 flex-wrap items-center gap-2">
                                    @if ($a->link)
                                        <a href="{{ $a->link }}" target="_blank" rel="noopener noreferrer"
                                           class="rounded border border-white/15 px-2.5 py-1 text-xs text-link no-underline hover:border-[#39c5cf]/60">Open job ↗</a>
                                    @endif
                                    <button type="button" wire:click="markApplied({{ $a->id }})" wire:loading.attr="disabled"
                                            class="rounded border border-[#f0883e]/60 bg-[#f0883e]/10 px-2.5 py-1 text-xs font-medium text-body hover:bg-[#f0883e]/20">Done, I applied</button>
                                </span>
                            </div>
                            <div class="mt-0.5 text-xs text-muted">{{ collect([$categories[$a->category] ?? null, $a->type, $a->rate, $a->location])->filter()->implode(' · ') }}</div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <div class="rounded-lg border border-[#39c5cf]/30 bg-sidebar p-5 shadow-[0_0_40px_-12px_rgba(57,197,207,0.45)]">
                <p class="text-sm text-muted">Nothing left to apply to{{ $category !== 'all' ? ' in this category' : '' }}.</p>
            </div>
        @endforelse
    </div>

    @if ($viewing)
        @php
            $rows = [
                'Company' => $viewing->company,
                'Role' => $viewing->role,
                'Category' => $categories[$viewing->category] ?? $viewing->category,
                'Status' => $viewing->status,
                'Type' => $viewing->type,
                'Rate / salary' => $viewing->rate,
                'IR35' => $viewing->ir35,
                'Location' => $viewing->location,
                'Source / recruiter' => $viewing->source,
                'Contact' => $viewing->contact,
                'Date added' => $viewing->date_added?->format('D j M Y'),
                'Platform' => $viewing->platform(),
                'Next step / result' => $viewing->next_step,
                'Notes' => $viewing->notes,
            ];
        @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4"
             wire:keydown.escape.window="closeView"
             role="dialog" aria-modal="true" aria-labelledby="job-view-title" data-job-modal>
            <div class="absolute inset-0 bg-black/60" wire:click="closeView" aria-hidden="true"></div>
            <div class="relative z-10 max-h-[92dvh] w-full max-w-2xl overflow-y-auto rounded-t-lg border border-white/10 bg-sidebar p-4 shadow-xl sm:rounded-lg sm:p-5">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="job-view-title" class="text-base font-semibold text-body">{{ $viewing->role ?: 'Role' }}</h2>
                        <p class="text-sm text-muted">{{ $viewing->company }}</p>
                    </div>
                    <button type="button" wire:click="closeView"
                            class="rounded px-1 text-lg leading-none text-muted hover:text-body" aria-label="Close">×</button>
                </div>
                <dl class="grid grid-cols-1 gap-x-4 gap-y-2 text-sm sm:grid-cols-[10rem_1fr]">
                    @foreach ($rows as $label => $value)
                        @continue($value === null || $value === '')
                        <dt class="text-xs uppercase tracking-[0.14em] text-muted sm:pt-0.5">{{ $label }}</dt>
                        <dd class="mb-1 whitespace-pre-line break-words text-body sm:mb-0">
                            @if ($label === 'Notes')
                                <x-asterisk-emphasis :text="$value" />
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                    @endforeach
                    @if ($viewing->link)
                        <dt class="text-xs uppercase tracking-[0.14em] text-muted sm:pt-0.5">Link</dt>
                        <dd class="mb-1 break-all text-xs text-muted sm:mb-0">{{ $viewing->link }}</dd>
                    @endif
                </dl>
                <div class="sticky bottom-0 -mx-4 mt-4 flex flex-wrap justify-end gap-2 border-t border-white/10 bg-sidebar px-4 pt-3 sm:-mx-5 sm:px-5">
                    <button type="button" wire:click="markClosed({{ $viewing->id }})" data-mark-closed="{{ $viewing->id }}"
                            class="rounded border border-white/15 px-3 py-1.5 text-sm font-medium text-body hover:border-[#da3633]/60">Mark as closed</button>
                    <button type="button" wire:click="markApplied({{ $viewing->id }})" wire:loading.attr="disabled"
                            class="rounded border border-[#f0883e]/60 bg-[#f0883e]/10 px-3 py-1.5 text-sm font-medium text-body hover:bg-[#f0883e]/20">Done, I applied</button>
                    @if ($viewing->link)
                        <a href="{{ $viewing->link }}" target="_blank" rel="noopener noreferrer"
                           class="rounded border border-white/15 bg-panel px-4 py-1.5 text-sm font-medium text-link no-underline hover:border-[#39c5cf]/60">Open job ↗</a>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
