<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateAIRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'prompt' => ['nullable', 'string', 'required_without:messages'],
            'messages' => ['nullable', 'array', 'min:1', 'required_without:prompt'],
            'messages.*.role' => ['required_with:messages', 'in:system,user,assistant'],
            'messages.*.content' => ['required_with:messages', 'string'],
            'task_type' => ['nullable', 'string', 'in:general,summary,classification,tagging,coding,architecture,analysis'],
            'priority' => ['nullable', 'string', 'in:low,normal,high'],
            'model' => ['nullable', 'string', 'max:120'],
            'temperature' => ['nullable', 'numeric', 'between:0,2'],
            'max_tokens' => ['nullable', 'integer', 'min:1', 'max:8192'],
        ];
    }

    public function normalizedMessages(): array
    {
        return $this->validated('messages') ?? [
            ['role' => 'user', 'content' => $this->validated('prompt')],
        ];
    }
}