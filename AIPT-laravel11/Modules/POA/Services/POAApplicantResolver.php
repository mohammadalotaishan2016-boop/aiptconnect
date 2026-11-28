<?php

namespace Modules\POA\Services;

use Illuminate\Validation\ValidationException;

/**
 * One applicant resolve step before compose.
 * Copies bilingual fields onto the POA payload. Does not render clauses.
 */
class POAApplicantResolver
{
    public function __construct(
        protected POAApplicantLookupService $lookup
    ) {}

    /**
     * Map *_en aliases once at the edge. Canonical keys have no _en suffix.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalizeFieldNames(array $data): array
    {
        if (trim((string) ($data['applicant_name'] ?? '')) === '' && isset($data['applicant_name_en'])) {
            $data['applicant_name'] = $data['applicant_name_en'];
        }
        if (trim((string) ($data['applicant_address'] ?? '')) === '' && isset($data['applicant_address_en'])) {
            $data['applicant_address'] = $data['applicant_address_en'];
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolve(array $data): array
    {
        $data = $this->normalizeFieldNames($data);
        $mode = $data['applicant_mode'] ?? (! empty($data['applicant_id']) ? 'existing' : 'new');
        $module = $data['source_module'] ?? null;
        $applicantId = ! empty($data['applicant_id']) ? (int) $data['applicant_id'] : null;

        if ($mode === 'existing') {
            if ($applicantId && $module) {
                $fields = $this->lookup->documentFields($module, $applicantId);
                if ($fields) {
                    // The master record often has no address. Keep what was typed on the POA.
                    foreach ($fields as $key => $value) {
                        if (trim((string) ($data[$key] ?? '')) === '' && trim((string) $value) !== '') {
                            $data[$key] = $value;
                        }
                    }
                }
            }

            return $data;
        }

        // Add new: leftover applicant_id is only kept when it is the same person just posted.
        if ($applicantId && $module) {
            $fields = $this->lookup->documentFields($module, $applicantId);
            $postedName = trim((string) ($data['applicant_name'] ?? ''));
            $storedName = trim((string) ($fields['applicant_name'] ?? ''));

            if (! $fields || ($postedName !== '' && $storedName !== '' && $postedName !== $storedName)) {
                throw ValidationException::withMessages([
                    'applicant_id' => ['The applicant id does not match the name entered for Add new. Clear the selection and try again.'],
                ]);
            }

            foreach (['applicant_name_ar', 'applicant_address', 'applicant_address_ar'] as $key) {
                if (trim((string) ($data[$key] ?? '')) === '' && ! empty($fields[$key])) {
                    $data[$key] = $fields[$key];
                }
            }

            return $data;
        }

        $data['applicant_id'] = null;

        return $data;
    }
}
