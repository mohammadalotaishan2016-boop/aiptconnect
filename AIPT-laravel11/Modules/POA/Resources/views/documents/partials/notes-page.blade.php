@php
    $showEn = ($languageMode ?? 'both') !== 'ar';
    $showAr = ($languageMode ?? 'both') !== 'en';
@endphp
<article class="poa-notes-page poa-sheet poa-sheet--single">
    <header class="poa-sheet__header">
        @if($showEn)
            <h1 class="poa-sheet__title poa-notes-title poa-lang-en">Notes</h1>
        @endif
        @if($showAr)
            <h1 class="poa-sheet__title poa-notes-title poa-lang-ar" dir="rtl" lang="ar" @if($hideArabicPane ?? false) style="display:none" @endif>ملاحظات</h1>
        @endif
    </header>
    <div class="poa-sheet__body">
        @foreach($groups as $group)
            <section class="poa-notes-country">
                @if($showEn)
                    <p class="poa-notes-country-name poa-lang-en"><strong>{{ $group['name_en'] }}</strong></p>
                @endif
                @if($showAr)
                    <p class="poa-notes-country-name poa-lang-ar" dir="rtl" lang="ar" @if($hideArabicPane ?? false) style="display:none" @endif><strong>{{ $group['name_ar'] }}</strong></p>
                @endif
                @foreach($group['notes'] as $note)
                    @if($showEn)
                        <div class="poa-notes-item poa-lang-en" dir="ltr" lang="en">
                            @if($note->title_en)
                                <p class="poa-notes-item-title"><strong>{{ $note->title_en }}</strong></p>
                            @endif
                            <div class="poa-clause__text poa-notes-body">{!! $note->renderedBody('body_en') !!}</div>
                        </div>
                    @endif
                    @if($showAr)
                        <div class="poa-notes-item poa-lang-ar" dir="rtl" lang="ar" @if($hideArabicPane ?? false) style="display:none" @endif>
                            @if($note->title_ar || $note->title_en)
                                <p class="poa-notes-item-title"><strong>{{ $note->title_ar ?: $note->title_en }}</strong></p>
                            @endif
                            <div class="poa-clause__text poa-notes-body">{!! $note->renderedBody(trim((string) $note->body_ar) !== '' ? 'body_ar' : 'body_en') !!}</div>
                        </div>
                    @endif
                @endforeach
            </section>
        @endforeach
    </div>
</article>
