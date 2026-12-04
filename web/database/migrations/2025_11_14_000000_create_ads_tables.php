<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('ads_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('ads_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('ads_sources')->cascadeOnDelete();
            $table->unsignedInteger('index_no')->nullable();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('original_price');
            $table->unsignedTinyInteger('discount_percentage')->nullable();
            $table->text('product_url');
            $table->text('short_url')->nullable();
            $table->text('image');
            $table->decimal('rating', 3, 2)->nullable();
            $table->unsignedInteger('sold_count')->nullable();
            $table->string('shop_name', 255)->nullable();
            $table->string('shop_type', 100)->nullable();
            $table->string('affiliate_program', 150)->nullable();
            $table->json('keywords')->nullable();
            $table->json('sort_by')->nullable();
            $table->json('filters')->nullable();
            $table->boolean('include_shortlink')->default(false);
            $table->longText('raw_json')->nullable();
            $table->timestamps();

            $table->index(['source_id', 'index_no']);
        });

        Schema::create('ads_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ads_item_id')->constrained('ads_items')->cascadeOnDelete();
            $table->text('url');
            $table->string('type', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('ads_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('ads_item_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ads_item_id')->constrained('ads_items')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('ads_categories')->cascadeOnDelete();

            $table->unique(['ads_item_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ads_item_category');
        Schema::dropIfExists('ads_images');
        Schema::dropIfExists('ads_items');
        Schema::dropIfExists('ads_categories');
        Schema::dropIfExists('ads_sources');
    }
};
