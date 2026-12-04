<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RemoxConnection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RemoxConnectionController extends Controller
{
    /**
     * GET /api/remox/connections
     * List all connections for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $connections = RemoxConnection::where('user_id', $request->user()->id)
            ->orderBy('group')
            ->orderBy('name')
            ->get();

        $limit = $this->remoxLimit($request->user());

        return response()->json([
            'connections' => $this->formatMany($connections),
            'limit'       => $limit,
            'count'       => $connections->count(),
        ]);
    }

    /**
     * POST /api/remox/connections/sync
     *
     * Rules:
     * - Local app is always unlimited (sync is the only enforced boundary).
     * - The package's `limit_remox_connections` caps how many the server will store.
     * - When the incoming list exceeds the limit, we keep the FIRST N by the
     *   order the client sent them (client should sort by priority / name).
     * - Connections already on the server but not in the incoming list are kept
     *   (they come from other PCs with the same account).
     * - After upsert, if total on server exceeds limit we trim the OLDEST records
     *   (by created_at) so the server never stores more than the quota.
     */
    public function sync(Request $request): JsonResponse
    {
        $user  = $request->user();
        $limit = $this->remoxLimit($user);

        $incoming = $request->input('connections', []);

        // If limit applies, only accept the first $limit items from the client list.
        if ($limit !== null && count($incoming) > $limit) {
            $incoming = array_slice($incoming, 0, $limit);
        }

        foreach ($incoming as $conn) {
            $uuid = $conn['id'] ?? null;
            if (! $uuid) continue;

            // If limit already reached on server and this is a NEW connection, skip it.
            if ($limit !== null) {
                $currentCount = RemoxConnection::where('user_id', $user->id)->count();
                $exists       = RemoxConnection::where('user_id', $user->id)
                                    ->where('uuid', $uuid)->exists();
                if (! $exists && $currentCount >= $limit) {
                    continue; // quota full — skip new connections
                }
            }

            RemoxConnection::updateOrCreate(
                ['user_id' => $user->id, 'uuid' => $uuid],
                [
                    'name'        => $conn['name'] ?? 'Unnamed',
                    'type'        => $conn['type'] ?? 'ssh',
                    'host'        => $conn['host'] ?? '',
                    'port'        => (int) ($conn['port'] ?? 22),
                    'username'    => $conn['username'] ?? null,
                    'password'    => isset($conn['password']) && $conn['password'] !== ''
                                        ? encrypt($conn['password']) : null,
                    'private_key' => isset($conn['privateKey']) && $conn['privateKey'] !== ''
                                        ? encrypt($conn['privateKey']) : null,
                    'group'       => $conn['group'] ?? null,
                ]
            );
        }

        // Safety trim: if somehow count exceeds limit, delete oldest surplus records.
        if ($limit !== null) {
            $surplus = RemoxConnection::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->skip($limit)
                ->take(PHP_INT_MAX)
                ->pluck('id');

            if ($surplus->isNotEmpty()) {
                RemoxConnection::whereIn('id', $surplus)->delete();
            }
        }

        // Return all server connections so the client can merge / show quota info.
        $all = RemoxConnection::where('user_id', $user->id)
            ->orderBy('group')
            ->orderBy('name')
            ->get();

        $skipped = max(0, count($request->input('connections', [])) - $all->count());

        return response()->json([
            'connections' => $this->formatMany($all),
            'limit'       => $limit,
            'count'       => $all->count(),
            'skipped'     => $skipped, // how many local connections were NOT saved (over quota)
        ]);
    }

    /**
     * DELETE /api/remox/connections/{uuid}
     */
    public function destroy(Request $request, string $uuid): JsonResponse
    {
        RemoxConnection::where('user_id', $request->user()->id)
            ->where('uuid', $uuid)
            ->delete();

        return response()->json(['success' => true]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Returns the remox cloud connection limit for the user's active package,
     * or null if unlimited (no package, or package has no limit set).
     */
    private function remoxLimit($user): ?int
    {
        $limit = $user->package?->limit_remox_connections;
        return (is_int($limit) || (is_numeric($limit) && $limit !== null))
            ? (int) $limit
            : null;
    }

    private function formatMany($connections): array
    {
        return $connections->map(fn ($c) => $this->format($c))->values()->all();
    }

    private function format(RemoxConnection $c): array
    {
        return [
            'id'          => $c->uuid,
            'name'        => $c->name,
            'type'        => $c->type,
            'host'        => $c->host,
            'port'        => $c->port,
            'username'    => $c->username,
            'password'    => $c->password ? decrypt($c->password) : null,
            'privateKey'  => $c->private_key ? decrypt($c->private_key) : null,
            'group'       => $c->group,
            'created_at'  => $c->created_at?->toISOString(),
            'updated_at'  => $c->updated_at?->toISOString(),
        ];
    }
}
