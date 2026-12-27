<?php

namespace App\Modules\AIGateway\Http\Requests;

use App\Modules\AIGateway\Models\AIModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAIModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('model_key'))) {
            $this->merge(['model_key' => trim($this->input('model_key'))]);
        }
    }

    public function rules(): array
    {
        $model = $this->route('model');
        $modelId = $model instanceof AIModel ? $model->id : null;
        $providerId = $model instanceof AIModel ? $model->provider_id : null;

        return [
            'model_key' => [
                'sometimes',
                'required',
                'string',
                'max:120',
                Rule::unique('ai_models', 'model_key')
                    ->where(fn ($q) => $q->where('provider_id', $providerId))
                    ->ignore($modelId),
            ],
            'capability_tier' => ['sometimes', 'required', 'string', Rule::in(['lightweight', 'standard', 'coding', 'reasoning'])],
            'input_cost' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.999999'],
            'output_cost' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.999999'],
            'is_free' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
