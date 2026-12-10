<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Support\Facades\Validator;

class ImageController extends Controller
{
    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image' => 'required|image|max:20480',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 200);
        }

        $file = $request->file('image');

        // Create image instance
        $image = Image::read($file);

        // Resize only if image is wider than 1600px
        if ($image->width() > 1600) {
            $image->scaleDown(width: 1600);
        }

        // Upload folder
        $uploadPath = public_path('uploads/products');

        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        $filename = time() . '_' . uniqid() . '.webp';
        $fullPath = $uploadPath . '/' . $filename;

        // Compress until <= 600KB
        $quality = 90;

        do {
            // Encode WebP
            $encoded = $image->toWebp($quality);

            // Save encoded image
            $encoded->save($fullPath);

            clearstatcache(true, $fullPath);

            $size = filesize($fullPath);

            $quality -= 5;

        } while ($size > (600 * 1024) && $quality >= 20);

        return response()->json([
            'status' => true,
            'image' => 'uploads/products/' . $filename,
            'previewUrl' => env('PUBLIC_URL') . '/uploads/products/' . $filename,
            'size' => round(filesize($fullPath) / 1024, 2) . ' KB'
        ]);
    }
    public function delete(Request $request)
    {
         $validator = Validator::make($request->all(), [

            'image'=> 'required'
        ]);

        if ($validator->fails()) {

            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ],200);

        }
        unlink(public_path($request->image));
        return response()->json([
            'status' => true,
            'data'=>[]
        ]);
    }

}
