<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPackage = Package::query()->where('is_active', true)->orderBy('price')->first();
        $assignment = $this->packageAssignment($defaultPackage);

        User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'phone_code' => '+62',
            'phone' => '81200000000',
            'password' => Hash::make('password'),
            'role' => 'admin',
            ...$assignment,
        ]);

        User::factory()->count(5)->create($assignment);
    }

    private function packageAssignment(?Package $package): array
    {
        if (! $package) {
            return ['package_id' => null, 'package_expires_at' => null];
        }

        $interval = max(1, $package->billing_interval ?? 1);
        $expiresAt = $package->price > 0
            ? now()->addMonths($interval)
            : now()->addYears(1);

        return [
            'package_id' => $package->id,
            'package_expires_at' => $expiresAt,
        ];
    }
}
