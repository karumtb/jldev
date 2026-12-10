<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductCatalogSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | BRANDS
        |--------------------------------------------------------------------------
        */

        $brands = [
            'WALTER',
            'Norton',
            '3M',
            'Klingspor',
            'Weiler',
            'PFERD',
            'JL Manufactured',
        ];

        foreach ($brands as $index => $name) {
            DB::table('brands')->updateOrInsert(
                [
                    'slug' => Str::slug($name),
                ],
                [
                    'name' => $name,
                    'logo' => null,
                    'description' => null,
                    'status' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }


        /*
        |--------------------------------------------------------------------------
        | CATEGORIES
        |--------------------------------------------------------------------------
        */

        $abrasives = DB::table('categories')
            ->where('slug', 'abrasives')
            ->first();

        if (!$abrasives) {
            $abrasivesId = DB::table('categories')->insertGetId([
                'parent_id' => null,
                'name' => 'Abrasives',
                'slug' => 'abrasives',
                'image' => null,
                'description' => 'Industrial abrasive products',
                'status' => true,
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $abrasivesId = $abrasives->id;
        }

        $categories = [
            'Flap Discs',
            'Cut-Off Wheels',
            'Grinding Wheels',
            'Sanding Belts',
            'Surface Conditioning',
        ];

        foreach ($categories as $index => $name) {
            DB::table('categories')->updateOrInsert(
                [
                    'slug' => Str::slug($name),
                ],
                [
                    'parent_id' => $abrasivesId,
                    'name' => $name,
                    'image' => null,
                    'description' => null,
                    'status' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }


        /*
        |--------------------------------------------------------------------------
        | PRODUCT TYPES
        |--------------------------------------------------------------------------
        */

        $productTypes = [
            'Flap Discs',
            'Cut-Off Wheels',
            'Grinding Wheels',
            'Sanding Belts',
            'Surface Conditioning',
        ];

        foreach ($productTypes as $index => $name) {
            DB::table('product_types')->updateOrInsert(
                [
                    'slug' => Str::slug($name),
                ],
                [
                    'name' => $name,
                    'status' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }


        /*
        |--------------------------------------------------------------------------
        | MATERIALS
        |--------------------------------------------------------------------------
        */

        $materials = [
            'Zirconia Alumina',
            'Aluminum Oxide',
            'Ceramic',
            'Silicon Carbide',
            'Stainless Steel',
        ];

        foreach ($materials as $index => $name) {
            DB::table('materials')->updateOrInsert(
                [
                    'slug' => Str::slug($name),
                ],
                [
                    'name' => $name,
                    'status' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }


        /*
        |--------------------------------------------------------------------------
        | GRITS
        |--------------------------------------------------------------------------
        */

        $grits = [
            36,
            40,
            60,
            80,
            120,
            220,
        ];

        foreach ($grits as $index => $value) {
            DB::table('grits')->updateOrInsert(
                [
                    'value' => $value,
                ],
                [
                    'label' => (string) $value,
                    'status' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }


        /*
        |--------------------------------------------------------------------------
        | DIAMETERS
        |--------------------------------------------------------------------------
        */

        $diameters = [
            4.5,
            5,
            6,
            7,
        ];

        foreach ($diameters as $index => $value) {
            DB::table('diameters')->updateOrInsert(
                [
                    'value' => $value,
                    'unit' => 'inch',
                ],
                [
                    'label' => rtrim(
                        rtrim(number_format($value, 3), '0'),
                        '.'
                    ) . '"',
                    'status' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }


        /*
        |--------------------------------------------------------------------------
        | ARBOR HOLES
        |--------------------------------------------------------------------------
        */

        $arborHoles = [
            [
                'value' => 0.875,
                'unit' => 'inch',
                'label' => '7/8"',
            ],
            [
                'value' => 0.625,
                'unit' => 'inch',
                'label' => '5/8"',
            ],
        ];

        foreach ($arborHoles as $index => $arbor) {
            DB::table('arbor_holes')->updateOrInsert(
                [
                    'value' => $arbor['value'],
                    'unit' => $arbor['unit'],
                ],
                [
                    'label' => $arbor['label'],
                    'status' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }


        /*
        |--------------------------------------------------------------------------
        | PACK SIZES
        |--------------------------------------------------------------------------
        */

        $packSizes = [
            [
                'name' => 'Single',
                'quantity' => 1,
            ],
            [
                'name' => '5-Pack',
                'quantity' => 5,
            ],
            [
                'name' => '10-Pack',
                'quantity' => 10,
            ],
            [
                'name' => '25-Pack',
                'quantity' => 25,
            ],
        ];

        foreach ($packSizes as $index => $pack) {
            DB::table('pack_sizes')->updateOrInsert(
                [
                    'name' => $pack['name'],
                ],
                [
                    'quantity' => $pack['quantity'],
                    'status' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }


        $this->command->info('Master catalog data inserted successfully.');
    }
}
