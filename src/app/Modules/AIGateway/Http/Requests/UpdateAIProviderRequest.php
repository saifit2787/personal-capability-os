<?php

namespace App\Modules\AIGateway\Http\Requests;

use App\Modules\AIGateway\Models\AIProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAIProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => strtolower(trim($this->input('name')))]);
        }
    }

    public function rules(): array
    {
        $provider = $this->route('provider');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9][a-z0-9_-]*$/',
                Rule::unique('ai_providers', 'name')->ignore($provider instanceof AIProvider ? $provider->id : null),
            ],
            'driver' => ['sometimes', 'required', 'string', Rule::in(AIProvider::DRIVERS)],
            'base_url' => ['sometimes', 'nullable', 'string', 'max:255', 'url:http,https'],
            'timeout' => ['sometimes', 'required', 'integer', 'min:1', 'max:1200'],
            'priority' => ['sometimes', 'required', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Nama provider hanya boleh huruf kecil, angka, garis bawah (_), dan tanda hubung (-).',
            'driver.in' => 'Driver harus openai_compatible atau gemini.',
        ];
    }
}
