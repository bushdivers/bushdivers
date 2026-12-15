<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminAddDispatch extends FormRequest
{
    /** Identical contracts made at once, so several pilots can take one. */
    public const MAX_COPIES = 10;

    /** Pounds or passengers in one contract. */
    public const MAX_QTY = 50000;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasRole('dispatcher') || $this->user()->is_admin;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source_airport_id' => 'required|exists:airports,identifier',
            'destination_airport_id' => 'required|exists:airports,identifier|different:source_airport_id',
            'cargo_type_id' => 'required|exists:cargo_types,id',
            'cargo_qty' => 'required|integer|min:1|max:'.self::MAX_QTY,
            'copies' => 'required|integer|min:1|max:'.self::MAX_COPIES,
        ];
    }
}
