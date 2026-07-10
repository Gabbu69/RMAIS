<?php

namespace App\Http\Requests;

use App\Models\PriceRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PriceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'super_admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $record = $this->route('priceRecord');

        return [
            'rice_variety_id' => ['required', 'integer', Rule::exists('rice_varieties', 'id')->where('is_active', true)],
            'market_source_id' => ['required', 'integer', Rule::exists('market_sources', 'id')->where('is_active', true)],
            'price_per_kg' => ['required', 'numeric', 'min:1', 'max:500', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'recorded_on' => [
                'required',
                'date',
                'before_or_equal:today',
                Rule::unique('price_records', 'recorded_on')
                    ->where(fn ($query) => $query
                        ->where('rice_variety_id', $this->integer('rice_variety_id'))
                        ->where('market_source_id', $this->integer('market_source_id'))
                        ->whereNull('voided_at'))
                    ->ignore($record),
            ],
            'collection_method' => ['required', Rule::in(array_keys(PriceRecord::COLLECTION_METHODS))],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recorded_on.unique' => 'A non-voided price for this variety, source, and date already exists.',
            'recorded_on.before_or_equal' => 'The collection date cannot be in the future.',
            'price_per_kg.regex' => 'Enter a price with no more than two decimal places.',
        ];
    }
}
