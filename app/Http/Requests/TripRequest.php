<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Creating or changing a trip: its name, and the aircraft to plan with. */
class TripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:60'],
            'aircraft' => [$this->isMethod('post') ? 'required' : 'nullable', 'string'],
            'fleet_variant_id' => ['required_with:aircraft', 'integer'],
            'contract' => ['nullable', 'integer'],
        ];
    }
}
