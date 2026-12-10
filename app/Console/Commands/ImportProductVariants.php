<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Imports\ProductVariantsImport;
use Throwable;

class ImportProductVariants extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-product-variants';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import product variants and attributes from Excel';

    /**
     * Execute the console command.
     */
    public function handle(ProductVariantsImport $import)
    {
        try {

            $file = public_path(
                'uploads/imports/Techniweld_Product_Feed_Sample_Format.xlsx'
            );

            $this->info('Starting Product Variant Import...');

            if (!file_exists($file)) {
                $this->error('Excel file not found: ' . $file);

                return Command::FAILURE;
            }

            $result = $import->import($file);

            $this->newLine();

            $this->info('Product Variant Import Completed');

            $this->table(
                ['Description', 'Count'],
                [
                    ['Total Products', $result['total_products']],
                    ['Product Feed Products', $result['feed_products']],
                    ['Inserted Variants', $result['inserted']],
                    ['Skipped Products', $result['skipped']],
                ]
            );

            if (!empty($result['errors'])) {

                $this->newLine();

                $this->warn('Import Errors:');

                foreach ($result['errors'] as $error) {
                    $this->line($error);
                }
            }

            return Command::SUCCESS;
        } catch (Throwable $e) {

            $this->error('Import failed: ' . $e->getMessage());

            return Command::FAILURE;
        }
    }
}
