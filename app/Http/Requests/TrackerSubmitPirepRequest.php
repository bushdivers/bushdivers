<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * A finished flight sent by the tracker. Bad input answers 400, as the
 * tracker has always been told, rather than Laravel's usual 422.
 */
class TrackerSubmitPirepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pirep_id' => 'required|string',
            'block_off_time' => 'required|date',
            'block_on_time' => 'required|date|after_or_equal:block_off_time',
            'fuel_used' => 'nullable|numeric|min:0',
            'distance' => 'nullable|numeric|min:0',
            'landing_rate' => 'nullable|numeric',
            'landing_pitch' => 'nullable|numeric',
            'landing_bank' => 'nullable|numeric',
            'landing_lat' => 'nullable|numeric|between:-90,90',
            'landing_lon' => 'nullable|numeric|between:-180,180',
            'aircraft_used' => 'nullable|string|max:255',
            'sim_used' => 'nullable|string|max:255',
            'engine_hotstart' => 'nullable|boolean',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => $validator->errors()->first(),
            'errors' => $validator->errors(),
        ], 400));
    }
}
