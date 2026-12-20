<?php

namespace App\Http\Requests;

use App\Models\Enums\SimType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->user()->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'bio' => ['nullable', 'string', 'max:280'],
            'country' => ['nullable', 'string', 'max:60'],
            'simulator' => ['nullable', Rule::enum(SimType::class)],
            'discord_username' => ['nullable', 'string', 'max:255'],
            'msfs_username' => ['nullable', 'string', 'max:255'],
            'volanta_username' => ['nullable', 'string', 'max:255'],
            'profile_public' => ['boolean'],
            'allow_thirdparty_airport' => ['boolean'],
            'allow_thirdparty_hub' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.unique' => 'This email is already taken.'];
    }
}
