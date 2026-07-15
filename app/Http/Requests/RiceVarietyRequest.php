<?php

namespace App\Http\Requests;

use App\Models\RiceVariety;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RiceVarietyRequest extends FormRequest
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
                Rule::unique('rice_varieties', 'name')->ignore($this->route('riceVariety')),
            ],
            'category' => ['required', Rule::in([
                RiceVariety::CATEGORY_PALAY,
                RiceVariety::CATEGORY_MILLED_RICE,
            ])],
            'maturity_days' => [
                'nullable',
                'integer',
                'min:60',
                'max:180',
                'required_if:category,'.RiceVariety::CATEGORY_PALAY,
                'prohibited_unless:category,'.RiceVariety::CATEGORY_PALAY,
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $variety = $this->route('riceVariety');

            if ($variety instanceof RiceVariety
                && $variety->priceRecords()->exists()
                && $variety->category !== $this->input('category')) {
                $validator->errors()->add('category', 'Category cannot change after price observations exist. Create a new rice item instead.');
            }
        });
    }
}
