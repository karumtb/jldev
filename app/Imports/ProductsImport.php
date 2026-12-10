<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductType;
use App\Models\Manufacturer;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\RegistersEventListeners;
use Maatwebsite\Excel\Events\AfterImport;
use Illuminate\Contracts\Queue\ShouldQueue;

class ProductsImport implements ToCollection, WithHeadingRow, WithChunkReading, WithEvents, ShouldQueue
{
    use RegistersEventListeners;
    private array $manufacturerCache = [];
    private array $brandCache = [];
    private array $categoryCache = [];
    private array $productTypeCache = [];

    private array $imageErrors = [];

    private array $summary = [
        'total_rows' => 0,
        'imported' => 0,
        'updated' => 0,
        'skipped' => 0,
        'failed' => 0,
    ];

    /*
    |--------------------------------------------------------------------------
    | MAIN IMPORT FUNCTION
    |--------------------------------------------------------------------------
    */

    public function collection(Collection $rows)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        // Each queued chunk is processed independently.
        Log::info('Product Import Chunk Started', [
            'rows_in_chunk' => $rows->count(),
            'started_at' => now()->toDateTimeString(),
        ]);

        foreach ($rows as $index => $row) {

            $this->summary['total_rows']++;

            $rowNumber = $index + 2;

            $rowData = $row instanceof Collection
                ? $row->toArray()
                : (array) $row;

            /*
            |--------------------------------------------------------------------------
            | STEP 1: GET EXCEL VALUES
            |--------------------------------------------------------------------------
            */

            $partNumber = $this->getExcelValue($rowData, [
                'techniweld_p_n',
                'techniweld_pn',
                'part_number',
            ]);

            $productName = $this->getExcelValue($rowData, [
                'short_product_description_100_characters_max',
                'short_product_description',
                'product_name',
            ]);

            // Product name is the primary identifier.
            $productName = $productName ?: $partNumber;

            if (!$productName) {

                $this->summary['skipped']++;

                Log::warning('Product import row skipped: Product name missing', [
                    'row_number' => $rowNumber,
                    'row_data' => $rowData,
                ]);

                continue;
            }

            try {

                Log::info('Product Excel Row Processing', [
                    'row_number' => $rowNumber,
                    'product_name' => $productName,
                    'part_number' => $partNumber,
                ]);

                /*
                |--------------------------------------------------------------------------
                | STEP 2: GET MASTER DATA
                |--------------------------------------------------------------------------
                */

                $manufacturer = $this->getManufacturer(
                    $this->getExcelValue($rowData, ['manufacturer_name'])
                );

                $brand = $this->getBrand(
                    $this->getExcelValue($rowData, ['brand_name'])
                );

                $categoryId = $this->getCategoryHierarchy($rowData);

                $productType = $this->getProductType(
                    $this->getExcelValue($rowData, ['product_type'])
                );

                /*
                |--------------------------------------------------------------------------
                | STEP 3: DOWNLOAD IMAGES
                |--------------------------------------------------------------------------
                */

                $imageIdentifier = $partNumber ?: Str::slug($productName);

                // If the primary image URL is blank, keep featured_image null.
                $primaryImageUrl = $this->getExcelValue($rowData, ['primary_image_link']);

                $featuredImage = $primaryImageUrl
                    ? $this->downloadImage(
                        $primaryImageUrl,
                        $imageIdentifier,
                        'primary'
                    )
                    : null;

                $newAdditionalPhotos = [];

                for ($i = 1; $i <= 3; $i++) {

                    // Blank additional image URLs are ignored (not downloaded).
                    $additionalImageUrl = $this->getExcelValue(
                        $rowData,
                        ["secondary_image_link_{$i}"]
                    );

                    $image = $additionalImageUrl
                        ? $this->downloadImage(
                            $additionalImageUrl,
                            $imageIdentifier,
                            "secondary-{$i}"
                        )
                        : null;

                    if ($image) {
                        $newAdditionalPhotos[] = $image;
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | STEP 4: OTHER PRODUCT VALUES
                |--------------------------------------------------------------------------
                */

                // Existing full description.
                $description = $this->getExcelValue($rowData, [
                    'additional_details_marketing_description_2500_character_max',
                    'additional_details_marketing_description',
                    'description',
                ]);

                // Save the Excel "Short Product Description (100 Characters Max)"
                // directly into products.short_description.
                $shortDescription = $this->getExcelValue($rowData, [
                    'short_product_description_100_characters_max',
                    'short_product_description',
                    'sort_description',
                    'short_description',
                ]);

                // Specifications are stored as a simple array of values.
                // Manufacturer is stored through manufacturer_id.
                // spec_sheet_file_link is intentionally not saved.
                $upc = $this->getExcelValue($rowData, ['upc']);

                $newSpecifications = $upc !== null && $upc !== ''
                    ? [$upc]
                    : [];

                /*
                |--------------------------------------------------------------------------
                | STEP 5: SAVE PRODUCT
                |--------------------------------------------------------------------------
                */

                [$product, $wasExisting] = DB::transaction(function () use (
                    $productName,
                    $partNumber,
                    $manufacturer,
                    $brand,
                    $categoryId,
                    $productType,
                    $description,
                    $shortDescription,
                    $newSpecifications,
                    $featuredImage,
                    $newAdditionalPhotos
                ) {

                    // Find existing product by name.
                    $existingProduct = Product::withTrashed()
                        ->whereRaw('LOWER(TRIM(name)) = ?', [
                            mb_strtolower(trim($productName)),
                        ])
                        ->lockForUpdate()
                        ->first();

                    // Store specifications as a one-dimensional array:
                    // ["775709000131", "..."], not key/value pairs.
                    $existingSpecifications = $existingProduct
                        ? ($existingProduct->specifications ?? [])
                        : [];

                    if (!is_array($existingSpecifications)) {
                        $existingSpecifications = [];
                    }

                    $existingSpecifications = array_values($existingSpecifications);

                    $specifications = array_values(array_unique(array_merge(
                        $existingSpecifications,
                        $newSpecifications
                    )));

                    // Merge additional photos.
                    $existingPhotos = $existingProduct
                        ? ($existingProduct->additional_photo ?? [])
                        : [];

                    if (!is_array($existingPhotos)) {
                        $existingPhotos = [];
                    }

                    $additionalPhotos = array_values(array_unique(
                        array_merge(
                            $existingPhotos,
                            $newAdditionalPhotos
                        )
                    ));

                    /*
                    |--------------------------------------------------------------------------
                    | BUILD PRODUCT DATA
                    |--------------------------------------------------------------------------
                    */

                    $productData = [
                        'name' => $productName,
                    ];

                    if ($partNumber !== null) {
                        $productData['model_no'] = $partNumber;
                    }

                    if ($manufacturer) {
                        $productData['manufacturer_id'] = $manufacturer->id;
                    }

                    if ($brand) {
                        $productData['brand_id'] = $brand->id;
                    }

                    if ($categoryId !== null) {
                        $productData['category_id'] = $categoryId;
                    }

                    if ($productType) {
                        $productData['product_type_id'] = $productType->id;
                    }

                    // Save full description.
                    if ($description !== null) {
                        $productData['description'] = $description;
                    }

                    // NEW: Save sort_description into short_description.
                    if ($shortDescription !== null) {
                        $productData['short_description'] = $shortDescription;
                    }

                    if (!empty($newSpecifications)) {
                        $productData['specifications'] = $specifications;
                    }

                    // Explicitly save null when the primary image URL is blank
                    // or no valid image could be downloaded.
                    $productData['featured_image'] = $featuredImage;

                    if (!empty($newAdditionalPhotos)) {
                        $productData['additional_photo'] = $additionalPhotos;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | UPDATE EXISTING PRODUCT
                    |--------------------------------------------------------------------------
                    */

                    if ($existingProduct) {

                        if ($existingProduct->trashed()) {
                            $existingProduct->restore();
                        }

                        $existingProduct->update($productData);

                        return [$existingProduct->fresh(), true];
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | CREATE NEW PRODUCT
                    |--------------------------------------------------------------------------
                    */

                    $productData['slug'] = $this->uniqueSlug(
                        Product::class,
                        $productName . ($partNumber ? '-' . $partNumber : '')
                    );

                    $productData['status'] = true;

                    return [Product::create($productData), false];
                });

                /*
                |--------------------------------------------------------------------------
                | STEP 6: LOG IMPORT RESULT
                |--------------------------------------------------------------------------
                */

                if ($wasExisting) {

                    $this->summary['updated']++;

                    Log::info('Product updated successfully', [
                        'row_number' => $rowNumber,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                    ]);
                } else {

                    $this->summary['imported']++;

                    Log::info('Product inserted successfully', [
                        'row_number' => $rowNumber,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'table' => $product->getTable(),
                        'database' => $product->getConnection()->getDatabaseName(),
                    ]);
                }
            } catch (\Throwable $e) {

                $this->summary['failed']++;

                Log::error('Product Excel Import Failed', [
                    'row_number' => $rowNumber,
                    'product_name' => $productName,
                    'part_number' => $partNumber,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);

                continue;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | IMPORT SUMMARY
        |--------------------------------------------------------------------------
        */

        // This summary is for the current chunk, not the entire workbook.
        Log::info('Product Import Chunk Completed', [
            'summary' => $this->summary,
            'completed_at' => now()->toDateTimeString(),
        ]);

        if (!empty($this->imageErrors)) {
            Log::warning('PRODUCT IMAGE DOWNLOAD ERROR SUMMARY', [
                'total_errors' => count($this->imageErrors),
                'errors' => $this->imageErrors,
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | QUEUE CHUNK CONFIGURATION
    |--------------------------------------------------------------------------
    | Each queue job reads and processes 100 Excel rows.
    */

    public function chunkSize(): int
    {
        return 100;
    }

    /*
    |--------------------------------------------------------------------------
    | QUEUE FAILURE HANDLER
    |--------------------------------------------------------------------------
    */

    /*
     |--------------------------------------------------------------------------
     | QUEUED IMPORT COMPLETION EVENT
     |--------------------------------------------------------------------------
     | This event is logged after the complete workbook import finishes,
     | not after each individual chunk.
    */

    public function afterImport(AfterImport $event): void
    {
        Log::info('Product Import Process Complete', [
            'completed_at' => now()->toDateTimeString(),
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('Product Excel Import Queue Failed', [
            'error' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'failed_at' => now()->toDateTimeString(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 1. MANUFACTURER MASTER
    |--------------------------------------------------------------------------
    */

    private function getManufacturer($name): ?Manufacturer
    {
        $name = $this->clean($name);

        if (!$name) {
            return null;
        }

        $key = Str::lower($name);

        if (isset($this->manufacturerCache[$key])) {
            return $this->manufacturerCache[$key];
        }

        $manufacturer = Manufacturer::withTrashed()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$key])
            ->first();

        if ($manufacturer) {

            if ($manufacturer->trashed()) {
                $manufacturer->restore();
            }

            $manufacturer->update([
                'name' => $name,
                'status' => true,
            ]);
        } else {

            $manufacturer = Manufacturer::create([
                'name' => $name,
                'slug' => $this->uniqueSlug(Manufacturer::class, $name),
                'status' => true,
            ]);
        }

        return $this->manufacturerCache[$key] = $manufacturer;
    }

    /*
    |--------------------------------------------------------------------------
    | 2. BRAND MASTER
    |--------------------------------------------------------------------------
    */

    private function getBrand($name): ?Brand
    {
        $name = $this->clean($name);

        if (!$name) {
            return null;
        }

        $key = Str::lower($name);

        if (isset($this->brandCache[$key])) {
            return $this->brandCache[$key];
        }

        $brand = Brand::withTrashed()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$key])
            ->first();

        if ($brand) {

            if ($brand->trashed()) {
                $brand->restore();
            }

            $brand->update([
                'name' => $name,
                'status' => true,
            ]);
        } else {

            $brand = Brand::create([
                'name' => $name,
                'slug' => $this->uniqueSlug(Brand::class, $name),
                'status' => true,
            ]);
        }

        return $this->brandCache[$key] = $brand;
    }

    /*
    |--------------------------------------------------------------------------
    | 3. CATEGORY HIERARCHY
    |--------------------------------------------------------------------------
    */

    private function getCategoryHierarchy(array $row): ?int
    {
        $parentName = $this->getExcelValue($row, ['product_category']);
        $childName = $this->getExcelValue($row, ['product_group']);
        $subName = $this->getExcelValue($row, ['product_sub_group']);

        if (!$parentName) {
            return null;
        }

        $lastCategory = $this->getCategory($parentName, null);

        if ($childName) {
            $lastCategory = $this->getCategory(
                $childName,
                $lastCategory->id
            );
        }

        if ($subName) {
            $lastCategory = $this->getCategory(
                $subName,
                $lastCategory->id
            );
        }

        return $lastCategory->id;
    }

    private function getCategory(string $name, ?int $parentId): Category
    {
        $key = Str::lower($name) . '|' . ($parentId ?? 'root');

        if (isset($this->categoryCache[$key])) {
            return $this->categoryCache[$key];
        }

        $query = Category::withTrashed()
            ->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($name)]);

        $parentId === null
            ? $query->whereNull('parent_id')
            : $query->where('parent_id', $parentId);

        $category = $query->first();

        if ($category) {

            if ($category->trashed()) {
                $category->restore();
            }

            $category->update([
                'name' => $name,
                'status' => true,
            ]);
        } else {

            $category = Category::create([
                'name' => $name,
                'parent_id' => $parentId,
                'slug' => $this->uniqueSlug(Category::class, $name),
                'status' => true,
                'sort_order' => 0,
            ]);
        }

        return $this->categoryCache[$key] = $category;
    }

    /*
    |--------------------------------------------------------------------------
    | 4. PRODUCT TYPE MASTER
    |--------------------------------------------------------------------------
    */

    private function getProductType($name): ?ProductType
    {
        $name = $this->clean($name);

        if (!$name) {
            return null;
        }

        $key = Str::lower($name);

        if (isset($this->productTypeCache[$key])) {
            return $this->productTypeCache[$key];
        }

        $type = ProductType::withTrashed()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$key])
            ->first();

        if ($type) {

            if ($type->trashed()) {
                $type->restore();
            }

            $type->update([
                'name' => $name,
                'status' => true,
            ]);
        } else {

            $type = ProductType::create([
                'name' => $name,
                'slug' => $this->uniqueSlug(ProductType::class, $name),
                'status' => true,
                'sort_order' => 0,
            ]);
        }

        return $this->productTypeCache[$key] = $type;
    }

    /*
    |--------------------------------------------------------------------------
    | 5. DOWNLOAD PRODUCT IMAGES
    |--------------------------------------------------------------------------
    */

    private function downloadImage(
        $url,
        string $partNumber,
        string $imageType
    ): ?string {

        $url = $this->clean($url);

        if (!$url) {
            return null;
        }

        try {

            // Remove accidental whitespace.
            $url = trim($url);

            /*
        |--------------------------------------------------------------------------
        | 1. CONVERT GOOGLE DRIVE URL
        |--------------------------------------------------------------------------
        */

            if (preg_match(
                '~drive\.google\.com/(?:file/d/|open\?id=|uc\?.*?id=)([a-zA-Z0-9_-]+)~',
                $url,
                $matches
            )) {
                $url = 'https://drive.google.com/uc?export=download&id='
                    . $matches[1];
            }

            /*
        |--------------------------------------------------------------------------
        | 2. VALIDATE URL
        |--------------------------------------------------------------------------
        */

            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                throw new \Exception('Invalid image URL: ' . $url);
            }

            $scheme = strtolower(parse_url($url, PHP_URL_SCHEME) ?? '');

            if (!in_array($scheme, ['http', 'https'], true)) {
                throw new \Exception('Only HTTP and HTTPS image URLs are supported.');
            }

            /*
        |--------------------------------------------------------------------------
        | 3. DOWNLOAD IMAGE
        |--------------------------------------------------------------------------
        */

            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'image/avif,image/webp,image/apng,image/svg+xml,image/*,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.9',
            ])
                ->connectTimeout(20)
                ->timeout(60)
                ->retry(3, 1500, function ($exception, $request) {
                    return true;
                })
                ->withOptions([
                    'allow_redirects' => true,
                ])
                ->get($url);

            if (!$response->successful()) {
                throw new \Exception(
                    'HTTP Error: ' . $response->status()
                );
            }

            $imageContent = $response->body();

            if (empty($imageContent)) {
                throw new \Exception('Downloaded image is empty.');
            }

            /*
        |--------------------------------------------------------------------------
        | 4. CHECK IMAGE SIZE
        |--------------------------------------------------------------------------
        */

            $imageSize = strlen($imageContent);

            // Maximum 15 MB per image.
            if ($imageSize > 15 * 1024 * 1024) {
                throw new \Exception(
                    'Image exceeds maximum allowed size of 15 MB.'
                );
            }

            /*
        |--------------------------------------------------------------------------
        | 5. DETECT ACTUAL IMAGE TYPE
        |--------------------------------------------------------------------------
        | Do not depend only on Content-Type response header.
        */

            $imageInfo = @getimagesizefromstring($imageContent);

            if ($imageInfo === false) {
                throw new \Exception(
                    'Invalid image content. Server may have returned HTML or an access-denied page.'
                );
            }

            $mime = strtolower($imageInfo['mime'] ?? '');

            $extensions = [
                'image/jpeg' => 'jpg',
                'image/jpg'  => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                'image/gif'  => 'gif',
                'image/avif' => 'avif',
            ];

            if (!isset($extensions[$mime])) {
                throw new \Exception(
                    'Unsupported image format: ' . $mime
                );
            }

            /*
        |--------------------------------------------------------------------------
        | 6. CREATE IMAGE DIRECTORY
        |--------------------------------------------------------------------------
        */

            $directory = public_path('uploads/products');

            if (!is_dir($directory)) {

                if (!mkdir($directory, 0755, true) && !is_dir($directory)) {
                    throw new \Exception(
                        'Unable to create directory: ' . $directory
                    );
                }
            }

            /*
        |--------------------------------------------------------------------------
        | 7. GENERATE UNIQUE FILENAME
        |--------------------------------------------------------------------------
        */

            $filename = Str::slug($partNumber ?: 'product')
                . '-' . $imageType
                . '-' . substr(md5($url), 0, 12)
                . '.' . $extensions[$mime];

            $fullPath = $directory . DIRECTORY_SEPARATOR . $filename;

            /*
        |--------------------------------------------------------------------------
        | 8. SAVE IMAGE
        |--------------------------------------------------------------------------
        */

            if (!file_exists($fullPath)) {

                $saved = file_put_contents(
                    $fullPath,
                    $imageContent,
                    LOCK_EX
                );

                if ($saved === false) {
                    throw new \Exception(
                        'Unable to save image to: ' . $fullPath
                    );
                }
            }

            /*
        |--------------------------------------------------------------------------
        | 9. RETURN IMAGE PATH
        |--------------------------------------------------------------------------
        */

            $relativePath = 'uploads/products/' . $filename;

            Log::info('Product image downloaded successfully', [
                'part_number' => $partNumber,
                'image_type' => $imageType,
                'image_path' => $relativePath,
                'mime' => $mime,
                'size_kb' => round($imageSize / 1024, 2),
            ]);

            return $relativePath;
        } catch (\Throwable $e) {
            $error = [
                'part_number' => $partNumber,
                'image_type'  => $imageType,
                'url'         => $url,
                'error'       => $e->getMessage(),
                'file'        => $e->getFile(),
                'line'        => $e->getLine(),
                'failed_at'   => now()->toDateTimeString(),
            ];

            // Store errors for import summary.
            $this->imageErrors[] = $error;

            // Write detailed error to Laravel log.
            Log::error('PRODUCT IMAGE DOWNLOAD FAILED', $error);

            return null;
        }
    }


    /*
    |--------------------------------------------------------------------------
    | 6. UNIQUE SLUG
    |--------------------------------------------------------------------------
    */

    private function uniqueSlug(string $model, string $name): string
    {
        $originalSlug = Str::slug($name) ?: Str::random(8);

        $slug = $originalSlug;
        $counter = 1;

        while ($model::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter++;
        }

        return $slug;
    }

    /*
    |--------------------------------------------------------------------------
    | 7. CLEAN EXCEL VALUES
    |--------------------------------------------------------------------------
    */

    private function clean($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /*
    |--------------------------------------------------------------------------
    | 8. GET EXCEL VALUE
    |--------------------------------------------------------------------------
    | Supports headings with spaces, underscores, dots and special characters.
    |--------------------------------------------------------------------------
    */

    private function getExcelValue(
        array $row,
        array $possibleHeadings
    ): ?string {

        foreach ($possibleHeadings as $heading) {

            $expected = strtolower(
                preg_replace('/[^a-zA-Z0-9]/', '', $heading)
            );

            foreach ($row as $key => $value) {

                $actual = strtolower(
                    preg_replace('/[^a-zA-Z0-9]/', '', (string) $key)
                );

                if ($actual === $expected) {
                    return $this->clean($value);
                }
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | 9. IMPORT SUMMARY
    |--------------------------------------------------------------------------
    */

    public function getSummary(): array
    {
        return $this->summary;
    }
}
