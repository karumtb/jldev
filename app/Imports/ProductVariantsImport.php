<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Throwable;

class ProductVariantsImport
{
    public function import(string $file): array
    {
        if (!file_exists($file)) {
            throw new RuntimeException("Excel file not found: {$file}");
        }

        $spreadsheet = IOFactory::load($file);

        $attributeSheet = $spreadsheet->getSheetByName('Sheet2');
        $feedSheet = $spreadsheet->getSheetByName('Product Feed');

        if (!$attributeSheet || !$feedSheet) {
            throw new RuntimeException(
                'Sheet2 or Product Feed sheet not found.'
            );
        }

        // ---------------------------------------------
        // 1. Detect database columns
        // ---------------------------------------------

        $productColumn = Schema::hasColumn('products', 'name')
            ? 'name'
            : 'product_name';

        if (Schema::hasColumn('product_attributes', 'name')) {
            $attributeColumn = 'name';
        } elseif (
            Schema::hasColumn('product_attributes', 'attribute_name')
        ) {
            $attributeColumn = 'attribute_name';
        } else {
            throw new RuntimeException(
                'Attribute name column not found.'
            );
        }

        // ---------------------------------------------
        // 2. Read Product Feed Sheet
        // ---------------------------------------------

        $feedRows = $feedSheet->toArray(
            null,
            true,
            true,
            false
        );

        $feedHeaders = array_map(
            fn($value) => trim((string) $value),
            $feedRows[0]
        );

        $feedData = [];

        foreach (array_slice($feedRows, 1) as $row) {

            $row = array_pad($row, count($feedHeaders), null);

            $data = array_combine($feedHeaders, $row);

            // Product column is used for matching
            $productName = trim(
                (string) ($data['Product'] ?? '')
            );

            if ($productName === '') {
                continue;
            }

            $feedData[$productName] = [
                'sku' => $data['Techniweld P/N'] ?? null,
                'barcode' => $data['UPC'] ?? null,
            ];
        }

        // ---------------------------------------------
        // 3. Read Sheet2 and Group Attributes
        // ---------------------------------------------

        $rows = $attributeSheet->toArray(
            null,
            true,
            true,
            false
        );

        $groupedProducts = [];

        foreach (array_slice($rows, 1) as $row) {

            $productName = trim((string) ($row[0] ?? ''));

            $attributeName = trim((string) ($row[1] ?? ''));

            $value = trim((string) ($row[2] ?? ''));

            if (
                $productName === '' ||
                $attributeName === ''
            ) {
                continue;
            }

            $groupedProducts[$productName][] = [
                'attribute_name' => $attributeName,
                'value' => $value,
            ];
        }

        // ---------------------------------------------
        // 4. Fetch Attribute IDs
        // ---------------------------------------------

        $attributeNames = collect($groupedProducts)
            ->flatten(1)
            ->pluck('attribute_name')
            ->unique()
            ->values()
            ->all();

        $attributeIds = DB::table('product_attributes')
            ->whereIn($attributeColumn, $attributeNames)
            ->pluck('id', $attributeColumn)
            ->toArray();

        // ---------------------------------------------
        // 5. Insert Product Variants
        // ---------------------------------------------

        $inserted = 0;
        $skipped = 0;
        $errors = [];

        foreach ($groupedProducts as $productName => $attributes) {

            try {

                DB::transaction(function () use (
                    $productName,
                    $attributes,
                    $attributeIds,
                    $feedData,
                    $productColumn,
                    &$inserted,
                    &$skipped,
                    &$errors
                ) {

                    // Find existing product
                    $product = Product::where(
                        $productColumn,
                        $productName
                    )->first();

                    if (!$product) {

                        $skipped++;

                        $errors[] = "Product not found: {$productName}";

                        return;
                    }

                    // Check existing variants including soft deletes
                    $existingVariant = ProductVariant::withTrashed()
                        ->where('product_id', $product->id)
                        ->exists();

                    if ($existingVariant) {

                        $skipped++;

                        $errors[] = "Variant already exists: {$productName}";

                        return;
                    }

                    // Prepare JSON attributes
                    $productAttributes = [];

                    foreach ($attributes as $attribute) {

                        $attributeName = $attribute['attribute_name'];

                        if (!isset($attributeIds[$attributeName])) {

                            throw new RuntimeException(
                                "Attribute not found: {$attributeName}"
                            );
                        }

                        $productAttributes[] = [
                            'product_attribute_id' =>
                            (int) $attributeIds[$attributeName],

                            'value' => $attribute['value'],
                        ];
                    }

                    // Get SKU and UPC from Product Feed
                    $feed = $feedData[$productName] ?? [];

                    // Create new variant
                    ProductVariant::create([

                        'product_id' => $product->id,


                        'product_attributes' => $productAttributes,

                        'sku' => $feed['sku'] ?? null,

                        'barcode' => $feed['barcode'] ?? null,

                        'status' => true,

                        'sort_order' => 0,

                    ]);

                    $inserted++;
                });
            } catch (Throwable $e) {

                $skipped++;

                $errors[] = $productName . ': ' . $e->getMessage();
            }
        }

        // ---------------------------------------------
        // 6. Return Import Summary
        // ---------------------------------------------

        return [
            'total_products' => count($groupedProducts),

            'feed_products' => count($feedData),

            'inserted' => $inserted,

            'skipped' => $skipped,

            'errors' => $errors,
        ];
    }
}
