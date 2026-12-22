<?php

namespace App\Http\Requests\Api\Vendor;

use App\Http\Requests\Api\BaseApiRequest;

class AddToInventoryRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'stock' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'is_available' => ['nullable', 'boolean'],
            'amount' => ['required_without:pricing_matrix', 'nullable', 'numeric', 'min:0.01', 'max:9999999.99'],
            'mrp' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'min_order_qty' => ['nullable', 'numeric', 'min:0.01', 'max:999999.99'],
            'notes' => ['nullable', 'string', 'max:255'],
            'pricing_matrix' => ['nullable', 'array'],
            'pricing_matrix.*.product_uom_price_id' => ['nullable', 'integer', 'exists:product_uom_prices,id'],
            'pricing_matrix.*.uom_id' => ['required_with:pricing_matrix', 'integer', 'exists:units_of_measure,id'],
            'pricing_matrix.*.variant_label' => ['nullable', 'string', 'max:120'],
            'pricing_matrix.*.conversion_factor' => ['nullable', 'numeric', 'min:0.0001'],
            'pricing_matrix.*.selling_price' => ['required_with:pricing_matrix', 'numeric', 'min:0.01'],
            'pricing_matrix.*.mrp' => ['nullable', 'numeric', 'min:0'],
            'pricing_matrix.*.stock' => ['nullable', 'numeric', 'min:0'],
            'pricing_matrix.*.bulk_discount_price' => ['nullable', 'numeric', 'min:0'],
            'pricing_matrix.*.bulk_min_qty' => ['nullable', 'numeric', 'min:0.01'],
            'pricing_matrix.*.allow_loose_sale' => ['nullable', 'boolean'],
            'pricing_matrix.*.min_order_qty' => ['nullable', 'numeric', 'min:0.01'],
            'pricing_matrix.*.step_qty' => ['nullable', 'numeric', 'min:0.01'],
            'pricing_matrix.*.pack_contain_qty' => ['nullable', 'numeric', 'min:0.01'],
            'pricing_matrix.*.is_default_selling_unit' => ['nullable', 'boolean'],
            'pricing_matrix.*.is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Please select a product to add.',
            'product_id.exists' => 'The selected product does not exist in master catalog.',
            'stock.required' => 'Initial stock quantity is required.',
            'stock.min' => 'Stock quantity cannot be negative.',
            'amount.required' => 'Selling amount / price is required.',
            'amount.min' => 'Selling amount must be at least 0.01.',
        ];
    }
}
