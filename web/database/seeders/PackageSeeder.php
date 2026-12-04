<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Free',
                'description' => 'Cocok untuk mulai mencoba Starbox.',
                'price' => 0,
                'price_display' => '💰 Gratis',
                'billing_cycle' => 'monthly',
                'device_limit' => 2,
                'billing_interval' => 1,
                'is_unlimited' => false,
                'allows_private_service' => false,
                'allows_android_emulator' => false,
                'allows_ios_simulator' => false,
            ],
            [
                'name' => 'Starter',
                'description' => 'Starter plan untuk kebutuhan harian.',
                'price' => 10000,
                'price_display' => '💰 Rp10.000',
                'billing_cycle' => 'monthly',
                'device_limit' => 3,
                'billing_interval' => 1,
                'is_unlimited' => false,
                'allows_private_service' => false,
                'allows_android_emulator' => false,
                'allows_ios_simulator' => false,
            ],
            [
                'name' => 'Pro',
                'description' => 'Paket profesional dengan kapasitas lebih besar.',
                'price' => 25000,
                'price_display' => '💰 Rp25.000',
                'billing_cycle' => 'monthly',
                'device_limit' => 6,
                'billing_interval' => 1,
                'is_unlimited' => false,
                'allows_private_service' => false,
                'allows_android_emulator' => true,
                'allows_ios_simulator' => false,
            ],
            [
                'name' => 'Business',
                'description' => 'Untuk bisnis yang membutuhkan fleet lebih banyak.',
                'price' => 50000,
                'price_display' => '💰 Rp50.000',
                'billing_cycle' => 'monthly',
                'device_limit' => 12,
                'billing_interval' => 1,
                'is_unlimited' => false,
                'allows_private_service' => true,
                'allows_android_emulator' => true,
                'allows_ios_simulator' => true,
            ],
            [
                'name' => 'Premium',
                'description' => 'Paket premium dengan dukungan prioritas.',
                'price' => 100000,
                'price_display' => '💰 Rp100.000',
                'billing_cycle' => 'monthly',
                'device_limit' => 24,
                'billing_interval' => 1,
                'is_unlimited' => false,
                'allows_private_service' => true,
            ],
            [
                'name' => 'Enterprise',
                'description' => 'Solusi enterprise dengan device tak terbatas.',
                'price' => 250000,
                'price_display' => '💰 Rp250.000',
                'billing_cycle' => 'monthly',
                'device_limit' => null,
                'billing_interval' => 1,
                'is_unlimited' => true,
                'allows_private_service' => true,
            ],
        ];

        foreach ($packages as $packageData) {
            Package::updateOrCreate(
                ['slug' => Str::slug($packageData['name'])],
                [
                    'name' => $packageData['name'],
                    'description' => $packageData['description'],
                    'price' => $packageData['price'],
                    'price_display' => $packageData['price_display'],
                    'billing_cycle' => $packageData['billing_cycle'],
                    'billing_interval' => $packageData['billing_interval'],
                    'device_limit' => $packageData['device_limit'] ?? null,
                    'is_device_limit_unlimited' => $packageData['is_unlimited'] ?? false,
                    'allows_private_service' => $packageData['allows_private_service'] ?? false,
                    'is_active' => true,
                    'allows_android_emulator' => $packageData['allows_android_emulator'] ?? false,
                    'allows_ios_simulator' => $packageData['allows_ios_simulator'] ?? false,
                ]
            );
        }
    }
}
