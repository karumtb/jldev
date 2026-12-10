<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProductAttributesImport;
use Throwable;

class ImportProductAttributes extends Command
{
    protected $signature = 'product-attributes:import';

    protected $description = 'Import product types and attributes from Excel';

    public function handle()
    {
        $filePath = public_path(
            'uploads/imports/Techniweld_Product_Feed_Sample_Format.xlsx'
        );

        if (!File::exists($filePath)) {
            $this->error('Excel file not found: ' . $filePath);
            return self::FAILURE;
        }

        try {

            $this->info('Starting product attribute import...');

            Excel::import(
                new ProductAttributesImport(),
                $filePath
            );

            $this->info('Product attributes imported successfully.');

            return self::SUCCESS;
        } catch (Throwable $e) {

            $this->error('Import failed: ' . $e->getMessage());

            report($e);

            return self::FAILURE;
        }
    }
}
