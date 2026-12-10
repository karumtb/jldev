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
       Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
             $table->foreignId('attribute_id')
                ->constrained('attributes')
                ->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();



            /*
             * Actual purchasable SKU
             */
            $table->string('sku')->unique();

            $table->string('barcode')->nullable()->unique();

            /*
             * Pricing
             */
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('compare_at_price', 12, 2)->nullable();

            /*
             * Inventory
             */
            $table->integer('stock_quantity')->default(0);
            $table->integer('low_stock_threshold')->default(5);

            /*
             * Optional physical information
             */
            $table->decimal('weight', 10, 3)->nullable();
            $table->string('weight_unit')->default('kg');

            /*
             * Variant-specific specifications
             */
            $table->json('specifications')->nullable();

            $table->boolean('status')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();
            $table->index(['product_id', 'status']);
            $table->index(['attribute_id']);
            $table->index(['stock_quantity']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
