<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductType;
use App\Models\ProductAttribute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ProductAttributeController extends Controller
{
    /**
     * List Product Attributes
     */
    public function index(Request $request)
    {

        $query = ProductAttribute::query()->with('productType');

        $perPage = $request->input('per_page', 10);



        if (!empty($request->attribute_type)) {
            $query->where('attribute_type', $request->attribute_type);
        }
        if (!empty($request->product_type_id)) {
            $query->where('product_type_id', $request->product_type_id);
        }
        // 2. Search keyword inside 'name' OR inside the 'attribute_values' JSON array
        if (!empty($request->keyword)) {
            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'LIKE', '%' . $keyword . '%')
                    ->orWhereJsonContains('attribute_values', $keyword);
            });
        }

        $product_attributes = $query

            ->orderBy('sort_order', 'asc')
            ->paginate($perPage);
        return response()->json([
            'status' => true,
            'data' => $product_attributes,
        ]);
    }
    /*** Save Product Attribute ****/

    public function save(Request $request)
    {
        try {
            /*
            |--------------------------------------------------------------------------
            | Validation
            |--------------------------------------------------------------------------
            */

            $rules = [
                'id' => [
                    'nullable',
                    'integer',
                    'exists:product_attributes,id',
                ],
                'product_type_id' => [
                    'required',
                    'integer',
                    'exists:product_types,id',
                ],

                'name' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'attribute_type' => [
                    'required',
                    'string',
                    Rule::in([
                        'text',
                        'number',
                        'options',
                    ]),
                ],

                'attribute_values' => [
                    'required_if:attribute_type,options',
                    'array',
                ],

                'attribute_values.*' => [
                    'required',
                    'string',
                    'max:255',
                    'distinct',
                ],

                'sort_order' => [
                    'nullable',
                    'integer',
                ],
            ];

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation failed.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            /*
            |--------------------------------------------------------------------------
            | Find Existing Attribute
            |--------------------------------------------------------------------------
            */

            $productAttribute = null;

            if ($request->filled('id')) {
                $productAttribute = ProductAttribute::find($request->id);

                if (!$productAttribute) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Product attribute not found.',
                    ], 404);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Generate Slug
            |--------------------------------------------------------------------------
            */

            $slug = Str::slug($request->name);

            /*
            |--------------------------------------------------------------------------
            | Make Slug Unique
            |--------------------------------------------------------------------------
            */

            $slugQuery = ProductAttribute::withTrashed()
                ->where('slug', $slug);

            // During edit, exclude current record
            if ($productAttribute) {
                $slugQuery->where('id', '!=', $productAttribute->id);
            }

            $originalSlug = $slug;
            $counter = 1;

            while ($slugQuery->exists()) {
                $slug = $originalSlug . '-' . $counter;

                $slugQuery = ProductAttribute::withTrashed()
                    ->where('slug', $slug);

                if ($productAttribute) {
                    $slugQuery->where('id', '!=', $productAttribute->id);
                }

                $counter++;
            }

            /*
            |--------------------------------------------------------------------------
            | Prepare Data
            |--------------------------------------------------------------------------
            */

            $data = [
                'category_id' => $request->category_id,
                'name' => $request->name,
                'slug' => $slug,
                'product_type_id' => $request->product_type_id,
                'attribute_type' => $request->attribute_type,
                'attribute_values' => $request->attribute_type === 'options'
                    ? $request->attribute_values
                    : null,
                'sort_order' => $request->sort_order ?? 0,
            ];

            /*
            |--------------------------------------------------------------------------
            | Update
            |--------------------------------------------------------------------------
            */

            if ($productAttribute) {

                $productAttribute->update($data);

                return response()->json([
                    'status' => true,
                    'message' => 'Product attribute updated successfully.',
                    'data' => $productAttribute->fresh(),
                ], 200);
            }

            /*
            |--------------------------------------------------------------------------
            | Create
            |--------------------------------------------------------------------------
            */

            $productAttribute = ProductAttribute::create($data);

            return response()->json([
                'status' => true,
                'message' => 'Product attribute created successfully.',
                'data' => $productAttribute,
            ], 201);
        } catch (\Throwable $e) {

            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /*** Delete Product Attribute*/
    public function destroy(Request $request)
    {
        $request->validate([
            'id' => [
                'required',
                'exists:product_attributes,id',
            ],
        ]);


        $query = ProductAttribute::where('id', $request->id);

        $product_attribute = $query->first();


        $product_attribute->delete();

        return response()->json([
            'status' => true,
            'message' => 'Product Attribute deleted successfully',
        ]);
    }
}
