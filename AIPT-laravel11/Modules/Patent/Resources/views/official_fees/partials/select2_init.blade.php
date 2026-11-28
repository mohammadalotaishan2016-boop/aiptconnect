@push('styles')
<style>
    .official-fee-form .select2-container--bootstrap-5 .select2-selection { min-height: calc(1.5em + .75rem + 2px); }
    .official-fee-form .table .select2-container--bootstrap-5 .select2-selection { min-height: calc(1.5em + .5rem + 2px); font-size: .875rem; }
    .official-fee-form .is-invalid + .select2-container--bootstrap-5 .select2-selection { border-color: var(--bs-danger); }
</style>
@endpush

@push('scripts')
<script>
    $(function () {
        const $form = $('.official-fee-form');
        if (!$form.length || !$.fn.select2) return;

        function initSelect2(scope) {
            $(scope).find('select').not('.select2-hidden-accessible').each(function () {
                const $el = $(this);
                const compact = this.id === 'due_preset' || $el.hasClass('due-case-preset');
                $el.select2({
                    theme: 'bootstrap-5',
                    width: compact ? 'resolve' : '100%',
                    dropdownAutoWidth: compact,
                    placeholder: $el.find('option[value=""]').first().text() || undefined,
                    allowClear: !$el.prop('required') && !$el.prop('multiple') && $el.find('option[value=""]').length > 0,
                    closeOnSelect: !$el.prop('multiple'),
                });
            });
        }

        initSelect2($form);

        // Select2 fires jQuery events only; forward them as native change events for addEventListener handlers.
        $form.on('select2:select select2:unselect select2:clear', 'select', function () {
            this.dispatchEvent(new Event('change', { bubbles: true }));
        });

        // Presets set <select> values in plain JS; refresh Select2 display afterwards.
        document.getElementById('due_preset')?.addEventListener('change', function () {
            setTimeout(() => $form.find('select.select2-hidden-accessible').trigger('change.select2'), 0);
        });

        // Penalty tier rows are added dynamically.
        const tiersBody = document.getElementById('penalty-tiers-body');
        if (tiersBody) {
            new MutationObserver(() => initSelect2(tiersBody))
                .observe(tiersBody, { childList: true });
        }

        // Due-date cases are added / duplicated dynamically; values set in plain JS need a display refresh.
        const casesList = document.getElementById('due-cases-list');
        if (casesList) {
            new MutationObserver(() => initSelect2(casesList))
                .observe(casesList, { childList: true });
            casesList.addEventListener('due-case:values-changed', function (e) {
                $(e.target).find('select.select2-hidden-accessible').trigger('change.select2');
            });
        }
    });
</script>
@endpush
