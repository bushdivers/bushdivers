<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class CreateDispatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Fuel isn't here: the controller checks it against the chosen variant's tanks.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'aircraft' => 'required|string',
            'fleet_variant_id' => 'required|integer',
            'destination' => 'required|string',
            'is_empty' => 'boolean',
            'cargo' => 'nullable|array',
            'cargo.*' => 'integer',
            'tour' => 'nullable|integer',
            'trip' => 'nullable|integer',
        ];
    }

    /**
     * The dispatch page shows problems as a toast, not next to fields.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            redirect()->back()->with(['error' => $validator->errors()->first()])
        );
    }
}
