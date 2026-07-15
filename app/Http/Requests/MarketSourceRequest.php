<?php

namespace App\Http\Requests;

use App\Models\MarketSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MarketSourceRequest extends FormRequest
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
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('market_sources', 'name')
                    ->where(fn ($query) => $query->where('barangay', (string) $this->string('barangay')))
                    ->ignore($this->route('marketSource')),
            ],
            'source_type' => ['required', Rule::in(array_keys(MarketSource::TYPES))],
            'barangay' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'is_active' => ['required', 'boolean'],
            'is_demo' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $source = $this->route('marketSource');

            if (! $source instanceof MarketSource || ! $source->priceRecords()->exists()) {
                return;
            }

            if ($source->source_type !== $this->input('source_type')) {
                $validator->errors()->add('source_type', 'Source type cannot change after price observations exist. Create a new source instead.');
            }

            if ($source->barangay !== $this->input('barangay')) {
                $validator->errors()->add('barangay', 'Barangay cannot change after price observations exist. Create a new source to preserve historical provenance.');
            }

            if ($source->is_demo !== $this->boolean('is_demo')) {
                $validator->errors()->add('is_demo', 'Demo/field provenance cannot change after price observations exist. Create a new source instead.');
            }
        });
    }
}
