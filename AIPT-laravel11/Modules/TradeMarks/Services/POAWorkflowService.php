<?php

namespace Modules\TradeMarks\Services;

use Modules\TradeMarks\Entities\POASignature;
use Modules\TradeMarks\Entities\POATemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class POAWorkflowService
{
    public function getTemplates()
    {
        return POATemplate::with(['country', 'creator'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);
    }

    public function getCountries()
    {
        return DB::table('countries')
            ->whereNull('deleted_at')
            ->orderBy('country_name')
            ->get(['id', 'country_name']);
    }

    public function createTemplate(array $attributes, int $userId, string $userName): POATemplate
    {
        $template = POATemplate::create([
            'template_name' => $attributes['template_name'],
            'country_id' => $attributes['country_id'],
            'template_content' => $attributes['template_content'],
            'description' => $attributes['description'] ?? null,
            'is_active' => $attributes['is_active'] ?? true,
            'requires_signature' => $attributes['requires_signature'] ?? false,
            'signature_field_label' => $attributes['signature_field_label'] ?? 'Signature',
            'signature_instructions' => $attributes['signature_instructions'] ?? null,
            'added_by' => $userId,
        ]);
        $template->available_variables = $template->extractVariables();
        $template->save();

        Log::info('POA Template created', [
            'template_id' => $template->id,
            'user' => $userName,
        ]);

        return $template;
    }

    public function findTemplate(int $id, array $relations = []): POATemplate
    {
        return POATemplate::with($relations)->findOrFail($id);
    }

    public function updateTemplate(POATemplate $template, array $attributes, string $userName): void
    {
        $template->update([
            'template_name' => $attributes['template_name'],
            'country_id' => $attributes['country_id'],
            'template_content' => $attributes['template_content'],
            'description' => $attributes['description'] ?? null,
            'is_active' => $attributes['is_active'] ?? $template->is_active,
            'requires_signature' => $attributes['requires_signature'] ?? false,
            'signature_field_label' => $attributes['signature_field_label'] ?? 'Signature',
            'signature_instructions' => $attributes['signature_instructions'] ?? null,
        ]);
        $template->available_variables = $template->extractVariables();
        $template->save();

        Log::info('POA Template updated', [
            'template_id' => $template->id,
            'user' => $userName,
        ]);
    }

    public function deleteTemplate(POATemplate $template, string $userName): void
    {
        $template->delete();

        Log::info('POA Template deleted', [
            'template_id' => $template->id,
            'user' => $userName,
        ]);
    }

    public function getTemplatesByCountry(int $countryId)
    {
        return POATemplate::where('country_id', $countryId)
            ->where('is_active', true)
            ->get(['id', 'template_name', 'description']);
    }

    public function getRequiredVariableRules(POATemplate $template): array
    {
        $rules = [];
        foreach ($template->extractVariables() as $variable) {
            $rules['variables.' . $variable] = 'required';
        }

        return $rules;
    }

    public function renderTemplate(POATemplate $template, array $variables): string
    {
        return $template->renderTemplate($variables);
    }

    public function createSignature(
        POATemplate $template,
        array $attributes,
        string $ipAddress,
        ?string $userAgent,
        ?int $userId
    ): POASignature {
        $reference = POASignature::generateReference();
        $signature = POASignature::create([
            'poa_template_id' => $template->id,
            'document_reference' => $reference,
            'variables_data' => $attributes['variables'],
            'signature_data' => $attributes['signature_data'],
            'signer_name' => $attributes['signer_name'],
            'signer_email' => $attributes['signer_email'] ?? null,
            'signer_ip' => $ipAddress,
            'signer_user_agent' => $userAgent,
            'signed_at' => now(),
            'signed_by' => $userId,
            'signature_notes' => $attributes['signature_notes'] ?? null,
            'verification_code' => strtoupper(substr(md5(uniqid()), 0, 8)),
        ]);

        Log::info('POA Document signed', [
            'template_id' => $template->id,
            'reference' => $reference,
            'signer' => $attributes['signer_name'],
        ]);

        return $signature;
    }

    public function findSignatureByReference(string $reference, array $relations = []): POASignature
    {
        return POASignature::with($relations)
            ->where('document_reference', $reference)
            ->firstOrFail();
    }

    public function verifySignature(POASignature $signature, string $verificationCode): bool
    {
        return $signature->verify($verificationCode);
    }

    public function getSignaturesForTemplate(int $templateId)
    {
        return POASignature::with('signer')
            ->where('poa_template_id', $templateId)
            ->orderBy('signed_at', 'desc')
            ->paginate(20);
    }
}
