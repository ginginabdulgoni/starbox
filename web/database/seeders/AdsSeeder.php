<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $sources = [
            ['name' => 'Shopee', 'code' => 'shopee', 'description' => 'Shopee Affiliate'],
            ['name' => 'TikTok', 'code' => 'tiktok', 'description' => 'TikTok Shop Affiliate'],
            ['name' => 'Lazada', 'code' => 'lazada', 'description' => 'Lazada Affiliate'],
            ['name' => 'Tokopedia', 'code' => 'tokopedia', 'description' => 'Tokopedia Affiliate'],
        ];

        foreach ($sources as $source) {
            DB::table('ads_sources')->updateOrInsert(
                ['code' => $source['code']],
                [
                    'name' => $source['name'],
                    'description' => $source['description'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        $shopeeId = DB::table('ads_sources')->where('code', 'shopee')->value('id');

        $categories = [
            'Trending Hari Ini',
            'Produk Termurah',
            'Shopee Mall Pilihan',
            'Untuk Kamu',
            'Produk Terlaris Mingguan',
            'TikTok Flash Sale',
        ];

        foreach ($categories as $name) {
            $slug = Str::slug($name);

            DB::table('ads_categories')->updateOrInsert(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        $categoryIds = DB::table('ads_categories')->pluck('id', 'slug')->toArray();

        $items = [
            [
                'index' => 0,
                'name' => 'Ando Official Sandal Jepit Hawaii Pria Dewasa - Hitam',
                'price' => 51987,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/3708675353?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/sg-11134201-23010-pu9cxjp0atmv8d.webp',
                'shortlink' => 'https://s.shopee.co.id/AA9W9BURpS',
            ],
            [
                'index' => 1,
                'name' => 'KIWI Paste SP Black 45ml - Perawatan Sepatu',
                'price' => 27309,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/2246538699?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134201-7r98p-lwpgn27et9uh51.webp',
                'shortlink' => 'https://s.shopee.co.id/9UtpLxwu2j',
            ],
            [
                'index' => 2,
                'name' => 'GOOP Shoe Cleaner Quick Clean Combo 6x Lebih Cepat - Pembersih Sabun Cuci Sepatu Canvas Suede kulit',
                'price' => 53980,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/5484567488?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-7rbk8-m8lpfdzslopq5f.webp',
                'shortlink' => 'https://s.shopee.co.id/2LQeonp47e',
            ],
            [
                'index' => 3,
                'name' => 'KIWI Liquid Shine & Protect Black 30ml',
                'price' => 20900,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/11826524047?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-7r98p-lwpfkd0xvine21.webp',
                'shortlink' => 'https://s.shopee.co.id/50RPzi5WBr',
            ],
            [
                'index' => 4,
                'name' => 'Octopus Parfum pengharum pewangi Penghilang Bau Sepatu & kaki | spray anti bau sepatu & bakteri',
                'price' => 58792,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/541827734?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-7r991-lvcyhc4xrnrb89.webp',
                'shortlink' => 'https://s.shopee.co.id/4LBjCUYFRn',
            ],
            [
                'index' => 5,
                'name' => 'KIWI Paste SP Black 17.5ml - Perawatan Sepatu',
                'price' => 12449,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/2246581580?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134201-7r98p-lwpgn1u3crr8a5.webp',
                'shortlink' => 'https://s.shopee.co.id/2Vk5185tud',
            ],
            [
                'index' => 6,
                'name' => 'SANDAK by BATA - Oracle "Rubber" Sandal Slide Karet Pria',
                'price' => 59998,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/5950887623?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-7rbk4-m67y455d0g7aa3.webp',
                'shortlink' => 'https://s.shopee.co.id/1VrXpIa2ND',
            ],
            [
                'index' => 7,
                'name' => 'KIWI Paste SP Black 100ml - Perawatan Sepatu',
                'price' => 49500,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/2246573663?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134201-7r992-lwpgn1s5h0fv04.webp',
                'shortlink' => 'https://s.shopee.co.id/6AdNNsi3FP',
            ],
            [
                'index' => 8,
                'name' => 'BATA - ENERGYZER "Genuine Leather Insole" Sandal Mules Kasual Pria',
                'price' => 189999,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/1661249627?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-81zto-metqcprkhoue37.webp',
                'shortlink' => 'https://s.shopee.co.id/7AVuZj5C0P',
            ],
            [
                'index' => 9,
                'name' => '[SneakerFest] NORTH STAR - ROVER HI-TOP "Anti Bacterial" Sepatu Sneakers Sekolah Kanvas Kasual Pria / Wanita',
                'price' => 189999,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/1636124569?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-7rasl-m4vq7gtrj8ye4a.webp',
                'shortlink' => 'https://s.shopee.co.id/Vz0dTzADg',
            ],
            [
                'index' => 10,
                'name' => '[Twin Pack] Bagus Anti Bau Sepatu 2 Packs (4 Pcs/Pack) - Menyerap & Menetralkan Bau Sepatu',
                'price' => 32299,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/2392562835?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-8224v-mh8rnvz2hqtr45.webp',
                'shortlink' => 'https://s.shopee.co.id/60JxBb4h19',
            ],
            [
                'index' => 11,
                'name' => 'Converse CHUCK 70 HI Unisex Sneakers - Black',
                'price' => 1299000,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/13567691691?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/sg-11134201-7req6-m2watl8qi7vrae.webp',
                'shortlink' => 'https://s.shopee.co.id/1BEhQind2p',
            ],
            [
                'index' => 12,
                'name' => 'BOYSCODE Sendal Selop Distro Pria Footwear Original Catur Checkerboard Hitam / Sendal Slip On / Sendal Slop / Sendal Slide',
                'price' => 55000,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/12711877084?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-7rask-m3gp4qwfg2l9da.webp',
                'shortlink' => 'https://s.shopee.co.id/3qFSbd3jnv',
            ],
            [
                'index' => 13,
                'name' => 'Ando Official Sandal Jepit Hawaii Pria Dewasa - Navi',
                'price' => 51987,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/5208589996?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/sg-11134201-23010-0qs7vdq0atmv33.webp',
                'shortlink' => 'https://s.shopee.co.id/3fw2PKUMGQ',
            ],
            [
                'index' => 14,
                'name' => 'BOYSCODE Sendal Selop Karet Pria Wanita Mid Logo Emboss Hitam Fullblack / Slop Pria / Slip On Pria / Slide Pria',
                'price' => 55000,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/17995904403?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-7r98r-ll648z9axdtd1a.webp',
                'shortlink' => 'https://s.shopee.co.id/1LY7d34BnB',
            ],
            [
                'index' => 15,
                'name' => 'Arsy Sport - Sandal Jepit Pria - Sendal Casual Dewasa FDL 01',
                'price' => 48999,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/1298506983?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-7r98p-lwypoicv0z1737.webp',
                'shortlink' => 'https://s.shopee.co.id/20noQHRV2P',
            ],
            [
                'index' => 16,
                'name' => 'Ando Official Sandal Jepit Hawaii Pria Dewasa - Merah',
                'price' => 51987,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/5008590221?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/sg-11134201-23010-vcv8kzb0atmv41.webp',
                'shortlink' => 'https://s.shopee.co.id/7V8kyOWp3o',
            ],
            [
                'index' => 17,
                'name' => 'Eral Vittori - Erstep 7002 Sepatu Pantofel Pria Kulit Formal Oxford',
                'price' => 259700,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/1844303478?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-7ra0n-mc3luyapbmlb87.webp',
                'shortlink' => 'https://s.shopee.co.id/4VV9Ot9KS9',
            ],
            [
                'index' => 18,
                'name' => 'STAND HORSE - Sepatu Safety Pria Boots Proyek Kulit Sapi Asli Ujung Besi 807 Non Slip 36-45 Unisex',
                'price' => 269999,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/3515733336?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-7ra0h-mcy8rugojpxzb4.webp',
                'shortlink' => 'https://s.shopee.co.id/9UtpM5GUDP',
            ],
            [
                'index' => 19,
                'name' => 'BATA - ENERGYZER "Genuine Leather Insole" Sandal Jepit Kasual Pria',
                'price' => 189999,
                'link' => 'https://affiliate.shopee.co.id/offer/product_offer/1670320522?trace=%7B%22trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22list_type%22%3A200%2C%22root_trace_id%22%3A%220.10WLU3I4upr.200%22%2C%22root_list_type%22%3A200%7D',
                'image' => 'https://down-tx-id.img.susercontent.com/id-11134207-81zth-metqcprkkhza4e.webp',
                'shortlink' => 'https://s.shopee.co.id/4foZbCz4vn',
            ],
        ];

        foreach ($items as $item) {
            $payload = [
                'source_id' => $shopeeId,
                'index_no' => $item['index'],
                'name' => $item['name'],
                'description' => null,
                'price' => $item['price'],
                'original_price' => $item['price'],
                'discount_percentage' => null,
                'product_url' => $item['link'],
                'short_url' => $item['shortlink'] ?? null,
                'image' => $item['image'],
                'rating' => null,
                'sold_count' => null,
                'shop_name' => null,
                'shop_type' => null,
                'affiliate_program' => null,
                'keywords' => json_encode([]),
                'sort_by' => json_encode(['bestseller']),
                'filters' => json_encode(['shopType' => null, 'promoType' => null, 'affiliatePrograms' => null]),
                'include_shortlink' => !empty($item['shortlink']),
                'raw_json' => json_encode($item, JSON_UNESCAPED_SLASHES),
                'updated_at' => $now,
                'created_at' => $now,
            ];

            $existing = DB::table('ads_items')
                ->where('source_id', $shopeeId)
                ->where('index_no', $item['index'])
                ->first();

            if ($existing) {
                DB::table('ads_items')->where('id', $existing->id)->update($payload);
                $itemId = $existing->id;
            } else {
                $itemId = DB::table('ads_items')->insertGetId($payload);
            }

            $image = DB::table('ads_images')
                ->where('ads_item_id', $itemId)
                ->where('url', $item['image'])
                ->first();

            if ($image) {
                DB::table('ads_images')
                    ->where('id', $image->id)
                    ->update([
                        'type' => 'main',
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('ads_images')->insert([
                    'ads_item_id' => $itemId,
                    'url' => $item['image'],
                    'type' => 'main',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $itemCategories = ['trending-hari-ini'];

            if ($payload['price'] <= 60000) {
                $itemCategories[] = 'produk-termurah';
            }

            if ($item['index'] % 2 === 0) {
                $itemCategories[] = 'untuk-kamu';
            }

            if (in_array($item['index'], [0, 1, 2, 7, 11], true)) {
                $itemCategories[] = 'shopee-mall-pilihan';
            }

            if ($item['index'] >= 10) {
                $itemCategories[] = 'produk-terlaris-mingguan';
            }

            foreach (array_unique($itemCategories) as $slug) {
                if (!isset($categoryIds[$slug])) {
                    continue;
                }

                DB::table('ads_item_category')->updateOrInsert(
                    [
                        'ads_item_id' => $itemId,
                        'category_id' => $categoryIds[$slug],
                    ]
                );
            }
        }
    }
}
