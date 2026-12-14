<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ManualPirepRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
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
        return [
            'pirep_id' => 'required',
            'fuel_used' => 'required|numeric|min:0',
            'distance' => 'required|numeric|min:1',
            'flight_time_mins' => 'required|numeric|min:1',
        ];
    }

    public function attributes(): array
    {
        return [
            'fuel_used' => 'fuel used',
            'flight_time_mins' => 'flight time',
        ];
    }

    public function messages(): array
    {
        return [
            'distance.min' => 'Enter the distance flown, at least 1 nm.',
            'flight_time_mins.min' => 'Enter the flight time, at least 1 minute.',
        ];
    }
}
