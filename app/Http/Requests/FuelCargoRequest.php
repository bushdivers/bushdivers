<?php

namespace App\Http\Requests;

use App\Models\Enums\FuelType;
use Illuminate\Foundation\Http\FormRequest;

class FuelCargoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // The weight (and so the pay) is worked out from qty on the server.
        return [
            'destination' => 'required',
            'qty' => 'required|integer|min:1',
            'fuel_type' => 'required|in:'.FuelType::AVGAS.','.FuelType::JET,
        ];
    }
}
