<?php

namespace App\Http\Controllers;

use App\Models\AdsCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdsCategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = AdsCategory::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('ads.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function create()
    {
        return view('ads.categories.create', [
            'category' => new AdsCategory(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCategory($request);

        AdsCategory::create($data);

        return redirect()->route('ads-categories.index')->with('status', 'Kategori iklan ditambahkan.');
    }

    public function edit(AdsCategory $ads_category)
    {
        return view('ads.categories.edit', [
            'category' => $ads_category,
        ]);
    }

    public function update(Request $request, AdsCategory $ads_category): RedirectResponse
    {
        $data = $this->validateCategory($request, $ads_category);

        $ads_category->update($data);

        return redirect()->route('ads-categories.index')->with('status', 'Kategori iklan diperbarui.');
    }

    public function destroy(AdsCategory $ads_category): RedirectResponse
    {
        $ads_category->delete();

        return redirect()->route('ads-categories.index')->with('status', 'Kategori iklan dihapus.');
    }

    protected function validateCategory(Request $request, ?AdsCategory $category = null): array
    {
        $category ??= new AdsCategory();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', Rule::unique('ads_categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string'],
        ]);

        $data['slug'] = Str::slug($data['slug'] ?: $data['name']);

        return $data;
    }
}
