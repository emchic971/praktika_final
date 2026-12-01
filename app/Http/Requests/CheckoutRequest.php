<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_last_name' => ['required', 'string', 'max:80'],
            'customer_first_name' => ['required', 'string', 'max:80'],
            'customer_middle_name' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_last_name.required' => 'Укажите фамилию получателя.',
            'customer_first_name.required' => 'Укажите имя получателя.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_last_name' => trim((string) $this->input('customer_last_name')),
            'customer_first_name' => trim((string) $this->input('customer_first_name')),
            'customer_middle_name' => trim((string) $this->input('customer_middle_name')),
        ]);
    }
}
