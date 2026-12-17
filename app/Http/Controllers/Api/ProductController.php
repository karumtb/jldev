<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductAttribute;


use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function getProductsByFilter(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'search_field' => [
                'required',
                'string',
                Rule::in([
                    'category_id',
                    'brand_id',
                    'product_type_id',
                ]),
            ],

            'slug' => ['nullable', 'string', 'max:255'],

            'per_page' => ['nullable', 'integer', 'min:12', 'max:100'],

            'filter.attributes' => ['nullable', 'array'],

            'filter.attributes.*.attribute_id' => [
                'required',
                'integer',
            ],

            'filter.attributes.*.values' => [
                'required',
                'array',
                'min:1',
            ],

            'filter.attributes.*.values.*' => [
                'required',
                'string',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $searchField = $request->search_field;
        $slug = $request->slug;

        // Relation mapping
        $relations = [
            'category_id' => 'category',
            'brand_id' => 'brand',
            'product_type_id' => 'productType',
        ];

        $relation = $relations[$searchField];

        // Base Product Query
        $query = Product::query()
            ->select([
                'id',
                'category_id',
                'brand_id',
                'product_type_id',
                'name',
                'slug',
                'featured_image',
                'sort_order',
            ])
            ->with([
                'category:id,name,slug',
            ]);

        /*
    |--------------------------------------------------------------------------
    | CATEGORY / BRAND / PRODUCT TYPE FILTER
    |--------------------------------------------------------------------------
    */

        if (!empty($slug)) {

            if ($searchField === 'category_id') {

                // Find selected category using slug
                $category = Category::where('slug', $slug)->first();

                if ($category) {

                    // Root Category: Include all child categories
                    if (is_null($category->parent_id)) {

                        $categories = Category::getChildCategories(
                            $category->id
                        );

                        // Extract category IDs
                        $categoryIds = collect($categories)
                            ->pluck('id')
                            ->unique()
                            ->values()
                            ->all();

                        // Filter products using multiple category IDs
                        $query->whereIn('category_id', $categoryIds);
                    } else {

                        // Child Category: Only selected category
                        $query->where('category_id', $category->id);
                    }
                } else {

                    // Invalid category slug
                    $query->whereRaw('1 = 0');
                }
            } else {

                // Brand / Product Type filter
                $query->whereHas($relation, function ($q) use ($slug) {
                    $q->where('slug', $slug);
                });
            }
        }

        /*
    |--------------------------------------------------------------------------
    | ATTRIBUTE FILTER
    |--------------------------------------------------------------------------
    */

        $attributes = $request->input('filter.attributes', []);

        if (!empty($attributes)) {

            $query->whereHas('variants', function ($variantQuery) use ($attributes) {

                $variantQuery->where(function ($q) use ($attributes) {

                    foreach ($attributes as $attribute) {

                        $attributeId = (int) $attribute['attribute_id'];

                        foreach ($attribute['values'] as $value) {

                            $q->orWhereJsonContains('product_attributes', [
                                'product_attribute_id' => $attributeId,
                                'value' => $value,
                            ]);
                        }
                    }
                });
            });
        }

        /*
    |--------------------------------------------------------------------------
    | PAGINATION
    |--------------------------------------------------------------------------
    */

        $products = $query
            ->orderBy('sort_order', 'asc')
            ->paginate($request->input('per_page', 12));

        /*
    |--------------------------------------------------------------------------
    | RESPONSE FORMATTING
    |--------------------------------------------------------------------------
    */

        $products->getCollection()->transform(function ($product) {

            return [
                'id' => $product->id,
                'slug' => $product->slug,
                'category_name' => $product->category?->name,
                'featured_image' => $product->featured_image_preview,
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'Products fetched successfully',
            'data' => $products,
        ], 200);
    }


    public function getProductVariantsByFilter(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'search_field' => [
                'required',
                'string',
                Rule::in([
                    'category_id',
                    'brand_id',
                    'product_type_id',
                ]),
            ],
            'slug' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $searchField = $request->search_field;
        $slug = $request->slug;

        // Dynamic relationship mapping
        $relations = [
            'category_id' => 'category',
            'brand_id' => 'brand',
            'product_type_id' => 'productType',
        ];

        $relation = $relations[$searchField];

        /*
    |--------------------------------------------------------------------------
    | GET MATCHING PRODUCT IDS
    |--------------------------------------------------------------------------
    */

        $productQuery = Product::query();

        if ($searchField === 'category_id') {

            // Find category using slug
            $category = Category::where('slug', $slug)->first();

            if (!$category) {
                return response()->json([
                    'status' => true,
                    'message' => 'No category found',
                    'data' => [
                        'attributes' => [],
                    ],
                ], 200);
            }

            // Root category: Include all descendant categories
            if (is_null($category->parent_id)) {

                $categories = Category::getChildCategories($category->id);

                $categoryIds = collect($categories)
                    ->pluck('id')
                    ->unique()
                    ->values()
                    ->all();

                $productQuery->whereIn('category_id', $categoryIds);
            } else {

                // Child category: Only selected category
                $productQuery->where('category_id', $category->id);
            }
        } else {

            // Brand / Product Type filtering
            $productQuery->whereHas($relation, function ($query) use ($slug) {
                $query->where('slug', $slug);
            });
        }

        /*
    |--------------------------------------------------------------------------
    | FETCH ALL MATCHING VARIANTS
    |--------------------------------------------------------------------------
    */

        $productIds = $productQuery->select('id');

        $variants = ProductVariant::whereIn('product_id', $productIds)
            ->orderBy('sort_order', 'asc')
            ->get();

        /*
    |--------------------------------------------------------------------------
    | COLLECT ATTRIBUTE IDS
    |--------------------------------------------------------------------------
    */

        $attributeIds = [];

        foreach ($variants as $variant) {

            $attributes = $variant->product_attributes ?? [];

            if (is_string($attributes)) {
                $attributes = json_decode($attributes, true) ?? [];
            }

            foreach ($attributes as $attribute) {

                if (!empty($attribute['product_attribute_id'])) {
                    $attributeIds[] = (int) $attribute['product_attribute_id'];
                }
            }
        }

        /*
    |--------------------------------------------------------------------------
    | FETCH ATTRIBUTE NAMES
    |--------------------------------------------------------------------------
    */

        $attributeNames = [];

        if (!empty($attributeIds)) {

            $attributeNames = ProductAttribute::whereIn(
                'id',
                array_unique($attributeIds)
            )
                ->pluck('name', 'id')
                ->toArray();
        }

        /*
    |--------------------------------------------------------------------------
    | GROUP UNIQUE ATTRIBUTE VALUES
    |--------------------------------------------------------------------------
    */

        $groupedAttributes = [];

        foreach ($variants as $variant) {

            $attributes = $variant->product_attributes ?? [];

            if (is_string($attributes)) {
                $attributes = json_decode($attributes, true) ?? [];
            }

            foreach ($attributes as $attribute) {

                $attributeId = (int) ($attribute['product_attribute_id'] ?? 0);
                $value = $attribute['value'] ?? null;

                if (
                    !$attributeId ||
                    $value === null ||
                    $value === '' ||
                    !isset($attributeNames[$attributeId])
                ) {
                    continue;
                }

                if (!isset($groupedAttributes[$attributeId])) {

                    $groupedAttributes[$attributeId] = [
                        'attribute_id' => $attributeId,
                        'attribute_name' => $attributeNames[$attributeId],
                        'attribute_values' => [],
                    ];
                }

                // Avoid duplicate values
                if (!in_array(
                    $value,
                    $groupedAttributes[$attributeId]['attribute_values'],
                    true
                )) {

                    $groupedAttributes[$attributeId]['attribute_values'][] = $value;
                }
            }
        }

        /*
    |--------------------------------------------------------------------------
    | RESPONSE
    |--------------------------------------------------------------------------
    */

        return response()->json([
            'status' => true,
            'message' => 'Product variants fetched successfully',
            'data' => [
                'attributes' => array_values($groupedAttributes),
            ],
        ], 200);
    }
    public function getProductDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'slug' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Fetch product with relationships and all variants
        $product = Product::with([
            'category:id,name,slug',
            'brand:id,name,slug',
            'productType:id,name,slug',
            'variants' => function ($query) {
                $query->orderBy('sort_order', 'asc');
            },
        ])
            ->where('slug', $request->slug)
            ->where('status', true)
            ->first();

        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found',
            ], 404);
        }

        // Collect attribute IDs
        $attributeIds = [];

        foreach ($product->variants as $variant) {

            $attributes = $variant->product_attributes ?? [];

            if (is_string($attributes)) {
                $attributes = json_decode($attributes, true) ?? [];
            }

            foreach ($attributes as $attribute) {
                if (!empty($attribute['product_attribute_id'])) {
                    $attributeIds[] = (int) $attribute['product_attribute_id'];
                }
            }
        }

        // Fetch attribute names
        $attributeNames = [];

        if (!empty($attributeIds)) {
            $attributeNames = ProductAttribute::whereIn('id', array_unique($attributeIds))->pluck('name', 'id')->toArray();
        }

        // Group unique attribute values
        $groupedAttributes = [];

        foreach ($product->variants as $variant) {

            $attributes = $variant->product_attributes ?? [];

            if (is_string($attributes)) {
                $attributes = json_decode($attributes, true) ?? [];
            }

            foreach ($attributes as $attribute) {

                $attributeId = (int) ($attribute['product_attribute_id'] ?? 0);
                $value = $attribute['value'] ?? null;

                if (
                    !$attributeId ||
                    $value === null ||
                    $value === '' ||
                    !isset($attributeNames[$attributeId])
                ) {
                    continue;
                }

                if (!isset($groupedAttributes[$attributeId])) {
                    $groupedAttributes[$attributeId] = [
                        'attribute_id' => $attributeId,
                        'attribute_name' => $attributeNames[$attributeId],
                        'attribute_values' => [],
                    ];
                }

                if (!in_array(
                    $value,
                    $groupedAttributes[$attributeId]['attribute_values'],
                    true
                )) {
                    $groupedAttributes[$attributeId]['attribute_values'][] = $value;
                }
            }
        }

        // Product detail response
        $data = [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'model_no' => $product->model_no,

            'category' => $product->category,
            'brand' => $product->brand,
            'product_type' => $product->productType,

            'short_description' => $product->short_description,
            'description' => $product->description,

            'featured_image' => $product->featured_image_preview,
            'additional_photos' => $product->additional_photo_preview,

            'is_featured' => $product->is_featured,
            'price' => $product->price,

            'specifications' => $product->specifications,

            'seo_title' => $product->seo_title,
            'meta_description' => $product->meta_description,
            'meta_keywords' => $product->meta_keywords,

            'variants' => $product->variants->values(),

            'attributes' => array_values($groupedAttributes),
            'category_tree' => Category::getParentCategories($product->category_id),
        ];

        return response()->json([
            'status' => true,
            'message' => 'Product details fetched successfully',
            'data' => $data,
        ], 200);
    }
    public function getSimilarProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'slug' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Find current product using slug
        $product = Product::where('slug', $request->slug)
            ->where('status', true)
            ->first();

        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found',
            ], 404);
        }

        // Step 1: Same Product Type
        $similarProducts = Product::with('category:id,name,slug')
            ->where('id', '!=', $product->id)
            ->where('status', true)
            ->where('product_type_id', $product->product_type_id)
            ->orderBy('sort_order', 'asc')
            ->limit(8)
            ->get();

        // Step 2: Fill remaining using Same Category
        if ($similarProducts->count() < 8) {

            $existingIds = $similarProducts->pluck('id')
                ->push($product->id);

            $remaining = 8 - $similarProducts->count();

            $categoryProducts = Product::with('category:id,name,slug')
                ->where('id', '!=', $product->id)
                ->whereNotIn('id', $existingIds)
                ->where('status', true)
                ->where('category_id', $product->category_id)
                ->orderBy('sort_order', 'asc')
                ->limit($remaining)
                ->get();

            $similarProducts = $similarProducts->concat($categoryProducts);
        }

        // Format response
        $data = $similarProducts->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
                'category_name' => $item->category?->name,
                'featured_image' => $item->featured_image_preview,
            ];
        })->values();

        return response()->json([
            'status' => true,
            'message' => 'Similar products fetched successfully',
            'data' => [
                'total' => $data->count(),
                'similar_products' => $data,
            ],
        ], 200);
    }
}
