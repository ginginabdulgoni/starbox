<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdsItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdsItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'source_id' => ['nullable', 'integer', 'exists:ads_sources,id'],
            'source' => ['nullable', 'string', 'max:50'], // code: shopee/tiktok/lazada
            'category' => ['nullable', 'string', 'max:200'], // slug
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = $validated['per_page'] ?? 20;

        $query = AdsItem::with([
            'source:id,name,code',
            'categories:id,name,slug',
            'images:id,ads_item_id,url,type',
        ]);

        if (! empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('shop_name', 'like', "%{$search}%")
                    ->orWhere('keywords', 'like', "%{$search}%");
            });
        }

        if (! empty($validated['source_id'])) {
            $query->where('source_id', $validated['source_id']);
        }

        if (! empty($validated['source'])) {
            $query->whereHas('source', function ($sub) use ($validated) {
                $sub->where('code', $validated['source']);
            });
        }

        if (! empty($validated['category'])) {
            $query->whereHas('categories', function ($sub) use ($validated) {
                $sub->where('slug', $validated['category']);
            });
        }

        $items = $query
            ->inRandomOrder()
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'last_page' => $items->lastPage(),
            ],
            'links' => [
                'next' => $items->nextPageUrl(),
                'prev' => $items->previousPageUrl(),
            ],
        ]);
    }
}
