<?php

namespace App\Modules\AIGateway\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAIProviderKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['sometimes', 'required', 'string', 'max:60'],
            'api_key' => ['sometimes', 'nullable', 'string', 'max:2000', 'not_regex:/^•/u'],
            'priority' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'api_key.not_regex' => 'Masukkan API key asli, bukan nilai yang sudah disamarkan.',
        ];
    }
}
