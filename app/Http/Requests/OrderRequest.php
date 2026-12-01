<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'customer_last_name' => ['required', 'string', 'max:80'],
            'customer_first_name' => ['required', 'string', 'max:80'],
            'customer_middle_name' => ['nullable', 'string', 'max:80'],
            'order_date' => ['required', 'date'],
            'status' => ['required', Rule::in(Order::STATUSES)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.stock_item_id' => ['required', 'integer', 'exists:stock_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Добавьте хотя бы одну товарную позицию в заказ.',
            'items.min' => 'Добавьте хотя бы одну товарную позицию в заказ.',
            'items.*.stock_item_id.required' => 'Выберите товар и размер для каждой позиции.',
            'items.*.quantity.min' => 'Количество должно быть не меньше единицы.',
            'order_date.required' => 'Укажите дату заказа.',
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
