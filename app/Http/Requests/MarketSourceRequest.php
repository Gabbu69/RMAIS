<?php

namespace App\Http\Requests;

use App\Models\MarketSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
}
