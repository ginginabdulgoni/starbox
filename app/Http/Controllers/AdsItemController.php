<?php

namespace App\Http\Controllers;

use App\Models\AdsCategory;
use App\Models\AdsImage;
use App\Models\AdsItem;
use App\Models\AdsSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class AdsItemController extends Controller
{
    public function index(Request $request)
    {
        $items = AdsItem::with(['source', 'categories'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('shop_name', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('source_id'), function ($query) use ($request) {
                $query->where('source_id', $request->integer('source_id'));
            })
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $sources = AdsSource::orderBy('name')->get();

        return view('ads.items.index', [
            'items' => $items,
            'sources' => $sources,
        ]);
    }

    public function create()
    {
        return view('ads.items.create', [
            'item' => new AdsItem(['include_shortlink' => false]),
            'sources' => AdsSource::orderBy('name')->get(),
            'categories' => AdsCategory::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateItem($request);

        $item = AdsItem::create($data);

        $this->syncCategories($item, $request->input('category_ids', []));
        $this->syncImages($item, $request->input('additional_images'));

        return redirect()->route('ads-items.index')->with('status', 'Item iklan berhasil ditambahkan.');
    }

    public function edit(AdsItem $ads_item)
    {
        return view('ads.items.edit', [
            'item' => $ads_item->load(['categories', 'images']),
            'sources' => AdsSource::orderBy('name')->get(),
            'categories' => AdsCategory::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, AdsItem $ads_item): RedirectResponse
    {
        $data = $this->validateItem($request, $ads_item);

        $ads_item->update($data);

        $this->syncCategories($ads_item, $request->input('category_ids', []));
        $this->syncImages($ads_item, $request->input('additional_images'));

        return redirect()->route('ads-items.index')->with('status', 'Item iklan diperbarui.');
    }

    public function destroy(AdsItem $ads_item): RedirectResponse
    {
        $ads_item->delete();

        return redirect()->route('ads-items.index')->with('status', 'Item iklan dihapus.');
    }

    protected function validateItem(Request $request, ?AdsItem $item = null): array
    {
        $item ??= new AdsItem();

        $data = $request->validate([
            'source_id' => ['required', 'exists:ads_sources,id'],
            'index_no' => ['required', 'integer', 'min:0'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'original_price' => ['nullable', 'integer', 'min:0'],
            'discount_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'product_url' => ['required', 'url'],
            'short_url' => ['nullable', 'url'],
            'image' => ['required', 'string'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'sold_count' => ['nullable', 'integer', 'min:0'],
            'shop_name' => ['nullable', 'string', 'max:255'],
            'shop_type' => ['nullable', 'string', 'max:100'],
            'affiliate_program' => ['nullable', 'string', 'max:150'],
            'keywords' => ['nullable', 'string'],
            'sort_by' => ['nullable', 'string'],
            'filters' => ['nullable', 'string'],
            'include_shortlink' => ['nullable', 'boolean'],
            'raw_json' => ['nullable', 'string'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['exists:ads_categories,id'],
            'additional_images' => ['nullable', 'string'],
        ]);

        $data['original_price'] = $data['original_price'] ?? $data['price'];
        $data['keywords'] = $this->splitToArray($data['keywords'] ?? null);
        $data['sort_by'] = $this->splitToArray($data['sort_by'] ?? null);
        $data['filters'] = $this->decodeFilters($data['filters'] ?? null);
        $data['include_shortlink'] = $request->boolean('include_shortlink');

        return Arr::except($data, ['category_ids', 'additional_images']);
    }

    protected function splitToArray(?string $input): ?array
    {
        if (blank($input)) {
            return null;
        }

        $items = preg_split('/[\r\n,]+/', $input);

        $items = array_values(array_filter(array_map('trim', $items), static fn ($value) => $value !== ''));

        return $items ?: null;
    }

    protected function decodeFilters(?string $filters): ?array
    {
        if (blank($filters)) {
            return null;
        }

        $decoded = json_decode($filters, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw ValidationException::withMessages([
                'filters' => 'Filters harus berupa JSON yang valid.',
            ]);
        }

        return $decoded;
    }

    protected function syncCategories(AdsItem $item, array $categoryIds): void
    {
        $item->categories()->sync($categoryIds);
    }

    protected function syncImages(AdsItem $item, ?string $galleryInput): void
    {
        $gallery = $this->splitToArray($galleryInput) ?? [];

        AdsImage::updateOrCreate(
            ['ads_item_id' => $item->id, 'type' => 'main'],
            ['url' => $item->image]
        );

        $item->images()->where('type', 'gallery')->delete();

        foreach ($gallery as $url) {
            $item->images()->create([
                'url' => $url,
                'type' => 'gallery',
            ]);
        }
    }
}
