<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Service::query();

        if (! $request->boolean('include_inactive')) {
            $query->active();
        }

        $category = $request->string('category')->trim()->value();
        if ($category !== '') {
            $query->where('category', $category);
        }

        $search = $request->string('search')->trim()->value();
        if ($search !== '') {
            $query->where(function ($inner) use ($search) {
                $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $services = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get([
                'id',
                'slug',
                'name',
                'category',
                'url',
                'icon_path',
                'description',
                'is_active',
                'sort_order',
                'meta',
                'created_at',
                'updated_at',
            ]);

        return response()->json([
            'data' => $services,
        ]);
    }
}
