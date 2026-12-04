<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionController extends Controller
{
    public function subscribe(Request $request, Package $package)
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if (! $package->is_active) {
            return back()->withErrors(['package' => 'Paket tidak aktif.']);
        }

        $user->wallet()->firstOrCreate([]);

        DB::transaction(function () use ($user, $package) {
            $wallet = $user->wallet()->lockForUpdate()->first();

            if (! $wallet) {
                throw ValidationException::withMessages(['wallet' => 'Dompet tidak ditemukan.']);
            }

            if ($package->price > 0 && $wallet->balance < $package->price) {
                throw ValidationException::withMessages(['wallet' => 'Saldo dompet tidak mencukupi untuk memesan paket ini.']);
            }

            if ($package->price > 0) {
                $wallet->forceFill([
                    'balance' => $wallet->balance - $package->price,
                ])->save();

                $wallet->histories()->create([
                    'user_id' => $user->id,
                    'type' => 'deduct',
                    'amount' => $package->price,
                    'description' => 'Order paket '.$package->name,
                    'remark' => 'Pembelian paket menggunakan saldo dompet',
                    'executed_by_id' => $user->id,
                ]);
            }

            $interval = max(1, $package->billing_interval ?? 1);

            $user->forceFill([
                'package_id' => $package->id,
                'package_expires_at' => now()->addMonths($interval),
            ])->save();
        });

        return redirect()
            ->route('packages.show', $package)
            ->with('status', 'Paket berhasil diaktifkan menggunakan saldo dompet.');
    }

    public function renew(Request $request, Package $package)
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if ($user->package_id !== $package->id) {
            return back()->withErrors(['package' => 'Anda hanya bisa memperpanjang paket yang sedang aktif.']);
        }

        if (! $package->is_active) {
            return back()->withErrors(['package' => 'Paket tidak aktif.']);
        }

        if (($package->price ?? 0) <= 0) {
            $expiresAt = $user->package_expires_at;
            $canRenewFreePackage = ! $expiresAt
                || $expiresAt->isPast()
                || $expiresAt->lte(now()->addDays(2));

            if (! $canRenewFreePackage) {
                return back()
                    ->withErrors(['package' => 'Paket gratis hanya bisa diperpanjang maksimal 2 hari sebelum masa aktif berakhir.'])
                    ->withInput();
            }
        }

        $user->wallet()->firstOrCreate([]);

        DB::transaction(function () use ($user, $package) {
            $wallet = $user->wallet()->lockForUpdate()->first();

            if (! $wallet) {
                throw ValidationException::withMessages(['wallet' => 'Dompet tidak ditemukan.']);
            }

            if ($package->price > 0 && $wallet->balance < $package->price) {
                throw ValidationException::withMessages(['wallet' => 'Saldo dompet tidak mencukupi untuk memperpanjang paket ini.']);
            }

            if ($package->price > 0) {
                $wallet->forceFill([
                    'balance' => $wallet->balance - $package->price,
                ])->save();

                $wallet->histories()->create([
                    'user_id' => $user->id,
                    'type' => 'deduct',
                    'amount' => $package->price,
                    'description' => 'Perpanjang paket '.$package->name,
                    'remark' => 'Perpanjangan paket menggunakan saldo dompet',
                    'executed_by_id' => $user->id,
                ]);
            }

            $interval = max(1, $package->billing_interval ?? 1);
            $currentExpiry = $user->package_expires_at;
            $baseDate = $currentExpiry && $currentExpiry->isFuture()
                ? $currentExpiry->copy()
                : now();

            $user->forceFill([
                'package_expires_at' => $baseDate->copy()->addMonths($interval),
            ])->save();
        });

        return redirect()
            ->route('packages.show', $package)
            ->with('status', 'Paket berhasil diperpanjang.');
    }
}
