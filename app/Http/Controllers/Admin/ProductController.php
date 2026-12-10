<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Brand;
use App\Models\ProductAttribute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Imports\ProductsImport;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    /**
     * List Products
     */
    public function index(Request $request)
    {

        $query = Product::query();


        $perPage = $request->input('per_page', 10);
        $search = $request->input('keyword', '');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('model_no', 'like', "%{$search}%");
            });
        }
        if (!empty($request->category_id)) {
            $query->where('category_id', $request->category_id);
        }
        if (!empty($request->product_type_id)) {
            $query->where('product_type_id', $request->product_type_id);
        }

        $products = $query->latest()->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $products,
        ]);
    }

    /**
     * Save Product
     */
    public function save(Request $request)
    {
        try {

            /*
            |--------------------------------------------------------------------------
            | Validation
            |--------------------------------------------------------------------------
            */

            $rules = [

                /*
                |--------------------------------------------------------------------------
                | Product
                |--------------------------------------------------------------------------
                */

                'id' => [
                    'nullable',
                    'integer',
                    'exists:products,id',
                ],

                'category_id' => [
                    'required',
                    'integer',
                    'exists:categories,id',
                ],

                'product_type_id' => [
                    'required',
                    'integer',
                    'exists:product_types,id',
                ],
                'brand_id' => [
                    'required',
                    'integer',
                    'exists:brands,id',
                ],

                'name' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'model_no' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
                'short_description' => [
                    'required',
                    'string',
                ],

                'description' => [
                    'required',
                    'string',
                ],

                'featured_image' => [
                    'required',
                    'string',
                ],

                'featured_image_preview' => [
                    'nullable',
                    'string',
                ],

                /*
                |--------------------------------------------------------------------------
                | Additional Photos
                |--------------------------------------------------------------------------
                */

                'additional_photo' => [
                    'nullable',
                    'array',
                ],

                'additional_photo.*' => [
                    'nullable',
                    'string',
                ],

                /*
                |--------------------------------------------------------------------------
                | Product Status
                |--------------------------------------------------------------------------
                */

                'is_featured' => [
                    'nullable',
                    'boolean',
                ],

                'status' => [
                    'nullable',
                    'boolean',
                ],

                'sort_order' => [
                    'nullable',
                    'integer',
                    'min:0',
                ],

                /*
                |--------------------------------------------------------------------------
                | Product Specifications
                |--------------------------------------------------------------------------
                */

                'specifications' => [
                    'nullable',
                    'array',
                ],

                'specifications.*' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],

                /*
                |--------------------------------------------------------------------------
                | Variants
                |--------------------------------------------------------------------------
                |
                | IMPORTANT:
                |
                | variants is NOT required.
                |
                | These are all valid:
                |
                | "variants" => []
                |
                | OR
                |
                | variants not present
                |
                |--------------------------------------------------------------------------
                */

                'variants' => [
                    'nullable',
                    'array',
                ],

                /*
                |--------------------------------------------------------------------------
                | Variant
                |--------------------------------------------------------------------------
                */

                'variants.*.id' => [
                    'nullable',
                    'integer',
                ],
                'variants.*.sku' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'variants.*.barcode' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'variants.*.price' => [
                    'nullable',
                    'numeric',
                    'min:0',
                ],

                'variants.*.stock_quantity' => [
                    'nullable',
                    'integer',
                    'min:0',
                ],

                'variants.*.status' => [
                    'nullable',
                    'boolean',
                ],

                'variants.*.sort_order' => [
                    'nullable',
                    'integer',
                    'min:0',
                ],

                /*
                |--------------------------------------------------------------------------
                | Variant Specifications
                |--------------------------------------------------------------------------
                */

                'variants.*.specifications' => [
                    'nullable',
                    'array',
                ],

                'variants.*.specifications.*' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],

                /*
                |--------------------------------------------------------------------------
                | Variant Product Attributes
                |--------------------------------------------------------------------------
                */

                'variants.*.product_attributes' => [
                    'nullable',
                    'array',
                ],

                'variants.*.product_attributes.*' => [
                    'required',
                    'array',
                ],

                'variants.*.product_attributes.*.product_attribute_id' => [
                    'required',
                    'integer',
                    'exists:product_attributes,id',
                ],

                'variants.*.product_attributes.*.value' => [
                    'required',
                    'string',
                    'max:1000',
                ],
            ];


            /*
            |--------------------------------------------------------------------------
            | Validation Messages
            |--------------------------------------------------------------------------
            */

            $messages = [

                /*
                |--------------------------------------------------------------------------
                | Product
                |--------------------------------------------------------------------------
                */

                'category_id.required' => 'Category is required.',

                'category_id.integer' => 'Category must be valid.',

                'category_id.exists' => 'Selected category does not exist.',

                'product_type_id.required' => 'Product Type is required.',

                'product_type_id.integer' => 'Product Type must be valid.',

                'product_type_id.exists' => 'Selected product type does not exist.',

                'name.required' => 'Product Name is required.',

                'name.string' => 'Product Name must be a valid string.',

                'name.max' => 'Product Name may not be greater than 255 characters.',

                'short_description.required' => 'Short Description is required.',

                'description.required' => 'Description is required.',

                'featured_image.required' => 'Featured Image is required.',

                'featured_image.string' => 'Featured Image must be valid.',

                /*
                |--------------------------------------------------------------------------
                | Additional Photos
                |--------------------------------------------------------------------------
                */

                'additional_photo.array' => 'Additional Photos must be an array.',

                'additional_photo.*.string' => 'Each additional photo must be valid.',

                /*
                |--------------------------------------------------------------------------
                | Specifications
                |--------------------------------------------------------------------------
                */

                'specifications.array' => 'Specifications must be an array.',

                'specifications.*.string' => 'Each specification must be a valid string.',

                /*
                |--------------------------------------------------------------------------
                | Variants
                |--------------------------------------------------------------------------
                */

                'variants.array' => 'Variants must be an array.',

                /*
                |--------------------------------------------------------------------------
                | Variant fields
                |--------------------------------------------------------------------------
                */

                'variants.*.id.integer' => 'Variant ID must be valid.',

                'variants.*.sku.required' => 'SKU is required for variant :position.',

                'variants.*.sku.string' => 'SKU must be a valid string for variant :position.',

                'variants.*.sku.max' => 'SKU may not be greater than 255 characters for variant :position.',

                'variants.*.barcode.string' => 'Barcode must be a valid string for variant :position.',

                'variants.*.price.numeric' => 'Variant price must be a valid number for variant :position.',

                'variants.*.price.min' => 'Variant price must be at least 1 for variant :position.',

                'variants.*.stock_quantity.integer' => 'Stock quantity must be an integer for variant :position.',

                'variants.*.stock_quantity.min' => 'Stock quantity must be at least 1 for variant :position.',

                'variants.*.weight.numeric' => 'Weight must be a valid number for variant :position.',

                'variants.*.weight.min' => 'Weight cannot be negative for variant :position.',

                'variants.*.sort_order.integer' => 'Sort order must be an integer for variant :position.',

                'variants.*.sort_order.min' => 'Sort order cannot be negative for variant :position.',

                /*
                |--------------------------------------------------------------------------
                | Variant Specifications
                |--------------------------------------------------------------------------
                */

                'variants.*.specifications.array' => 'Variant specifications must be an array for variant :position.',

                'variants.*.specifications.*.string' => 'Each variant specification must be a valid string.',

                /*
                |--------------------------------------------------------------------------
                | Product Attributes
                |--------------------------------------------------------------------------
                */

                'variants.*.product_attributes.array' => 'Product attributes must be an array for variant :position.',

                'variants.*.product_attributes.*.array' => 'Each product attribute must be a valid object.',

                'variants.*.product_attributes.*.product_attribute_id.required' => 'Product Attribute is required.',

                'variants.*.product_attributes.*.product_attribute_id.integer' => 'Product Attribute must be valid.',

                'variants.*.product_attributes.*.product_attribute_id.exists' => 'Selected Product Attribute does not exist.',

                'variants.*.product_attributes.*.value.required' => 'Product Attribute value is required.',

                'variants.*.product_attributes.*.value.string' => 'Product Attribute value must be a valid string.',

                'variants.*.product_attributes.*.value.max' => 'Product Attribute value may not be greater than 1000 characters.',
            ];


            /*
            |--------------------------------------------------------------------------
            | Validate Request
            |--------------------------------------------------------------------------
            */

            $validated = $request->validate($rules, $messages);


            /*
            |--------------------------------------------------------------------------
            | Get Complete Request
            |--------------------------------------------------------------------------
            */

            $data = $request->all();


            /*
            |--------------------------------------------------------------------------
            | Product
            |--------------------------------------------------------------------------
            */

            if (!empty($data['id'])) {

                $product = Product::findOrFail($data['id']);
            } else {

                $product = new Product();
            }


            /*
            |--------------------------------------------------------------------------
            | Product Data
            |--------------------------------------------------------------------------
            |
            | Remove fields that do not belong to products table.
            |
            */

            $productData = $data;

            unset($productData['id'], $productData['variants']);


            /*
            |--------------------------------------------------------------------------
            | Slug
            |--------------------------------------------------------------------------
            */

            if (isset($data['name'])) {

                $slug = Str::slug($data['name']);

                $slugQuery = Product::where('slug', $slug);

                /*
                |--------------------------------------------------------------------------
                | Exclude Current Product During Update
                |--------------------------------------------------------------------------
                */

                if ($product->exists) {

                    $slugQuery->where('id', '!=', $product->id);
                }

                /*
                |--------------------------------------------------------------------------
                | Duplicate Slug
                |--------------------------------------------------------------------------
                */

                if ($slugQuery->exists()) {

                    $slug .= '-' . time();
                }

                $productData['slug'] = $slug;
            }


            /*
            |--------------------------------------------------------------------------
            | Product JSON Fields
            |--------------------------------------------------------------------------
            */

            if (array_key_exists('additional_photo', $data)) {

                $productData['additional_photo'] = $data['additional_photo'];
            }


            if (array_key_exists('specifications', $data)) {

                $productData['specifications'] = $data['specifications'];
            }


            /*
            |--------------------------------------------------------------------------
            | Save Product
            |--------------------------------------------------------------------------
            */

            $product->fill(
                $productData
            );

            $product->save();


            /*
            |--------------------------------------------------------------------------
            | Variants
            |--------------------------------------------------------------------------
            */

            $receivedVariantIds = [];


            /*
            |--------------------------------------------------------------------------
            | IMPORTANT:
            |
            | If variants is not sent or is empty,
            | this loop simply does nothing.
            |--------------------------------------------------------------------------
            */

            foreach (($data['variants'] ?? []) as $variantData) {

                /*
                |--------------------------------------------------------------------------
                | Existing Variant
                |--------------------------------------------------------------------------
                */

                if (!empty($variantData['id'])) {

                    /*
                    |--------------------------------------------------------------------------
                    | Make sure variant belongs to this product
                    |--------------------------------------------------------------------------
                    */

                    $variant = ProductVariant::where('id', $variantData['id'])
                        ->where('product_id', $product->id)->first();
                    if (!$variant) {

                        return response()->json([
                            'status' => false,
                            'message' => 'The selected variant does not belong to this product.',
                        ], 422);
                    }
                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | New Variant
                    |--------------------------------------------------------------------------
                    */

                    $variant = new ProductVariant();

                    $variant->product_id =
                        $product->id;
                }


                /*
                |--------------------------------------------------------------------------
                | Variant Data
                |--------------------------------------------------------------------------
                */

                $variantFields = $variantData;


                /*
                |--------------------------------------------------------------------------
                | Remove ID
                |--------------------------------------------------------------------------
                */

                unset(
                    $variantFields['id']
                );


                /*
                |--------------------------------------------------------------------------
                | Product Attributes
                |--------------------------------------------------------------------------
                */

                if (array_key_exists('product_attributes', $variantData)) {
                    $variantFields['product_attributes'] = $variantData['product_attributes'];
                }


                /*
                |--------------------------------------------------------------------------
                | Variant Specifications
                |--------------------------------------------------------------------------
                */

                if (array_key_exists('specifications', $variantData)) {
                    $variantFields['specifications'] = $variantData['specifications'];
                }


                /*
                |--------------------------------------------------------------------------
                | Save Variant
                |--------------------------------------------------------------------------
                */

                $variant->fill($variantFields);

                $variant->product_id = $product->id;
                $variant->save();


                /*
                |--------------------------------------------------------------------------
                | Store Received Variant ID
                |--------------------------------------------------------------------------
                */

                $receivedVariantIds[] = $variant->id;
            }


            /*
            |--------------------------------------------------------------------------
            | Delete Removed Variants
            |--------------------------------------------------------------------------
            |
            | Only execute this during product update.
            |
            | Example:
            |
            | Existing:
            | 1, 2, 3
            |
            | Request:
            | 1, 3
            |
            | Variant 2 will be deleted.
            |--------------------------------------------------------------------------
            */

            if (!empty($data['id'])) {

                $variantsQuery = ProductVariant::where('product_id', $product->id);

                if (!empty($receivedVariantIds)) {

                    $variantsQuery->whereNotIn('id', $receivedVariantIds);
                }

                $removedVariants = $variantsQuery->get();


                foreach ($removedVariants as $removedVariant) {

                    $removedVariant->delete();
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Response
            |--------------------------------------------------------------------------
            */

            return response()->json([

                'status' => true,

                'message' => !empty($data['id']) ? 'Product updated successfully.' : 'Product created successfully.',

                'data' => $product->load(['variants']),

            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {

            /*
            |--------------------------------------------------------------------------
            | Validation Error
            |--------------------------------------------------------------------------
            */

            return response()->json([

                'status' => false,

                'message' => 'Validation failed.',

                'errors' => $e->errors(),

            ], 422);
        } catch (\Throwable $e) {

            /*
            |--------------------------------------------------------------------------
            | General Error
            |--------------------------------------------------------------------------
            */

            return response()->json([

                'status' => false,

                'message' => $e->getMessage(),

            ], 500);
        }
    }
    /**
     * View Product
     */
    public function view(Request $request)
    {

        $request->validate([
            'id' => [
                'required',
                'exists:products,id',
            ],
        ]);

        $product = Product::where('id', $request->id)->with('variants')->first();
        return response()->json([
            'status' => true,
            'data' => $product,
        ]);
    }

    /**
     * View Product Attributes
     */
    public function productAttribute(Request $request)
    {
        try {


            $attributes = ProductAttribute::query()->where('product_type_id', $request->product_type_id)->orderBy('sort_order', 'asc')->get();

            return response()->json([
                'status' => true,
                'data' => ['attributes' => $attributes],
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'data' => [],
                'message' => $th->getMessage()
            ]);
        }
    }



    /**
     * Delete Product
     */
    public function destroy(Request $request)
    {
        $request->validate([
            'id' => [
                'required',
                'exists:products,id',
            ],
        ]);


        $query = Product::where('id', $request->id);


        $product = $query->first();


        // Delete files
        if ($product->featured_image) {
            unlink(public_path($product->featured_image));
        }




        $product->delete();

        return response()->json([
            'status' => true,
            'message' => 'Product deleted successfully',
        ]);
    }

    /**
     * Delete Product Variant
     */
    public function removeVariant(Request $request)
    {
        $request->validate([
            'id' => [
                'required',
                'exists:product_variants,id',
            ],
        ]);


        $query = ProductVariant::where('id', $request->id);


        $product_variant = $query->first();


        $product_variant->delete();

        return response()->json([
            'status' => true,
            'message' => 'Product variant successfully',
        ]);
    }
    /*** Import Product*/
    public function import(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'file' => [
                    'required',
                    'file',
                    'mimes:xlsx,xls',
                    'max:20480',
                ],
            ],
            [
                'file.required' => 'Please select an Excel file.',
                'file.file' => 'Please upload a valid file.',
                'file.mimes' => 'Only XLSX and XLS files are allowed.',
                'file.max' => 'The Excel file size must not exceed 20 MB.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $filePath = null;

        try {

            /*
        |--------------------------------------------------------------------------
        | STEP 1: CREATE PUBLIC DIRECTORY
        |--------------------------------------------------------------------------
        */

            $directory = public_path('uploads/imports/products');

            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            /*
        |--------------------------------------------------------------------------
        | STEP 2: SAVE EXCEL FILE IN PUBLIC
        |--------------------------------------------------------------------------
        */

            $originalName = pathinfo(
                $request->file('file')->getClientOriginalName(),
                PATHINFO_FILENAME
            );

            $extension = $request->file('file')->getClientOriginalExtension();

            $fileName = \Illuminate\Support\Str::slug($originalName)
                . '_' . now()->format('Ymd_His')
                . '_' . \Illuminate\Support\Str::random(5)
                . '.' . $extension;

            $request->file('file')->move($directory, $fileName);

            $filePath = $directory . DIRECTORY_SEPARATOR . $fileName;

            /*
        |--------------------------------------------------------------------------
        | STEP 3: QUEUE EXCEL IMPORT
        |--------------------------------------------------------------------------
        */

            Excel::queueImport(
                new ProductsImport(),
                $filePath,
                null,
                \Maatwebsite\Excel\Excel::XLSX
            );

            return response()->json([
                'status' => true,
                'message' => 'Product import has been queued successfully.',
                'data' => [
                    'file_name' => $fileName,
                    'file_path' => 'uploads/imports/products/' . $fileName,
                    'status' => 'queued',
                ],
            ], 202);
        } catch (\Throwable $e) {

            Log::error('Product Excel Import Queue Error', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Unable to start product import.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
