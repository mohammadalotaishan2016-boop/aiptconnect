@if($layout === 'bilingual_table')
<table class="poa-bilingual-table" width="100%" cellspacing="0" cellpadding="0">
    <colgroup>
        <col style="width:50%">
        <col style="width:50%">
    </colgroup>
    <tbody>
        <tr>
            <td class="poa-bilingual-title" dir="ltr" style="text-align:center;font-weight:bold;text-decoration:underline;border:1px solid #000;padding:4px">
                {{ $headerEn }}
            </td>
            <td class="poa-bilingual-title" dir="rtl" style="text-align:center;font-weight:bold;text-decoration:underline;border:1px solid #000;padding:4px">
                {{ $headerAr }}
            </td>
        </tr>
        @php $max = max(count($sectionsEn), count($sectionsAr ?? [])); @endphp
        @for($i = 0; $i < $max; $i++)
        <tr>
            <td style="border:1px solid #000;padding:3px 4px;vertical-align:top">{!! nl2br(e($sectionsEn[$i] ?? '')) !!}</td>
            <td dir="rtl" style="border:1px solid #000;padding:3px 4px;vertical-align:top">{!! nl2br(e($sectionsAr[$i] ?? ($sectionsEn[$i] ?? ''))) !!}</td>
        </tr>
        @endfor
    </tbody>
</table>
@else
<article class="poa-sheet">
    <header class="poa-sheet__header">
        <h1 class="poa-sheet__title">{{ $headerEn }}</h1>
    </header>
    <div class="poa-sheet__body">
        @foreach($sectionsEn as $section)
            <section class="poa-clause">
                <p class="poa-clause__text">{!! nl2br(e($section)) !!}</p>
            </section>
        @endforeach
    </div>
</article>
@endif
