<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HomeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $featuredProducts = Product::where('is_featured', 1)
            ->select('id', 'name', 'slug', 'featured_image')
            ->orderBy('sort_order', 'asc') // Change 'asc' to 'desc' if higher numbers come first
            ->limit(12)
            ->get();
        $categories = Category::whereNull('parent_id')
            ->with('recursiveChildren')
            ->get()
            ->map->toMegaMenuArray()
            ->values()
            ->all();

        return response()->json([
            'status' => true,
            'data' => ['featuredProducts' => $featuredProducts, 'categories' => $categories]
        ]);
    }
    public function suggestions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'search' => 'required|string|min:2|max:100',
        ]);

        if ($validator->fails()) {
            return;
        }

        $search = trim($request->search);

        // Products
        $products = Product::query()
            ->select([
                'id',
                'name',
                'slug',
                'model_no',
                'category_id',
                'brand_id',
                'featured_image',
                'price',
            ])
            ->with([
                'brand:id,name,slug',
                'category:id,name,slug',
            ])
            ->where('status', true)
            ->where(function ($query) use ($search) {
                $query->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('model_no', 'LIKE', "%{$search}%")
                    ->orWhereHas('brand', function ($brand) use ($search) {
                        $brand->where('name', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('category', function ($category) use ($search) {
                        $category->where('name', 'LIKE', "%{$search}%");
                    });
            })
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        // Categories
        $categories = Category::query()
            ->select([
                'id',
                'parent_id',
                'name',
                'slug',
                'image',
            ])
            ->where('status', true)
            ->where('name', 'LIKE', "%{$search}%")
            ->orderBy('sort_order')
            ->limit(5)
            ->get();

        // Brands
        $brands = Brand::query()
            ->select([
                'id',
                'name',
                'slug',
                'logo',
            ])
            ->where('status', true)
            ->where('name', 'LIKE', "%{$search}%")
            ->orderBy('sort_order')
            ->limit(5)
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Search suggestions fetched successfully.',
            'data' => [
                'products' => $products,
                'categories' => $categories,
                'brands' => $brands,
            ],
        ]);
    }
}
