<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'slug' => 'wa',
                'name' => 'WhatsApp',
                'category' => 'Komunikasi & Sosial',
                'url' => 'https://web.whatsapp.com',
                'icon_path' => 'services/wa-icon.png',
                'description' => 'Panel WhatsApp Web untuk otomasi percakapan dan broadcasting.',
                'sort_order' => 10,
                'meta' => ['platforms' => ['web'], 'tags' => ['chat', 'automation']],
            ],
            [
                'slug' => 'telegram',
                'name' => 'Telegram',
                'category' => 'Komunikasi & Sosial',
                'url' => 'https://web.telegram.org/k/',
                'icon_path' => 'services/telegram-icon.webp',
                'description' => 'Kendalikan bot dan channel Telegram langsung dari StarBox.',
                'sort_order' => 20,
                'meta' => ['platforms' => ['web'], 'tags' => ['chat', 'bot']],
            ],
            [
                'slug' => 'discord',
                'name' => 'Discord',
                'category' => 'Komunitas',
                'url' => 'https://discord.com/app',
                'icon_path' => 'services/discord-icon.png',
                'description' => 'Koordinasi tim dan dukungan komunitas melalui Discord.',
                'sort_order' => 30,
                'meta' => ['platforms' => ['web'], 'tags' => ['community']],
            ],
            [
                'slug' => 'shopee',
                'name' => 'Shopee Seller',
                'category' => 'Marketplace',
                'url' => 'https://seller.shopee.co.id/',
                'icon_path' => 'services/shopee.png',
                'description' => 'Pantau order dan chat pelanggan Shopee dari satu dashboard.',
                'sort_order' => 40,
                'meta' => ['platforms' => ['web'], 'tags' => ['ecommerce']],
            ],
            [
                'slug' => 'tiktok-shop',
                'name' => 'TikTok Shop',
                'category' => 'Marketplace',
                'url' => 'https://seller-id.tiktokglobalshop.com/',
                'icon_path' => 'services/tiktok.png',
                'description' => 'Kelola live shopping & campaign TikTok Shop.',
                'sort_order' => 50,
                'meta' => ['platforms' => ['web'], 'tags' => ['live', 'ecommerce']],
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['slug' => $service['slug']],
                $service
            );
        }
    }
}
