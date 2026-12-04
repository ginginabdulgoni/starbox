<?php

namespace App\Http\Controllers;

use App\Models\AdsSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdsSourceController extends Controller
{
    public function index(Request $request)
    {
        $sources = AdsSource::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('ads.sources.index', [
            'sources' => $sources,
        ]);
    }

    public function create()
    {
        return view('ads.sources.create', [
            'source' => new AdsSource(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateSource($request);

        AdsSource::create($data);

        return redirect()->route('ads-sources.index')->with('status', 'Sumber iklan berhasil ditambahkan.');
    }

    public function edit(AdsSource $ads_source)
    {
        return view('ads.sources.edit', [
            'source' => $ads_source,
        ]);
    }

    public function update(Request $request, AdsSource $ads_source): RedirectResponse
    {
        $data = $this->validateSource($request, $ads_source);

        $ads_source->update($data);

        return redirect()->route('ads-sources.index')->with('status', 'Sumber iklan diperbarui.');
    }

    public function destroy(AdsSource $ads_source): RedirectResponse
    {
        $ads_source->delete();

        return redirect()->route('ads-sources.index')->with('status', 'Sumber iklan dihapus.');
    }

    protected function validateSource(Request $request, ?AdsSource $source = null): array
    {
        $source ??= new AdsSource();

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', Rule::unique('ads_sources', 'code')->ignore($source->id)],
            'description' => ['nullable', 'string'],
        ]);
    }
}
