@php
    /**
     * Reusable chip / pill multi-select for Tasks forms.
     *
     * Required:
     *   $name      string  e.g. "assignees" — emitted as $name[]
     *   $options   iterable of { id, label, color?, sub? }
     * Optional:
     *   $selected  array|Collection of selected ids (ints/strings)
     *   $label     string — small label above the picker
     *   $icon      string — fa-icon class (e.g. "fa-user")
     *   $emptyHint string — placeholder when nothing selected
     *   $searchable bool  — show a filter input (default: count > 8)
     *   $single    bool   — only one option at a time (radio); emits scalar name, not name[]
     */
    $single = !empty($single);
    $selected = collect($selected ?? [])->map(fn ($v) => (int) $v)->all();
    if ($single && count($selected) > 1) {
        $selected = [reset($selected)];
    }
    $options  = collect($options ?? []);
    $label    = $label ?? null;
    $icon     = $icon ?? 'fa-tag';
    $emptyHint = $emptyHint ?? 'Click options below to select…';
    $searchable = $searchable ?? ($options->count() > 8);
    $pickerId = 'tk-pick-' . \Illuminate\Support\Str::random(6);
    $inputName = $single ? $name : ($name . '[]');
    $inputType = $single ? 'radio' : 'checkbox';
@endphp

@if($label)
    <label class="form-label small text-muted mb-1"><i class="fa-solid {{ $icon }} me-1"></i>{{ $label }}</label>
@endif

<div class="tk-chip-picker" id="{{ $pickerId }}" data-name="{{ $name }}" data-empty="{{ $emptyHint }}" @if($single) data-single="1" @endif>
    {{-- Presence marker: lets the controller distinguish "field not in form"
         from "field cleared by user" so deselecting everything actually clears it. --}}
    @if(!$single && !str_starts_with($name, '_'))
        <input type="hidden" name="_chip_present[]" value="{{ $name }}">
    @endif

    <div class="tk-chip-selected" data-selected-area>
        @if(empty($selected))
            <span class="text-muted small fst-italic">{{ $emptyHint }}</span>
        @endif
    </div>

    @if($searchable)
        <input type="search" class="tk-chip-filter" placeholder="Search…" data-filter>
    @endif

    <div class="tk-chip-options" data-options-area>
        @foreach($options as $opt)
            @php
                // Normalise: support stdClass, array, and Eloquent models without
                // hitting PHP's "Cannot use object as array" when keys differ.
                $row = is_object($opt)
                    ? ($opt instanceof \Illuminate\Database\Eloquent\Model ? $opt->toArray() : (array) $opt)
                    : (array) $opt;
                $id       = (int) ($row['id'] ?? 0);
                $optLabel = (string) ($row['label'] ?? $row['name'] ?? '?');
                $sub      = $row['sub'] ?? $row['email'] ?? null;
                $color    = $row['color'] ?? null;
                $deptIds  = collect($row['department_ids'] ?? [])->filter()->map(fn ($v) => (int) $v)->implode(',');
                $isSel    = in_array($id, $selected, true);
            @endphp
            <label class="tk-chip-opt {{ $isSel ? 'is-selected' : '' }}"
                   data-opt-id="{{ $id }}"
                   data-opt-label="{{ $optLabel }}"
                   data-opt-color="{{ $color }}"
                   @if($deptIds !== '') data-dept-ids="{{ $deptIds }}" @endif
                   data-opt-search="{{ strtolower($optLabel . ' ' . $sub) }}">
                <input type="{{ $inputType }}" name="{{ $inputName }}" value="{{ $id }}" @checked($isSel) hidden>
                @if($color)
                    <span class="tk-chip-dot" style="background: {{ $color }};"></span>
                @else
                    <span class="tk-chip-avatar" style="background: hsl({{ ($id * 47) % 360 }} 60% 55%);">{{ strtoupper(mb_substr($optLabel, 0, 1)) }}</span>
                @endif
                <span class="tk-chip-label">{{ $optLabel }}</span>
                @if($sub)<span class="tk-chip-sub text-muted small">· {{ $sub }}</span>@endif
                <i class="fa-solid fa-check tk-chip-check"></i>
            </label>
        @endforeach
    </div>
</div>

@once
    @push('head')
    <style>
        .tk-chip-picker { border: 1px solid var(--tk-border); background: var(--tk-bg); border-radius: 10px; padding: 8px; }
        .tk-chip-selected { display: flex; flex-wrap: wrap; gap: 6px; min-height: 28px; padding: 4px 2px; }
        .tk-chip-selected .tk-chip-pill { display: inline-flex; align-items: center; gap: 6px; padding: 3px 8px 3px 4px; background: var(--tk-card); border: 1px solid var(--tk-border); border-radius: 999px; font-size: 12px; cursor: default; }
        .tk-chip-selected .tk-chip-pill .tk-chip-x { cursor: pointer; color: var(--tk-muted); margin-left: 2px; }
        .tk-chip-selected .tk-chip-pill .tk-chip-x:hover { color: #ef4444; }
        .tk-chip-filter { display: block; width: 100%; padding: 6px 10px; border-radius: 8px; border: 1px solid var(--tk-border); background: var(--tk-card); color: var(--tk-text); font-size: 12.5px; margin: 6px 0 4px; }
        .tk-chip-options { display: flex; flex-wrap: wrap; gap: 6px; max-height: 200px; overflow-y: auto; padding: 4px 2px; }
        .tk-chip-opt { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px 4px 4px; border-radius: 999px; background: var(--tk-card); border: 1px solid var(--tk-border); font-size: 12.5px; cursor: pointer; user-select: none; transition: all .12s; }
        .tk-chip-opt:hover { border-color: var(--tk-accent); }
        .tk-chip-opt.is-selected { background: linear-gradient(135deg, var(--tk-accent), var(--tk-accent-2)); color: #fff; border-color: transparent; }
        .tk-chip-opt.is-selected .text-muted, .tk-chip-opt.is-selected .tk-chip-sub { color: rgba(255,255,255,.75) !important; }
        .tk-chip-opt .tk-chip-check { display: none; font-size: 10px; }
        .tk-chip-opt.is-selected .tk-chip-check { display: inline; }
        .tk-chip-opt.is-hidden { display: none; }
        .tk-chip-avatar { width: 22px; height: 22px; border-radius: 50%; color: #fff; font-weight: 600; font-size: 11px; display: grid; place-items: center; }
        .tk-chip-dot { width: 14px; height: 14px; border-radius: 50%; }
    </style>
    @endpush

    @push('scripts')
    <script>
        (function () {
            function escapeHtml(s) { return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

            function renderSelected(picker) {
                const area = picker.querySelector('[data-selected-area]');
                const empty = picker.dataset.empty;
                const isSingle = picker.dataset.single === '1';
                const opts = picker.querySelectorAll('.tk-chip-opt.is-selected');
                if (opts.length === 0) {
                    area.innerHTML = '<span class="text-muted small fst-italic">' + escapeHtml(empty) + '</span>';
                    return;
                }
                area.innerHTML = '';
                opts.forEach(opt => {
                    const id = opt.dataset.optId;
                    const label = opt.dataset.optLabel;
                    const color = opt.dataset.optColor || ('hsl(' + (id * 47 % 360) + ' 60% 55%)');
                    const pill = document.createElement('span');
                    pill.className = 'tk-chip-pill';
                    const removeBtn = isSingle ? '' : '<span class="tk-chip-x" data-deselect="' + id + '" title="Remove">×</span>';
                    pill.innerHTML = '<span class="tk-chip-avatar" style="background:' + color + ';">' + escapeHtml(label.charAt(0).toUpperCase()) + '</span>'
                                   + '<span>' + escapeHtml(label) + '</span>'
                                   + removeBtn;
                    area.appendChild(pill);
                });
            }

            function bind(picker) {
                if (picker.dataset.bound) return;
                picker.dataset.bound = '1';

                const isSingle = picker.dataset.single === '1';

                picker.querySelectorAll('.tk-chip-opt').forEach(opt => {
                    opt.addEventListener('click', e => {
                        e.preventDefault();
                        const input = opt.querySelector('input[type="checkbox"], input[type="radio"]');
                        if (isSingle) {
                            picker.querySelectorAll('.tk-chip-opt').forEach(o => {
                                o.classList.remove('is-selected');
                                const inp = o.querySelector('input[type="radio"]');
                                if (inp) inp.checked = false;
                            });
                            input.checked = true;
                            opt.classList.add('is-selected');
                        } else {
                            input.checked = !input.checked;
                            opt.classList.toggle('is-selected', input.checked);
                        }
                        renderSelected(picker);
                    });
                });

                picker.addEventListener('click', e => {
                    const x = e.target.closest('[data-deselect]');
                    if (!x) return;
                    const id = x.dataset.deselect;
                    const opt = picker.querySelector('.tk-chip-opt[data-opt-id="' + id + '"]');
                    if (opt) {
                        opt.classList.remove('is-selected');
                        const inp = opt.querySelector('input[type="checkbox"], input[type="radio"]');
                        if (inp) inp.checked = false;
                    }
                    renderSelected(picker);
                });

                const filter = picker.querySelector('[data-filter]');
                if (filter) {
                    filter.addEventListener('input', () => {
                        const q = filter.value.trim().toLowerCase();
                        picker.querySelectorAll('.tk-chip-opt').forEach(o => {
                            o.classList.toggle('is-hidden', q.length > 0 && !o.dataset.optSearch.includes(q));
                        });
                    });
                }

                renderSelected(picker);
                picker.addEventListener('tk-chip-refresh', () => renderSelected(picker));
            }

            document.querySelectorAll('.tk-chip-picker').forEach(bind);
            // Re-bind on dynamically inserted pickers
            new MutationObserver(muts => {
                muts.forEach(m => m.addedNodes.forEach(n => {
                    if (n.nodeType === 1) n.querySelectorAll?.('.tk-chip-picker').forEach(bind);
                }));
            }).observe(document.body, { childList: true, subtree: true });
        })();
    </script>
    @endpush
@endonce
