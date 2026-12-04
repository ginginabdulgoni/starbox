<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\RemoxConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class RemoxController extends Controller
{
    public function index(Request $request): View
    {
        $connections = RemoxConnection::where('user_id', $request->user()->id)
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->string('q')->trim()->value();
                $query->where(function ($inner) use ($q) {
                    $inner->where('name',     'like', "%{$q}%")
                          ->orWhere('host',   'like', "%{$q}%")
                          ->orWhere('group',  'like', "%{$q}%")
                          ->orWhere('type',   'like', "%{$q}%")
                          ->orWhere('username', 'like', "%{$q}%");
                });
            })
            ->orderBy('group')
            ->orderBy('name')
            ->get();

        $groups = $connections->pluck('group')->filter()->unique()->sort()->values();

        // StarBox machines milik user (yang sudah pernah report dan punya remote_client_id)
        $starboxMachines = Device::where('user_id', $request->user()->id)
            ->whereNotNull('remote_client_id')
            ->select('id', 'hostname', 'remote_client_id', 'ip_addresses', 'reported_at')
            ->orderByDesc('reported_at')
            ->get();

        return view('remox.index', compact('connections', 'groups', 'starboxMachines'));
    }

    public function terminal(Request $request, RemoxConnection $remoxConnection): View
    {
        abort_if($remoxConnection->user_id !== $request->user()->id, 403);
        abort_if($remoxConnection->type === 'rdp', 422, 'RDP tidak didukung via web terminal.');

        $via            = $request->query('via', 'public');
        $targetClientId = $request->query('client_id');

        return view('remox.terminal', [
            'conn'           => $remoxConnection,
            'via'            => $via,
            'targetClientId' => $targetClientId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'type'        => 'required|in:ssh,rdp,telnet',
            'host'        => 'required|string|max:255',
            'port'        => 'required|integer|min:1|max:65535',
            'username'    => 'nullable|string|max:100',
            'password'    => 'nullable|string|max:500',
            'private_key' => 'nullable|string',
            'group'       => 'nullable|string|max:100',
        ]);

        RemoxConnection::create([
            'user_id'     => $request->user()->id,
            'uuid'        => \Illuminate\Support\Str::uuid(),
            'name'        => $data['name'],
            'type'        => $data['type'],
            'host'        => $data['host'],
            'port'        => (int) $data['port'],
            'username'    => $data['username'] ?? null,
            'password'    => isset($data['password']) && $data['password'] !== ''
                                ? encrypt($data['password']) : null,
            'private_key' => isset($data['private_key']) && $data['private_key'] !== ''
                                ? encrypt($data['private_key']) : null,
            'group'       => $data['group'] ?? null,
        ]);

        return back()->with('success', 'Koneksi berhasil ditambahkan.');
    }

    public function update(Request $request, RemoxConnection $remoxConnection): RedirectResponse
    {
        abort_if($remoxConnection->user_id !== $request->user()->id, 403);

        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'type'        => 'required|in:ssh,rdp,telnet',
            'host'        => 'required|string|max:255',
            'port'        => 'required|integer|min:1|max:65535',
            'username'    => 'nullable|string|max:100',
            'password'    => 'nullable|string|max:500',
            'private_key' => 'nullable|string',
            'group'       => 'nullable|string|max:100',
        ]);

        $remoxConnection->update([
            'name'        => $data['name'],
            'type'        => $data['type'],
            'host'        => $data['host'],
            'port'        => (int) $data['port'],
            'username'    => $data['username'] ?? null,
            'password'    => isset($data['password']) && $data['password'] !== ''
                                ? encrypt($data['password'])
                                : $remoxConnection->password, // keep existing if blank
            'private_key' => isset($data['private_key']) && $data['private_key'] !== ''
                                ? encrypt($data['private_key'])
                                : $remoxConnection->private_key,
            'group'       => $data['group'] ?? null,
        ]);

        return back()->with('success', 'Koneksi berhasil diperbarui.');
    }

    public function destroy(Request $request, RemoxConnection $remoxConnection): RedirectResponse
    {
        abort_if($remoxConnection->user_id !== $request->user()->id, 403);
        $remoxConnection->delete();

        return back()->with('success', 'Koneksi berhasil dihapus.');
    }
}
