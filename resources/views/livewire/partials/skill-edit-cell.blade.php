@php
    $asCell = $asCell ?? true;
    $tag = $asCell ? 'td' : 'div';
    $cellClass = $asCell ? 'skills-edit-td px-3 py-2 align-top' : 'skills-edit-td';
    $multiline = $multiline ?? true;
    $placeholder = $placeholder ?? '';
    $displayClass = $displayClass ?? 'text-sm text-body';
    $display = (string) ($value ?? '');
    $errorKey = $skill->id.':'.$field;
    $error = $fieldErrors[$errorKey] ?? null;
@endphp
<{{ $tag }} class="{{ $cellClass }}"
    :class="{ 'skill-cell-saved-glow': glowed['{{ $skill->id }}:{{ $field }}'] }"
    x-data="{
        editing: false,
        value: {{ \Illuminate\Support\Js::from($display) }},
        original: {{ \Illuminate\Support\Js::from($display) }},
        grow(el) {
            if (!el || el.tagName !== 'TEXTAREA') return;
            el.style.height = 'auto';
            el.style.height = el.scrollHeight + 'px';
        },
        start() {
            this.editing = true;
            this.$nextTick(() => {
                const el = this.$refs.input;
                if (!el) return;
                el.focus();
                try { el.selectionStart = el.value.length; } catch (e) {}
                this.grow(el);
            });
        },
        cancel() {
            this.value = this.original;
            this.editing = false;
        },
        save() {
            if (! this.editing) return;
            this.editing = false;
            $wire.saveField({{ (int) $skill->id }}, {{ \Illuminate\Support\Js::from($field) }}, this.value);
        }
    }">
    <button type="button"
            class="block min-h-[2rem] w-full rounded px-1 py-0.5 text-left hover:bg-white/[0.03] {{ $displayClass }}"
            x-show="!editing"
            x-on:click="start()"
            aria-label="Edit {{ $label }} for {{ $skill->name }}">
        <span class="{{ $multiline ? 'whitespace-pre-wrap' : '' }}" x-show="String(value).trim() !== ''" x-text="value">{{ $display }}</span>
        <span class="text-faint" x-show="String(value).trim() === ''">{{ $placeholder }}</span>
    </button>
    @if ($multiline)
        <textarea x-ref="input"
                  x-show="editing"
                  x-cloak
                  x-model="value"
                  rows="2"
                  class="autogrow-textarea w-full rounded border border-white/10 bg-panel px-2 py-1.5 text-sm text-body focus:border-link focus:outline-none"
                  x-on:blur="save()"
                  x-on:keydown.escape.stop.prevent="cancel()"
                  x-on:input="grow($event.target)"
                  aria-label="{{ $label }} for {{ $skill->name }}"></textarea>
    @else
        <input x-ref="input"
               type="text"
               x-show="editing"
               x-cloak
               x-model="value"
               class="skill-edit-input w-full rounded border border-white/10 bg-panel px-2 py-1.5 text-sm text-body focus:border-link focus:outline-none"
               x-on:blur="save()"
               x-on:keydown.escape.stop.prevent="cancel()"
               x-on:keydown.enter.prevent="$refs.input.blur()"
               aria-label="{{ $label }} for {{ $skill->name }}">
    @endif
    @if ($error)
        <p class="mt-1 px-1 text-xs text-[#da3633]">{{ $error }}</p>
    @endif
</{{ $tag }}>
