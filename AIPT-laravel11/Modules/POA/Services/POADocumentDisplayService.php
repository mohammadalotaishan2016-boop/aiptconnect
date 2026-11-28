<?php

namespace Modules\POA\Services;

use Modules\POA\Entities\POACountryNote;
use Modules\POA\Entities\POADocument;
use Modules\POA\Entities\POASignature;

class POADocumentDisplayService
{
    public function __construct(
        protected POADocumentComposer $composer
    ) {}

    public const LANG_BOTH = 'both';
    public const LANG_EN = 'en';
    public const LANG_AR = 'ar';

    public const SIG_NORMAL = 'normal';
    public const SIG_ESIGN = 'esign';

    public const ALIGN_LEFT = 'left';
    public const ALIGN_RIGHT = 'right';
    public const ALIGN_CENTER = 'center';
    public const ALIGN_JUSTIFY = 'justify';

    public function hasArabicContent(POADocument $document): bool
    {
        $payload = $this->frozenPayload($document);
        if ($payload) {
            return count($payload['sections_ar'] ?? []) > 0;
        }

        return trim((string) $document->rendered_content_ar) !== '';
    }

    public function normalizeLanguageMode(string $mode, bool $hasArabic): string
    {
        if (! in_array($mode, [self::LANG_BOTH, self::LANG_EN, self::LANG_AR], true)) {
            $mode = self::LANG_BOTH;
        }

        if (! $hasArabic) {
            return self::LANG_EN;
        }

        return $mode;
    }

    public function resolveLanguageModeFromRequest(?string $language, ?bool $includeEnglish, bool $hasArabic): string
    {
        if ($language === null && $includeEnglish !== null) {
            $language = $includeEnglish ? self::LANG_BOTH : self::LANG_AR;
        }

        return $this->normalizeLanguageMode($language ?? self::LANG_BOTH, $hasArabic);
    }

    public function defaultSignatureMode(?POASignature $signature): string
    {
        return $signature ? self::SIG_ESIGN : self::SIG_NORMAL;
    }

    public function normalizeSignatureMode(string $mode, ?POASignature $signature): string
    {
        if (! in_array($mode, [self::SIG_NORMAL, self::SIG_ESIGN], true)) {
            $mode = self::SIG_NORMAL;
        }

        if ($mode === self::SIG_ESIGN && ! $signature) {
            return self::SIG_NORMAL;
        }

        return $mode;
    }

    public function resolveSignatureModeFromRequest(?string $mode, ?POASignature $signature): string
    {
        return $this->normalizeSignatureMode($mode ?? $this->defaultSignatureMode($signature), $signature);
    }

    public function normalizeTextAlign(?string $align): string
    {
        $align = strtolower(trim((string) $align));

        if (! in_array($align, [
            self::ALIGN_LEFT,
            self::ALIGN_RIGHT,
            self::ALIGN_CENTER,
            self::ALIGN_JUSTIFY,
        ], true)) {
            return self::ALIGN_JUSTIFY;
        }

        return $align;
    }

    public function resolveTextAlignFromRequest(?string $align): string
    {
        return $this->normalizeTextAlign($align);
    }

    public function sectionIsSignature(string $section): bool
    {
        return $this->isSignatureSection(trim($section));
    }

    /**
     * Saved edits keep their wording. The signature footer stays current:
     * POSITION under NAME, and DATE set to the day the sheet is shown or printed.
     */
    public function refreshSignatureLines(string $html, string $signerName = '', string $signerTitle = '', ?POASignature $signature = null): string
    {
        $date = $signature?->signed_at?->format('d/m/Y') ?: now()->format('d/m/Y');
        $signerName = trim($signerName);
        $signerTitle = trim($signerTitle);

        if (! str_contains($html, 'POSITION:')) {
            $html = preg_replace(
                '/(<p class="poa-signature-line">\s*(?:<(?:strong|b)>)?NAME:)(?:(?!<\/p>).)*<\/p>/u',
                '$0'."\n".'    <p class="poa-signature-line"><strong>POSITION:</strong></p>',
                $html,
                1
            ) ?? $html;
        }

        if (! str_contains($html, 'المنصب:')) {
            $html = preg_replace(
                '/(<p class="poa-signature-line">\s*(?:<(?:strong|b)>)?الاسم:)(?:(?!<\/p>).)*<\/p>/u',
                '$0'."\n".'    <p class="poa-signature-line"><strong>المنصب:</strong></p>',
                $html,
                1
            ) ?? $html;
        }

        $html = preg_replace(
            '/(<p class="poa-signature-line">(?:<(?:strong|b)>)?(?:DATE|التاريخ):)(?:(?!<\/p>).)*/u',
            '$1 '.$date,
            $html
        ) ?? $html;

        $html = preg_replace(
            '/(?:<br\s*\/?>\s*)?(<div class="poa-signature-area")/i',
            '<br>$1',
            $html
        ) ?? $html;

        $html = $this->fillSignatureValue($html, 'NAME', $signerName);
        $html = $this->fillSignatureValue($html, 'POSITION', $signerTitle);
        $html = $this->fillSignatureValue($html, 'الاسم', $this->spellSignature($signerName));
        $html = $this->fillSignatureValue($html, 'المنصب', $this->spellSignature($signerTitle));

        $signatureImage = $signature?->safeSignatureData() ?? '';
        if ($signatureImage !== '') {
            $html = $this->fillSignatureImage($html, 'SIGNATURE', $signatureImage);
            $html = $this->fillSignatureImage($html, 'التوقيع', $signatureImage);
        }

        $html = $this->matchReferencePartyAndAgents($html);

        // Drop editor font-size spans so the title uses the 24pt sheet style.
        $html = preg_replace_callback(
            '/(<h1 class="poa-sheet__title[^"]*">)(.*?)(<\/h1>)/su',
            function (array $match): string {
                $text = trim(html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                return $match[1].htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8').$match[3];
            },
            $html
        ) ?? $html;

        return $html;
    }

    /**
     * Notes for the selected countries, rendered as the page that follows the deed.
     *
     * @param  array<int, int|string>  $countryIds
     */
    public function notesPageHtml(array $countryIds, string $languageMode = self::LANG_BOTH, bool $hideArabicPane = false): string
    {
        $countryIds = array_values(array_unique(array_filter(array_map('intval', $countryIds))));
        if ($countryIds === [] || ! in_array($languageMode, [self::LANG_BOTH, self::LANG_EN, self::LANG_AR], true)) {
            if ($countryIds === []) {
                return '';
            }
            $languageMode = self::LANG_BOTH;
        }

        $grouped = POACountryNote::with('country')
            ->whereIn('country_id', $countryIds)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('country_id');

        if ($grouped->isEmpty()) {
            return '';
        }

        $profiles = app(POALegalizedCountryProfile::class);
        $groups = [];
        foreach ($countryIds as $countryId) {
            $items = $grouped->get($countryId);
            if (! $items || $items->isEmpty()) {
                continue;
            }

            $country = $items->first()->country;
            $profile = $profiles->resolve($countryId);
            $nameEn = trim((string) ($country->country_name ?? ''));
            $groups[] = [
                'name_en' => $nameEn,
                'name_ar' => trim((string) ($profile['country_ar'] ?? '')) ?: $nameEn,
                'notes' => $items,
            ];
        }

        if ($groups === []) {
            return '';
        }

        return view('poa::documents.partials.notes-page', [
            'groups' => $groups,
            'languageMode' => $languageMode,
            'hideArabicPane' => $hideArabicPane,
        ])->render();
    }

    public function renderSheet(
        POADocument $document,
        ?POASignature $signature = null,
        string $languageMode = self::LANG_BOTH,
        string $signatureMode = self::SIG_NORMAL,
        bool $preview = false,
        string $textAlign = self::ALIGN_JUSTIFY
    ): string {
        $document->loadMissing([
            'type', 'template', 'agents', 'actions', 'subjectMatters', 'legalPowers', 'countries', 'durationType',
        ]);

        // Only use snapshot when the user saved Word-style edits (not the auto-composed HTML from create)
        $snapshot = $document->rendered_html_snapshot;
        if (is_string($snapshot) && str_contains($snapshot, 'data-poa-user-edited')) {
            return $this->boldNames(
                $this->refreshSignatureLines(
                    $snapshot,
                    (string) $document->representative_name,
                    (string) $document->representative_title,
                    $signature
                ),
                $this->countryNamesFor($document)
            );
        }

        $document = app(POADocumentService::class)->ensureFrozen($document);
        $composed = $this->frozenPayload($document) ?? $this->composeFromDocument($document);

        return $this->boldNames(
            $this->renderFromComposed(
                $composed,
                $document,
                $signature,
                $languageMode,
                $signatureMode,
                $preview,
                $textAlign
            ),
            $this->countryNamesFor($document)
        );
    }

    /**
     * Same sheet HTML as show/PDF. Used by wizard preview and by renderSheet.
     *
     * @param  array<string, mixed>  $composed
     */
    public function renderFromComposed(
        array $composed,
        ?POADocument $document = null,
        ?POASignature $signature = null,
        string $languageMode = self::LANG_BOTH,
        string $signatureMode = self::SIG_NORMAL,
        bool $preview = false,
        string $textAlign = self::ALIGN_JUSTIFY
    ): string {
        $hasArabic = count($composed['sections_ar'] ?? []) > 0;
        $languageMode = $this->normalizeLanguageMode($languageMode, $hasArabic);
        $signatureMode = $this->normalizeSignatureMode($signatureMode, $signature);
        $textAlign = $this->normalizeTextAlign($textAlign);

        if ($document) {
            $composed['sections_en'] = $this->fillBlankEnglishAddress(
                $composed['sections_en'] ?? [],
                $document
            );
            $composed['sections_ar'] = $this->spellArabicApplicantSections(
                $composed['sections_ar'] ?? [],
                $document
            );
        }

        $layout = $composed['layout']
            ?? $document?->template?->layout
            ?? (($document && $document->isLegalized()) ? 'bilingual_table' : 'single_column');

        $useBilingualLayout = $layout === 'bilingual_table';
        $showBilingual = $useBilingualLayout && $languageMode === self::LANG_BOTH;

        if ($preview && $signature) {
            $showEsignFooter = true;
            $showManualSignature = true;
        } else {
            $showEsignFooter = $signatureMode === self::SIG_ESIGN && $signature;
            // The NAME / POSITION / SIGNATURE / DATE lines are the deed itself.
            // E-sign mode used to drop them, and the PDF then hid the e-sign footer too.
            $showManualSignature = true;
        }

        $html = view('poa::documents.partials.sheet', [
            'document' => $document,
            'signature' => $signature,
            'headerEn' => $composed['header_en'] ?? '',
            'headerAr' => $composed['header_ar'] ?? '',
            'sectionsEn' => $composed['sections_en'] ?? [],
            'sectionsAr' => $composed['sections_ar'] ?? [],
            'languageMode' => $languageMode,
            'signatureMode' => $signatureMode,
            'textAlign' => $textAlign,
            'layout' => $layout,
            'showBilingual' => $showBilingual,
            'showArabicOnly' => $languageMode === self::LANG_AR,
            'showEnglishOnly' => $languageMode === self::LANG_EN || (! $showBilingual && $languageMode === self::LANG_BOTH),
            'showEsignFooter' => $showEsignFooter,
            'showManualSignature' => $showManualSignature,
            'signerName' => trim((string) ($document?->representative_name ?: ($composed['representative_name'] ?? ''))),
            'signerTitle' => trim((string) ($document?->representative_title ?: ($composed['representative_title'] ?? ''))),
        ])->render();

        return $this->boldNames($html, array_merge(
            $composed['country_names_en'] ?? [],
            $composed['country_names_ar'] ?? [],
            $document ? $this->countryNamesFor($document) : []
        ));
    }

    /**
     * English and Arabic labels for the countries selected on this deed.
     *
     * @return array<int, string>
     */
    protected function countryNamesFor(POADocument $document): array
    {
        $document->loadMissing('countries');
        $profiles = app(POALegalizedCountryProfile::class);
        $names = [];

        foreach ($document->countries as $country) {
            $name = trim((string) $country->country_name);
            if ($name !== '') {
                $names[] = $name;
            }

            $profile = $profiles->resolve((int) $country->id);
            foreach (['country_en', 'country_ar'] as $key) {
                $label = trim((string) ($profile[$key] ?? ''));
                if ($label !== '') {
                    $names[] = $label;
                }
            }
        }

        return $names;
    }

    /**
     * Wrap each country name in <strong>. Safe to run more than once.
     *
     * @param  array<int, string>  $names
     */
    protected function boldNames(string $html, array $names): string
    {
        $names = array_values(array_unique(array_filter(array_map(
            fn ($name) => trim((string) $name),
            $names
        ), fn (string $name) => $name !== '')));

        usort($names, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));

        foreach ($names as $name) {
            $subject = $html;
            $html = preg_replace_callback(
                '/(?:(?<![\p{L}\p{N}])|(?<=و))('.preg_quote($name, '/').')(?![\p{L}\p{N}])/iu',
                function (array $match) use ($subject): string {
                    $text = $match[1][0];
                    $offset = $match[1][1];
                    $before = substr($subject, max(0, $offset - 8), min(8, $offset));
                    if (str_ends_with($before, '<strong>') || str_ends_with($before, '<b>')) {
                        return $text;
                    }

                    return '<strong>'.$text.'</strong>';
                },
                $subject,
                -1,
                $count,
                PREG_OFFSET_CAPTURE
            ) ?? $html;
        }

        return $html;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function frozenPayload(POADocument $document): ?array
    {
        $payload = $document->rendered_payload;
        if (! is_array($payload) || empty($payload['sections_en'])) {
            return null;
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    protected function composeFromDocument(POADocument $document): array
    {
        $data = [
            'type_id' => $document->type_id,
            'template_id' => $document->template_id,
            'applicant_name' => $document->applicant_name,
            'applicant_name_ar' => $document->applicant_name_ar,
            'applicant_address' => $document->applicant_address,
            'applicant_address_ar' => $document->applicant_address_ar,
            'agent_ids' => $document->agents->pluck('id')->all(),
            'action_ids' => $document->actions->pluck('id')->all(),
            'subject_ids' => $document->subjectMatters->pluck('id')->all(),
            'legal_power_ids' => $document->relationLoaded('legalPowers')
                ? $document->legalPowers->pluck('id')->all()
                : $document->legalPowers()->pluck('poa_legal_powers.id')->all(),
            'country_ids' => $document->countries->pluck('id')->all(),
            'duration_type_id' => $document->duration_type_id,
            'duration_years' => $document->duration_years,
            'jointly_or_separately' => $document->jointly_or_separately,
            'primary_country_id' => $document->countries->first()?->id,
            'source_module' => $document->source_module,
            'applicant_id' => $document->applicant_id,
        ];

        // Fallback when document row is missing AR (or EN) applicant fields.
        if ($document->applicant_id && $document->source_module) {
            $fields = app(POAApplicantLookupService::class)->documentFields(
                $document->source_module,
                (int) $document->applicant_id
            );
            if ($fields) {
                foreach (['applicant_name', 'applicant_name_ar', 'applicant_address', 'applicant_address_ar'] as $key) {
                    if (trim((string) ($data[$key] ?? '')) === '' && ! empty($fields[$key])) {
                        $data[$key] = $fields[$key];
                    }
                }
            }
        }

        return $this->composer->compose($data);
    }

    /**
     * Frozen deeds keep the applicant lines that were saved earlier.
     * Replace the Arabic party lines with the spelling of the current applicant.
     *
     * @param  array<int, string>  $sections
     * @return array<int, string>
     */
    /**
     * A saved deed can have a blank "Of:" line when the master applicant address was empty.
     * Use the address stored on the POA when that line has nothing else.
     *
     * @param  array<int, string>  $sections
     * @return array<int, string>
     */
    protected function fillBlankEnglishAddress(array $sections, POADocument $document): array
    {
        if (! isset($sections[0]) || ! is_string($sections[0])) {
            return $sections;
        }

        $address = trim((string) $document->applicant_address);
        if ($address === '') {
            return $sections;
        }

        $sections[0] = preg_replace_callback(
            '/^(I\/We:\s*\n.+?\n\nOf:\s*\n)(.*)$/s',
            function (array $matches) use ($address): string {
                $current = $this->withoutRepresentativeLine($matches[2]);

                return $matches[1].($current !== '' ? $current : $address);
            },
            $sections[0],
            1
        ) ?? $sections[0];

        return $sections;
    }

    protected function spellArabicApplicantSections(array $sections, POADocument $document): array
    {
        if (! isset($sections[0]) || ! is_string($sections[0])) {
            return $sections;
        }

        $spelling = app(POAEnglishArabicTransliterator::class);
        $name = $spelling->transliterate($document->applicant_name);
        $address = $spelling->transliterate($document->applicant_address);

        $sections[0] = preg_replace_callback(
            '/^(أنا الموقع أدناه:|أنا\/نحن:)\s*\n.*?\n\n(المقيم في:|من:)\s*\n.*$/su',
            function (array $matches) use ($name, $address): string {
                return $matches[1]."\n".$name."\n\n".$matches[2]."\n".$address;
            },
            $sections[0],
            1
        ) ?? $sections[0];

        return $sections;
    }

    public function formatSection(string $section, string $locale = 'en', string $signerName = '', string $signerTitle = '', string $signatureImage = '', ?string $signedDate = null): string
    {
        $section = $this->withoutAhmedHammam(trim($section));
        $signerName = trim($signerName);
        $signerTitle = trim($signerTitle);
        $signatureImage = trim($signatureImage);
        $signedDate = trim((string) $signedDate);

        if ($locale === 'ar') {
            return $this->formatArabicSection(
                $section,
                $this->spellSignature($signerName),
                $this->spellSignature($signerTitle),
                $signatureImage,
                $signedDate
            );
        }

        return $this->formatEnglishSection($section, $signerName, $signerTitle, $signatureImage, $signedDate);
    }

    protected function formatEnglishSection(string $section, string $signerName = '', string $signerTitle = '', string $signatureImage = '', string $signedDate = ''): string
    {
        if (preg_match('/^I\/We:\s*\n(.+?)\n\nOf:\s*\n(.+)$/s', $section, $matches)) {
            return $this->partyBlock('I/We:', trim($matches[1]), 'Of:', $this->withoutRepresentativeLine($matches[2]), 'en');
        }

        if (preg_match('/^Have appointed:\s*\n\n([\s\S]+)$/s', $section, $matches)) {
            return '<p class="poa-clause__label" dir="ltr" lang="en">Have appointed:</p>'
                .'<p class="poa-clause__text" dir="ltr" lang="en">'.$this->agentBlockHtml(trim($matches[1])).'</p>';
        }

        if ($this->isScopeSection($section, 'en')) {
            return $this->formatScopeSection($section, 'en');
        }

        // Legalized / Signed powers intro + bullets — before generic bullet handling
        if (preg_match('/^(For the Purpose of this POA.+?:)\s*\n([\s\S]+)$/s', $section, $matches)) {
            return $this->powersList($matches[1], $matches[2], 'en');
        }

        if ($this->containsBulletLines($section)) {
            return $this->formatBulletSection($section, 'en');
        }

        if (str_starts_with($section, 'Duration')) {
            $body = trim(preg_replace('/^Duration\s*/', '', $section));

            return $body !== ''
                ? '<p class="poa-clause__text" dir="ltr" lang="en">'.nl2br(e($body)).'</p>'
                : '';
        }

        if ($this->isSignatureSection($section)) {
            return view('poa::documents.partials.signature-block', [
                'locale' => 'en',
                'signerName' => $signerName,
                'signerTitle' => $signerTitle,
                'signatureImage' => $signatureImage,
                'signedDate' => $signedDate,
            ])->render();
        }

        return '<p class="poa-clause__text" dir="ltr" lang="en">'.nl2br(e($section)).'</p>';
    }

    protected function formatArabicSection(string $section, string $signerName = '', string $signerTitle = '', string $signatureImage = '', string $signedDate = ''): string
    {
        if (preg_match('/^أنا\/نحن:\s*\n(.+?)\n\nمن:\s*\n(.+)$/su', $section, $matches)) {
            return $this->partyBlock('أنا/نحن:', trim($matches[1]), 'من:', $this->withoutRepresentativeLine($matches[2]), 'ar');
        }

        if (preg_match('/^أنا الموقع أدناه:\s*\n(.+?)\n\nالمقيم في:\s*\n(.+)$/su', $section, $matches)) {
            return $this->partyBlock('أنا الموقع أدناه:', trim($matches[1]), 'المقيم في:', $this->withoutRepresentativeLine($matches[2]), 'ar');
        }

        if (preg_match('/^قد عين(?:نا|ا):\s*\n([\s\S]+)$/su', $section, $matches)) {
            $label = str_starts_with($section, 'قد عيننا:') ? 'قد عيننا:' : 'قد عينا:';

            return '<p class="poa-clause__label" dir="rtl" lang="ar">'.$label.'</p>'
                .'<p class="poa-clause__text" dir="rtl" lang="ar">'.$this->agentBlockHtml(trim($matches[1])).'</p>';
        }

        if ($this->isScopeSection($section, 'ar')) {
            return $this->formatScopeSection($section, 'ar');
        }

        // Legalized: وتحقيقا… / Signed: لغرض هذا التوكيل…
        if (preg_match('/^((?:وتحقيقا لأغراض هذه الوكالة الشرعية|لغرض هذا التوكيل).+?:)\s*\n([\s\S]+)$/su', $section, $matches)) {
            return $this->powersList($matches[1], $matches[2], 'ar');
        }

        if ($this->containsBulletLines($section)) {
            return $this->formatBulletSection($section, 'ar');
        }

        if (preg_match('/^المدة\s*\n(.+)$/su', $section, $matches)) {
            return '<p class="poa-clause__text" dir="rtl" lang="ar">'.nl2br(e(trim($matches[1]))).'</p>';
        }

        if ($this->isSignatureSection($section)) {
            return view('poa::documents.partials.signature-block', [
                'locale' => 'ar',
                'signerName' => $signerName,
                'signerTitle' => $signerTitle,
                'signatureImage' => $signatureImage,
                'signedDate' => $signedDate,
            ])->render();
        }

        return '<p class="poa-clause__text" dir="rtl" lang="ar">'.nl2br(e($section)).'</p>';
    }

    /**
     * Allow <strong> from agent formatter; escape everything else.
     */
    /**
     * Reference signed layout: "I/We: Name" and "Of: Address" on one line each,
     * and each agent as "• Name with address at …" with and/or between bullets.
     */
    protected function matchReferencePartyAndAgents(string $html): string
    {
        $html = preg_replace(
            '/<p class="poa-clause__label[^"]*">\s*(I\/We:)\s*<\/p>\s*<p class="poa-clause__text[^"]*">\s*<strong>(.*?)<\/strong>\s*<\/p>\s*<p class="poa-clause__label[^"]*">\s*(Of:)\s*<\/p>\s*<p class="poa-clause__text[^"]*">\s*<strong>(.*?)<\/strong>\s*<\/p>/su',
            '<p class="poa-clause__text" dir="ltr" lang="en"><strong>$1 $2</strong></p><p class="poa-clause__text" dir="ltr" lang="en"><strong>$3 $4</strong></p>',
            $html
        ) ?? $html;

        $html = preg_replace(
            '/<p class="poa-clause__label[^"]*">\s*(أنا\/نحن:|أنا الموقع أدناه:)\s*<\/p>\s*<p class="poa-clause__text[^"]*">\s*<strong>(.*?)<\/strong>\s*<\/p>\s*<p class="poa-clause__label[^"]*">\s*(من:|المقيم في:)\s*<\/p>\s*<p class="poa-clause__text[^"]*">\s*<strong>(.*?)<\/strong>\s*<\/p>/su',
            '<p class="poa-clause__text" dir="rtl" lang="ar"><strong>$1 $2</strong></p><p class="poa-clause__text" dir="rtl" lang="ar"><strong>$3 $4</strong></p>',
            $html
        ) ?? $html;

        return $this->joinAgentAddress($html);
    }

    protected function joinAgentAddress(string $html): string
    {
        return preg_replace(
            '/<\/strong>\s*(?:<br\s*\/?>\s*)?(?=with address at|بالعنوان)/iu',
            '</strong> ',
            $html
        ) ?? $html;
    }

    protected function agentBlockHtml(string $html): string
    {
        $html = $this->joinAgentAddress($html);
        $parts = preg_split('/(<strong>.*?<\/strong>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = '';

        foreach ($parts as $part) {
            if (preg_match('/^<strong>(.*)<\/strong>$/s', $part, $m)) {
                $out .= '<strong>'.e($m[1]).'</strong>';
            } else {
                $out .= e($part);
            }
        }

        return nl2br($out);
    }

    protected function withoutAhmedHammam(string $text): string
    {
        $text = preg_replace('/\n*(?:and\/or)\s*\n\s*Ahmed Hammam Hasan Mohammad\s*/u', '', $text) ?? $text;
        $text = preg_replace('/\n*(?:و\/أو)\s*\n\s*أحمد همام حسن محمد\s*/u', '', $text) ?? $text;

        return $text;
    }

    protected function withoutRepresentativeLine(string $text): string
    {
        $text = preg_replace('/\n*\s*Legally represented by:.*$/su', '', $text) ?? $text;
        $text = preg_replace('/\n*\s*ويمثلها قانوناً:.*$/su', '', $text) ?? $text;

        return trim($text);
    }

    protected function partyBlock(string $label1, string $name, string $label2, string $address, string $locale): string
    {
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';
        $address = $this->withoutRepresentativeLine($address);
        if ($locale === 'ar') {
            $spelling = app(POAEnglishArabicTransliterator::class);
            $name = $spelling->transliterate($name);
            $address = $spelling->transliterate($address);
        }

        return '<div class="poa-party-block" dir="'.$dir.'" lang="'.$locale.'">'
            .'<p class="poa-clause__text"><strong>'.$label1.' '.e($name).'</strong></p>'
            .'<p class="poa-clause__text"><strong>'.$label2.' '.nl2br(e($address)).'</strong></p>'
            .'</div>';
    }

    protected function isScopeSection(string $section, string $locale): bool
    {
        if ($locale === 'ar') {
            return (bool) preg_match('/^مجتمعين\s/u', $section)
                || str_starts_with($section, 'للعمل كوكلاء')
                || str_starts_with($section, 'وكلاء ينوبون عنا');
        }

        return (bool) preg_match('/^Jointly or separately/i', $section)
            || str_starts_with($section, 'To act as our agents')
            || str_starts_with($section, 'to act as our agents');
    }

    protected function containsBulletLines(string $section): bool
    {
        return (bool) preg_match('/^\s*•\s/mu', $section);
    }

    protected function formatScopeSection(string $section, string $locale): string
    {
        if ($this->containsBulletLines($section)) {
            return $this->formatBulletSection($section, $locale);
        }

        return $this->scopeParagraph($section, $locale);
    }

    protected function formatBulletSection(string $section, string $locale): string
    {
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';
        $lines = preg_split('/\r\n|\r|\n/u', trim($section)) ?: [];
        $html = '';
        $pendingText = [];
        $items = [];

        $flushText = function () use (&$html, &$pendingText, $dir, $locale): void {
            if ($pendingText === []) {
                return;
            }

            $html .= '<p class="poa-clause__text" dir="'.$dir.'" lang="'.$locale.'">'
                .e(implode(' ', $pendingText)).'</p>';
            $pendingText = [];
        };

        $flushList = function () use (&$html, &$items, $dir, $locale): void {
            if ($items === []) {
                return;
            }

            $html .= '<ul class="poa-list" dir="'.$dir.'" lang="'.$locale.'">'.implode('', $items).'</ul>';
            $items = [];
        };

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (preg_match('/^•\s*(.+)$/u', $line, $matches)) {
                $flushText();
                // Preserve court punctuation (، / , / .) — never rewrite
                $items[] = '<li>'.e(rtrim($matches[1])).'</li>';
            } else {
                $flushList();
                $pendingText[] = $line;
            }
        }

        $flushText();
        $flushList();

        return $html !== '' ? $html : $this->scopeParagraph($section, $locale);
    }

    /**
     * Scope clause as one flowing paragraph (no mid-sentence line breaks).
     */
    protected function scopeParagraph(string $section, string $locale): string
    {
        $text = preg_replace('/\s+/u', ' ', trim($section)) ?? trim($section);
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';

        return '<p class="poa-clause__text poa-scope-paragraph" dir="'.$dir.'" lang="'.$locale.'">'.e($text).'</p>';
    }

    protected function powersList(string $intro, string $body, string $locale): string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", trim($body)))));

        if (count($lines) <= 1) {
            $dir = $locale === 'ar' ? 'rtl' : 'ltr';

            return '<p class="poa-clause__text" dir="'.$dir.'" lang="'.$locale.'">'.nl2br(e(trim($intro."\n".$body))).'</p>';
        }

        $dir = $locale === 'ar' ? 'rtl' : 'ltr';
        $items = array_map(function (string $line) {
            // Strip compose-time bullet; keep exact court punctuation on the label
            $line = preg_replace('/^•\s*/u', '', $line) ?? $line;

            return '<li>'.e(rtrim($line)).'</li>';
        }, $lines);

        return '<p class="poa-clause__text" dir="'.$dir.'" lang="'.$locale.'">'.e(trim($intro)).'</p>'
            .'<ul class="poa-list" dir="'.$dir.'" lang="'.$locale.'">'.implode('', $items).'</ul>';
    }

    protected function spellSignature(string $value): string
    {
        $value = trim($value);
        if ($value === '' || preg_match('/\p{Arabic}/u', $value)) {
            return $value;
        }

        return app(POAEnglishArabicTransliterator::class)->transliterate($value);
    }

    /**
     * Put the legal representative on NAME / POSITION (and the Arabic labels).
     */
    protected function fillSignatureValue(string $html, string $label, string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return $html;
        }

        $safe = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $quoted = preg_quote($label, '/');

        return preg_replace(
            '/(<p class="poa-signature-line">\s*(?:<(?:strong|b)>)?'.$quoted.':\s*(?:<\/(?:strong|b)>)?)(?:(?!<\/p>).)*<\/p>/u',
            '$1 '.$safe.'</p>',
            $html,
            1
        ) ?? $html;
    }

    /**
     * Place the drawn signature on the SIGNATURE / التوقيع line.
     */
    protected function fillSignatureImage(string $html, string $label, string $image): string
    {
        $image = trim($image);
        if ($image === '' || ! str_starts_with($image, 'data:image/png;base64,')) {
            return $html;
        }

        $img = '<img src="'.htmlspecialchars($image, ENT_QUOTES | ENT_HTML5, 'UTF-8').'" alt="Signature" class="poa-sheet__signature-img" width="140" height="46" style="width:140px;height:46px;vertical-align:middle;">';
        $quoted = preg_quote($label, '/');

        return preg_replace(
            '/(<p class="poa-signature-line">\s*(?:<(?:strong|b)>)?'.$quoted.':\s*(?:<\/(?:strong|b)>)?)(?:(?!<\/p>).)*<\/p>/u',
            '$1 '.$img.'</p>',
            $html,
            1
        ) ?? $html;
    }

    protected function isSignatureSection(string $section): bool
    {
        return str_starts_with($section, 'NAME:')
            || str_contains($section, 'SIGNATURE:')
            || str_contains($section, 'الاسم:')
            || str_contains($section, 'التوقيع:');
    }
}
