<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domains\Profielbeheer\Support\DutchPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreProfielbeheerStartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:120'],
            'place_or_address' => ['required', 'string', 'max:200'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'phone' => ['required', 'string', 'max:40'],
            'branche' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company_name' => 'bedrijfsnaam',
            'place_or_address' => 'plaats of adres',
            'contact_name' => 'naam',
            'email' => 'e-mailadres',
            'phone' => 'telefoonnummer',
            'branche' => 'branche',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_name.required' => 'Vul je bedrijfsnaam in.',
            'company_name.max' => 'De bedrijfsnaam mag maximaal 120 tekens bevatten.',
            'place_or_address.required' => 'Vul je plaats of adres in.',
            'place_or_address.max' => 'Plaats of adres mag maximaal 200 tekens bevatten.',
            'contact_name.required' => 'Vul je naam in.',
            'contact_name.max' => 'Je naam mag maximaal 120 tekens bevatten.',
            'email.required' => 'Vul je e-mailadres in.',
            'email.email' => 'Vul een geldig e-mailadres in.',
            'email.max' => 'Het e-mailadres mag maximaal 254 tekens bevatten.',
            'phone.required' => 'Vul je telefoonnummer in.',
            'phone.max' => 'Het telefoonnummer mag maximaal 40 tekens bevatten.',
            'branche.max' => 'Branche mag maximaal 40 tekens bevatten.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $phone = $this->input('phone');
            if (is_string($phone) && $phone !== '' && ! DutchPhone::isValid($phone)) {
                $validator->errors()->add('phone', 'Vul een geldig Nederlands telefoonnummer in.');
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['company_name', 'place_or_address', 'contact_name', 'email', 'phone', 'branche'] as $key) {
            $value = $this->input($key);

            if (is_string($value)) {
                $value = trim($value);
                $normalized[$key] = $value === '' ? null : $value;
            }
        }

        $this->merge($normalized);
    }
}
