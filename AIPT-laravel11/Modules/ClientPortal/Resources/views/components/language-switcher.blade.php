<form action="{{ route('client.language') }}" method="POST" class="d-flex align-items-center mb-0">
    @csrf
    <label class="visually-hidden" for="clientLanguage">{{ __('clientportal::portal.language') }}</label>
    <select id="clientLanguage" name="language" class="form-select form-select-sm" onchange="this.form.submit()" style="max-width: 14rem;" aria-label="{{ __('clientportal::portal.language') }}">
        @foreach(\Modules\ClientPortal\Support\WorldLanguages::all() as $code => $language)
            <option value="{{ $code }}" @selected(app()->getLocale() === $code)>
                {{ $language['native'] === $language['en'] ? $language['en'] : $language['native'].' — '.$language['en'] }}
            </option>
        @endforeach
    </select>
</form>
