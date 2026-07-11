<?php

namespace App\Http\Requests;

use App\Models\MarketSource;
use App\Models\PriceRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'reference_number' => ['nullable', 'required_if:collection_method,official_bulletin', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $source = MarketSource::find($this->integer('market_source_id'));
            $method = (string) $this->input('collection_method');

            if ($source !== null && $method === 'official_bulletin' && $source->source_type !== 'government') {
                $validator->errors()->add('collection_method', 'Official bulletin collection must use a government source.');
            }

            if ($source?->source_type === 'government' && $method !== 'official_bulletin') {
                $validator->errors()->add('collection_method', 'Government sources must be recorded as an official bulletin.');
            }

            $record = $this->route('priceRecord');
            $recentPrices = PriceRecord::query()
                ->published()
                ->where('rice_variety_id', $this->integer('rice_variety_id'))
                ->whereDate('recorded_on', '>=', now()->subDays(30))
                ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                ->pluck('price_per_kg')
                ->map(fn ($price) => (float) $price);

            $median = (float) ($recentPrices->median() ?? 0);
            $price = (float) $this->input('price_per_kg');

            if ($median > 0 && abs($price - $median) / $median > 0.35 && blank($this->input('notes'))) {
                $validator->errors()->add(
                    'notes',
                    'This price differs by more than 35% from the recent median. Add a verification note before saving it.'
                );
            }
        });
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
            'reference_number.required_if' => 'A bulletin or document reference is required for official bulletin entries.',
        ];
    }
}
