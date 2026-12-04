<div>
    @if ($todo)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4"
             wire:keydown.escape.window="close"
             role="dialog" aria-modal="true" aria-labelledby="sync-weekboard-title" data-sync-weekboard>
            <div class="absolute inset-0 bg-black/60" wire:click="close" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[92dvh] w-full max-w-md flex-col overflow-hidden rounded-t-lg border border-white/10 bg-sidebar shadow-xl sm:rounded-lg">
                <div class="flex items-start justify-between gap-3 px-4 pb-3 pt-4 sm:px-5 sm:pt-5">
                    <div class="min-w-0">
                        <h2 id="sync-weekboard-title" class="text-sm font-semibold uppercase tracking-[0.16em] text-muted">Sync to Week Board</h2>
                        <p class="mt-1 truncate text-sm text-body">{{ $todo->title }}</p>
                        <p class="mt-1 text-xs text-muted">
                            @if ($todo->is_completed)
                                Lands in Done.
                            @else
                                Lands in WIP. The timer is not started.
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="close"
                            class="rounded px-1 text-lg leading-none text-muted hover:text-body" aria-label="Close">×</button>
                </div>

                <div class="px-4 pb-3 sm:px-5">
                    <div class="inline-flex rounded border border-white/15 p-0.5 text-xs font-semibold uppercase tracking-wide" role="group" aria-label="Client or asset">
                        @foreach (['partners' => 'Client', 'assets' => 'Asset'] as $sideKey => $sideLabel)
                            <button type="button" wire:click="setHub('{{ $sideKey }}')"
                                    aria-pressed="{{ $hub === $sideKey ? 'true' : 'false' }}"
                                    @class([
                                        'rounded px-3 py-1 transition',
                                        'bg-link/15 text-link' => $hub === $sideKey,
                                        'text-muted hover:text-body' => $hub !== $sideKey,
                                    ])>{{ $sideLabel }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto px-4 pb-4 sm:px-5 sm:pb-5">
                    @if ($projects->isEmpty())
                        <p class="text-sm text-muted">No {{ $hub === 'assets' ? 'assets' : 'clients' }} yet.</p>
                    @else
                        <ul class="divide-y divide-white/10">
                            @foreach ($projects as $project)
                                <li wire:key="sync-project-{{ $project->id }}">
                                    <button type="button"
                                            wire:click="sync({{ $project->id }})"
                                            class="w-full px-1 py-2 text-left text-sm text-body hover:bg-white/5">
                                        {{ $project->name }}
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
