<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseAircraftRequest extends FormRequest
{
    /**
     * Who may buy for the fleet is checked in the controller, which
     * answers with a flash message rather than a 403.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $used = $this->input('purchaseType') === 'used';

        return [
            'purchaseType' => ['required', 'in:new,used'],
            'id' => ['required', 'integer'],
            'reg' => [
                'required', 'string', 'min:2', 'max:8', 'regex:/^[A-Za-z0-9-]+$/',
                $used
                    ? Rule::unique('aircraft', 'registration')->ignore((int) $this->input('id'))
                    : Rule::unique('aircraft', 'registration'),
            ],
            'hub' => ['required', 'string', Rule::exists('airports', 'identifier')],
            'deliveryIcao' => ['required_if:purchaseType,new', 'nullable', 'string'],
            'variant' => ['nullable', 'integer'],
            'inspection' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reg.unique' => 'That registration is already in use.',
            'reg.regex' => 'Use letters, numbers and dashes only.',
            'hub.exists' => 'There is no airport with that ICAO.',
        ];
    }
}
