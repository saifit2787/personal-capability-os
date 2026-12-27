<?php

namespace App\Modules\AIGateway\Http\Requests;

use App\Modules\AIGateway\Models\AIProviderKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TestAIProviderKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $key = $this->route('key');
        $providerId = $key instanceof AIProviderKey ? $key->provider_id : null;

        return [
            'model_id' => [
                'nullable',
                'integer',
                Rule::exists('ai_models', 'id')
                    ->where(fn ($query) => $query->where('provider_id', $providerId)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'model_id.integer' => 'Model ID harus berupa angka.',
            'model_id.exists' => 'Model tidak ditemukan pada provider key ini.',
        ];
    }
}
