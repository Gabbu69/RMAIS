<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RiceVarietyRequest;
use App\Models\RiceVariety;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RiceVarietyController extends Controller
{
    public function index(): View
    {
        return view('admin.varieties.index', [
            'title' => 'Rice Varieties',
            'location' => "M'lang, North Cotabato",
            'varieties' => RiceVariety::query()->withCount('priceRecords')->orderBy('category')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.varieties.form', $this->formData(new RiceVariety([
            'category' => RiceVariety::CATEGORY_PALAY,
            'is_active' => true,
        ])));
    }

    public function store(RiceVarietyRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['slug'] = $this->uniqueSlug($validated['name']);
        RiceVariety::create($validated);

        return redirect()->route('admin.varieties.index')->with('status', 'Rice variety added.');
    }

    public function edit(RiceVariety $riceVariety): View
    {
        return view('admin.varieties.form', $this->formData($riceVariety));
    }

    public function update(RiceVarietyRequest $request, RiceVariety $riceVariety): RedirectResponse
    {
        $validated = $request->validated();
        $validated['slug'] = $this->uniqueSlug($validated['name'], $riceVariety);
        $riceVariety->update($validated);

        return redirect()->route('admin.varieties.index')->with('status', 'Rice variety updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(RiceVariety $riceVariety): array
    {
        return [
            'title' => $riceVariety->exists ? 'Edit Rice Variety' : 'Add Rice Variety',
            'location' => "M'lang, North Cotabato",
            'riceVariety' => $riceVariety,
            'hasObservations' => $riceVariety->exists && $riceVariety->priceRecords()->exists(),
            'categories' => [
                RiceVariety::CATEGORY_PALAY => 'Palay',
                RiceVariety::CATEGORY_MILLED_RICE => 'Milled Rice',
            ],
        ];
    }

    private function uniqueSlug(string $name, ?RiceVariety $ignore = null): string
    {
        $base = Str::slug($name) ?: 'rice-variety';
        $slug = $base;
        $suffix = 2;

        while (RiceVariety::query()
            ->where('slug', $slug)
            ->when($ignore, fn ($query) => $query->where('id', '!=', $ignore->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
