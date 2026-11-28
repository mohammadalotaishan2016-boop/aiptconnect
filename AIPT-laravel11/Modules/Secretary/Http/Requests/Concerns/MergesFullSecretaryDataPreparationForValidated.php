<?php

namespace Modules\Secretary\Http\Requests\Concerns;

/**
 * Laravel's validated() only returns nested keys listed in rules. Our rules only name
 * secretary_data_preparation.team, so c / a / g blocks and serial were dropped before save.
 */
trait MergesFullSecretaryDataPreparationForValidated
{
    /**
     * Summernote returns HTML; most Secretary fields are treated as plain text (nl2br(e())).
     * Convert HTML into safe plain text with newlines so show/export don't display tags.
     */
    protected function summernoteHtmlToText($value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (! is_string($value)) {
            $value = (string) $value;
        }
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        // Normalize common line-break tags into \n before stripping.
        $value = preg_replace('~<\s*br\s*/?\s*>~i', "\n", $value);
        $value = preg_replace('~</\s*p\s*>~i', "\n", $value);
        $value = preg_replace('~</\s*div\s*>~i', "\n", $value);
        $value = preg_replace('~</\s*li\s*>~i', "\n", $value);
        $value = preg_replace('~<\s*li[^>]*>~i', "- ", $value);
        $value = strip_tags($value);
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace("~\r\n?~", "\n", $value);
        $value = preg_replace("~\n{3,}~", "\n\n", $value);

        return trim($value);
    }

    /**
     * Keep Word-editor formatting. An empty editor (including Summernote's blank paragraph) becomes an empty string.
     */
    protected function cleanRichText($value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $clean = \App\Support\HtmlSanitizer::clean($value);
        $plain = trim(html_entity_decode(strip_tags(str_ireplace(['<br>', '<br/>', '<br />'], ' ', $clean))));
        $plain = str_replace("\xc2\xa0", ' ', $plain);
        $plain = preg_replace('/\s+/u', ' ', $plain) ?? $plain;

        return trim($plain) === '' ? '' : $clean;
    }

    /**
     * Description keeps its Word formatting. An empty editor becomes null so the required rule still applies.
     */
    protected function prepareRichTextFields(): void
    {
        if ($this->exists('description')) {
            $clean = $this->cleanRichText($this->input('description'));
            $this->merge(['description' => $clean === '' ? null : $clean]);
        }
    }

    /**
     * One textarea per solution. Blank rows are dropped. The hidden marker lets a save clear every line.
     */
    protected function normalizeSuggestedSolutions(): void
    {
        if (! $this->exists('suggested_solutions_present') && ! $this->exists('suggested_solutions')) {
            return;
        }

        $values = $this->input('suggested_solutions', []);
        if (! is_array($values)) {
            $values = [];
        }

        $lines = [];
        foreach ($values as $value) {
            if (is_string($value)) {
                $text = trim($value);
                $checked = false;
            } elseif (is_array($value)) {
                $text = trim((string) ($value['text'] ?? ''));
                $checked = filter_var($value['checked'] ?? false, FILTER_VALIDATE_BOOLEAN);
            } else {
                continue;
            }

            $text = trim(html_entity_decode(strip_tags($text)));
            if ($text === '') {
                continue;
            }

            $lines[] = [
                'text' => $text,
                'checked' => $checked,
            ];
        }

        $this->merge([
            'suggested_solutions' => array_values($lines),
        ]);
    }

    /**
     * Sanitize summernote HTML for secretary prep JSON blocks (c/a/g).
     *
     * @param array<string, mixed> $prep
     * @return array<string, mixed>
     */
    protected function sanitizeSecretaryPrep(array $prep): array
    {
        foreach (['serial', 'department_name'] as $k) {
            if (array_key_exists($k, $prep)) {
                $prep[$k] = $this->summernoteHtmlToText($prep[$k]);
            }
        }

        foreach (['c', 'a', 'g'] as $blockKey) {
            if (! isset($prep[$blockKey]) || ! is_array($prep[$blockKey])) {
                continue;
            }
            foreach (['reply_ar', 'subject_en', 'subject_ar', 'general_notes'] as $k) {
                if (array_key_exists($k, $prep[$blockKey])) {
                    $prep[$blockKey][$k] = $this->summernoteHtmlToText($prep[$blockKey][$k]);
                }
            }
        }

        return $prep;
    }

    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        if ($key !== null) {
            return $validated;
        }

        if (array_key_exists('secretary_data_preparation', $this->all())) {
            $prep = $this->input('secretary_data_preparation');
            $validated['secretary_data_preparation'] = is_array($prep) ? $this->sanitizeSecretaryPrep($prep) : $prep;
        }

        // Resolution notes and attorney instructions stay plain text.
        // Description is already cleaned as Word HTML in prepareRichTextFields().
        foreach (['resolution_notes', 'atty_instructions'] as $k) {
            if (array_key_exists($k, $validated)) {
                $validated[$k] = $this->summernoteHtmlToText($validated[$k]);
            }
        }

        return $validated;
    }
}
