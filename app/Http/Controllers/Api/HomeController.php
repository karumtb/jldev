<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use App\Models\Category;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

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

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
