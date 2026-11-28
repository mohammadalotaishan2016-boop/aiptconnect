<?php

namespace Modules\Litigation\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Modules\Litigation\Rules\ClientEmailAvailable;

/**
 * The trademark fields of a litigation case. The AJAX modal validates through this request. The case form sends the
 * same fields with a trademark_ prefix and validates them inside store()'s transaction, so it uses rulesFor() directly.
 */
class CaseTrademarkRequest extends FormRequest
{
    private const TRADEMARK_FIELDS = [
        'trademark_aiptref', 'trademark_name', 'trademark_clientref', 'trademark_assigned_to', 'trademark_country_id',
        'trademark_associate_id', 'trademark_methode_id', 'trademark_procedure_id', 'trademark_filing_no',
        'trademark_filing_date', 'trademark_class',
    ];

    /** named with a trademark_ prefix on the case form, without it on the modal */
    private const PREFIXED_FIELDS = [
        'create_new_client', 'existing_client_id', 'new_client_name', 'new_client_email', 'new_client_country_id',
        'new_client_type_id', 'has_opponent_trademark', 'opponent_trademark_option', 'opponent_trademark_id',
        'new_opponent_name', 'new_opponent_reference', 'new_opponent_class', 'new_opponent_filing_no',
        'new_opponent_filing_date',
    ];

    public function authorize(): bool
    {
        return true; // the controller's permission middleware already checked litigation-cases-create
    }

    public function rules(): array
    {
        return self::rulesFor($this) + ['case_aiptref' => 'required|string'];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors(),
        ], 422));
    }

    public static function rulesFor(Request $request, string $prefix = ''): array
    {
        return [
            'trademark_aiptref' => 'required|string',
            'trademark_name' => 'required|string',
            'trademark_logo' => 'required|image|mimes:jpg,png,jpeg,gif,webp|max:2048',
            $prefix . 'new_client_name' => 'required_if:' . $prefix . 'create_new_client,1|nullable|string|max:255',
            $prefix . 'new_client_email' => ['nullable', 'email', 'max:255', new ClientEmailAvailable($request->input($prefix . 'new_client_name'))],
            $prefix . 'new_client_country_id' => 'nullable|integer|exists:li_countries,id',
        ];
    }

    public static function caseFormMessages(): array
    {
        return [
            'trademark_aiptref.required' => 'Trademark AIPTREF is required',
            'trademark_name.required' => 'Trademark Name is required',
            'trademark_logo.required' => 'Trademark Logo is required',
            'trademark_logo.image' => 'Trademark Logo must be an image file',
            'trademark_logo.mimes' => 'Trademark Logo must be JPG, PNG, JPEG, GIF, or WEBP',
            'trademark_logo.max' => 'Trademark Logo must not exceed 2MB',
        ];
    }

    /** the fields the service reads, always under the modal's names */
    public static function fields(Request $request, string $prefix = ''): array
    {
        $data = $request->only(self::TRADEMARK_FIELDS);
        foreach (self::PREFIXED_FIELDS as $field) {
            $data[$field] = $request->input($prefix . $field);
        }

        return $data;
    }

    /** the uploaded files; only the modal has a client logo */
    public static function uploads(Request $request, string $prefix = ''): array
    {
        $file = fn (string $name) => $request->hasFile($name) ? $request->file($name) : null;

        return [
            'client_logo' => $prefix === '' ? $file('new_client_logo') : null,
            'logo' => $file('trademark_logo'),
            'opponent_logo' => $file($prefix . 'new_opponent_logo'),
        ];
    }
}
