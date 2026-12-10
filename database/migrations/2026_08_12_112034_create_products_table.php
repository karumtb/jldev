<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();

            $table->foreignId('product_type_id')
                ->nullable()
                ->constrained('product_types')
                ->nullOnDelete();

            $table->string('name');
            $table->string('slug')->unique();

            $table->string('model_no')->nullable();

            $table->string('short_description')->nullable();
            $table->longText('description')->nullable();

            $table->string('featured_image')->nullable();

            $table->longText('additional_photo')->nullable();

            $table->boolean('is_featured')->default(false);
            $table->boolean('status')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->json('specifications')->nullable();

                // --- SEO Fields ---
            $table->string('seo_title')->nullable();          // Custom meta title (defaults to product name if empty in code)
            $table->text('meta_description')->nullable();      // Meta description (recommended under 160 characters)
            $table->string('meta_keywords')->nullable();       // Meta keywords comma-separated string (optional)

            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'status']);
            $table->index(['product_type_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
