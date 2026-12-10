<?php

namespace App\Imports;

use App\Models\ProductType;
use App\Models\ProductAttribute;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\RegistersEventListeners;

use Maatwebsite\Excel\Events\AfterImport;

class ProductAttributeSheetImport implements
    ToCollection,
    WithHeadingRow,
    WithChunkReading,
    WithEvents
{
    use RegistersEventListeners;

    protected array $productTypes = [];

    protected array $attributes = [];

    protected array $sortOrders = [];

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {

            /*
            |--------------------------------------------------------------------------
            | 1. Read Excel Columns
            |--------------------------------------------------------------------------
            */

            $productTypeName = trim((string) ($row['product_type'] ?? ''));

            $attributeType = trim((string) ($row['attribute_type'] ?? ''));

            $attributeName = trim((string) ($row['attribute_name'] ?? ''));

            $options = trim((string) ($row['options'] ?? ''));

            // Skip invalid records
            if (
                $productTypeName === '' ||
                $attributeName === ''
            ) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | 2. Find or Create Product Type
            |--------------------------------------------------------------------------
            */

            $typeKey = mb_strtolower($productTypeName);

            if (!isset($this->productTypes[$typeKey])) {

                $productType = ProductType::firstOrCreate(
                    [
                        'name' => $productTypeName,
                    ],
                    [
                        'slug' => Str::slug($productTypeName),
                        'status' => true,
                    ]
                );

                $this->productTypes[$typeKey] = $productType;

                // Get existing maximum sort order
                $this->sortOrders[$productType->id] =
                    ProductAttribute::where(
                        'product_type_id',
                        $productType->id
                    )->max('sort_order') ?? 0;
            }

            $productType = $this->productTypes[$typeKey];

            /*
            |--------------------------------------------------------------------------
            | 3. Prepare Attribute Options
            |--------------------------------------------------------------------------
            */

            $attributeValues = null;

            if ($options !== '') {

                $attributeValues = array_values(
                    array_unique(
                        array_filter(
                            array_map(
                                'trim',
                                explode(',', $options)
                            ),
                            function ($value) {
                                return $value !== '';
                            }
                        )
                    )
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Find or Create Product Attribute
            |--------------------------------------------------------------------------
            */

            $attributeKey = mb_strtolower($attributeName);

            if (!isset($this->attributes[$productType->id][$attributeKey])) {

                $attribute = ProductAttribute::where(
                    'product_type_id',
                    $productType->id
                )
                    ->where('name', $attributeName)
                    ->first();

                $this->attributes[$productType->id][$attributeKey] = $attribute;
            }

            $attribute = $this->attributes[$productType->id][$attributeKey];

            /*
            |--------------------------------------------------------------------------
            | 5. Insert or Update
            |--------------------------------------------------------------------------
            */

            if ($attribute) {

                // Existing attribute: update without changing sort order
                $attribute->update([
                    'slug' => Str::slug($attributeName),
                    'attribute_type' => $attributeType,
                    'attribute_values' => $attributeValues,
                ]);
            } else {

                // New attribute: increment sort order
                $this->sortOrders[$productType->id]++;

                $attribute = ProductAttribute::create([
                    'product_type_id' => $productType->id,
                    'name' => $attributeName,
                    'slug' => Str::slug($attributeName),
                    'attribute_type' => $attributeType,
                    'attribute_values' => $attributeValues,
                    'sort_order' => $this->sortOrders[$productType->id],
                ]);

                $this->attributes[$productType->id][$attributeKey] = $attribute;
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Chunk Reading
    |--------------------------------------------------------------------------
    */

    public function chunkSize(): int
    {
        return 500;
    }

    /*
    |--------------------------------------------------------------------------
    | After Import Event
    |--------------------------------------------------------------------------
    */

    public static function afterImport(AfterImport $event): void
    {
        Log::info('Product type and attribute Excel import completed successfully.');
    }
}
