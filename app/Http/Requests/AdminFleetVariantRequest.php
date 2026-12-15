<?php

namespace App\Http\Requests;

use App\Models\Enums\SimType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class AdminFleetVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('fleet_admin') || $this->user()->is_admin;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'is_default' => 'required|boolean',
            'extra_price' => 'nullable|numeric|min:0',
            'pax_capacity' => 'required|numeric|min:0',
            'cargo_capacity' => 'required|numeric|min:0',
            'fuel_capacity' => 'required|numeric|min:1',
            'range' => 'required|numeric|min:1',
            'mtow' => 'required|numeric|min:1',
            'zfw' => 'required|numeric|min:1|lte:mtow',
            'sim_type' => 'nullable|array',
            'sim_type.*' => [new Enum(SimType::class)],
        ];
    }
}
