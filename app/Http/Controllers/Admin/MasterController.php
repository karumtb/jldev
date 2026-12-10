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

class MasterController extends Controller
{
    /**
     * Allowed master models
     */
    protected array $models = [
        'brand' => Brand::class,
        'category' => Category::class,
        'product_type' => ProductType::class,
        'product_attribute'=>ProductAttribute::class

    ];

    /**
     * List master data
     */
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => [
                'required',
                'string',
                Rule::in(array_keys($this->models)),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid master type.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $type = $request->type;
        $modelClass = $this->models[$type];
        $query = $modelClass::query();

        /*
         * Search
         */
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%");
            });

        }

        /*
         * Status filter
         */
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', (bool) $request->status);
        }

        /*
         * Category parent filter
         */
        if ($type === 'category' && $request->filled('parent_id')) {
            $query->where('parent_id', $request->parent_id);
        }
        /*
         * Ordering
         */
        $query->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc');

        // Changed from ->paginate($perPage) to ->get()
        $data = $query->get();

        return response()->json([
            'status' => true,
            'type' => $type,
            'data' => $data,
        ]);
    }

    /**
     * Create / Update master data
     */
    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => [
                'required',
                'string',
                Rule::in(array_keys($this->models)),
            ],

            'id' => [
                'nullable',
                'integer',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $type = $request->type;

        /*
        * Validate fields according to master type
        */
        $rules = $this->getValidationRules($type, $request->id);

        /*
        * Category image validation
        *
        * Create  -> image is required
        * Update  -> image is optional
        */
        if ($type === 'category') {

            if ($request->filled('id')) {
                // Updating category
                $rules['image_file'] = [
                    'nullable',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:2048',
                ];
            } else {
                // Creating category
                $rules['image_file'] = [
                    'required',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:2048',
                ];
            }
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $modelClass = $this->models[$type];

        /*
        * Create or Update
        */
        if ($request->filled('id')) {

            $model = $modelClass::find($request->id);

            if (! $model) {
                return response()->json([
                    'status' => false,
                    'message' => 'Record not found.',
                ], 404);
            }

            $message = 'Master updated successfully.';

        } else {

            $model = new $modelClass;

            $message = 'Master created successfully.';
        }

        /*
        * Only fill allowed fields
        */
        $fields = $this->getFillableFields($type);

        $data = $request->only($fields);

        /*
        * Handle image upload
        */
        if ($request->hasFile('image_file')) {

            $image = $request->file('image_file');

            $filename = time() . '_' . $image->getClientOriginalName();

            $image->move(
                public_path('uploads/categories'),
                $filename
            );

            $data['image'] = 'uploads/categories/' . $filename;
        }

        /*
        * Generate slug from name
        */
        if (isset($data['name']) && ! empty($data['name'])) {

            $slug = Str::slug($data['name']);

            $query = $modelClass::where('slug', $slug);

            if ($request->filled('id')) {
                $query->where('id', '!=', $request->id);
            }

            $existing = $query->first();

            if ($existing) {

                $counter = 1;
                $originalSlug = $slug;

                while (
                    $modelClass::where('slug', $slug)
                        ->when($request->filled('id'), function ($q) use ($request) {
                            $q->where('id', '!=', $request->id);
                        })
                        ->exists()
                ) {
                    $slug = $originalSlug . '-' . $counter;
                    $counter++;
                }
            }

            $data['slug'] = $slug;
        }

        $model->fill($data);
        $model->save();

        return response()->json([
            'status' => true,
            'message' => $message,
            'type' => $type,
            'data' => $model,
        ]);
    }
    /**
     * Validation rules for each master
     */
    protected function getValidationRules(string $type, $id = null): array
    {
        switch ($type) {

            case 'brand':

                return [
                    'name' => ['required', 'string', 'max:255'],
                    'slug' => ['nullable', 'string', 'max:255'],
                    'description' => ['nullable', 'string'],
                    'status' => ['nullable', 'boolean'],
                    'sort_order' => ['nullable', 'integer'],
                ];

            case 'category':

                return [
                    'parent_id' => ['nullable', 'integer'],
                    'name' => ['required', 'string', 'max:255'],
                    'slug' => ['nullable', 'string', 'max:255'],
                    'description' => ['nullable', 'string'],
                    'status' => ['nullable', 'boolean'],
                    'sort_order' => ['nullable', 'integer'],
                ];

            case 'product_type':

                return [
                    'name' => ['required', 'string', 'max:255'],
                    'slug' => ['nullable', 'string', 'max:255'],
                    'status' => ['nullable', 'boolean'],
                    'sort_order' => ['nullable', 'integer'],
                ];

           case 'product_attribute':
            return [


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


            default:

            return [];
        }
    }

    /**
     * Fillable fields for each master
     */
     protected function getFillableFields(string $type): array
    {
        return match ($type) {

            'brand' => [
                'name',
                'slug',
                'description',
                'category_ids',
                'status',
                'sort_order',
            ],

            'category' => [
                'parent_id',
                'name',
                'slug',
                'description',
                'status',
                'sort_order',
            ],

            'product_type' => [
                'name',
                'slug',
                'status',
                'sort_order',
            ],

            'product_attribute' => [
                'category_id',
                'name',
                'attribute_type',
                'attribute_values',
                'sort_order',
            ],

            default => [],
        };
    }

     /**
     * Create / Remove master data
     */
    public function destroy(Request $request)
    {
        $modelClass = $this->models[$request->type] ?? null;
        $validator = Validator::make($request->all(), [
            'type' => [
                'required',
                'string',
                Rule::in(array_keys($this->models)),
            ],

            'id' => [
                'required',
                'integer',
                 Rule::exists((new $modelClass)->getTable(), 'id'),

            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }
         $model = $modelClass::find($request->id);
         $model->delete();

        return response()->json([
            'status' => true,
            'message' => "Data has been deleted successfully",
        ]);
    }

     /**
     * Get ALL Master Data
     */
    public function get_all_master()
    {

        try {
            //code...
            // 1. Fetch only root items + eagerly load nested children
            $categories = Category::whereNull('parent_id') // or where('parent_id', 0) depending on your DB
            ->where('status', true) // Only active categories
            ->orderBy('sort_order', 'asc')
            ->with('recursiveChildren')
            ->get();

            // 2. Format the collection using our model mapping method
            $treeData = $categories->map(function ($category) {
                return $category->toTreeArray();
            });
            $response['categories']=$treeData;
            $response['brands']=Brand::select(['id','name','sort_order'])->orderBy('sort_order', 'asc')->get();
            $response['product_types']=ProductType::select(['id','name','sort_order'])->orderBy('sort_order', 'asc')->get();

            return response()->json([
            'status' => true,
            'data' => $response
        ]);

        } catch (\Throwable $th) {
           return response()->json([
            'status' => false,
            'message' => $th->getMessage()
        ]);
        }

    }
}
