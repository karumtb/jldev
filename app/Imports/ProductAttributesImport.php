<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ProductAttributesImport implements WithMultipleSheets
{
    public ProductAttributeSheetImport $sheetImport;

    public function __construct()
    {
        $this->sheetImport = new ProductAttributeSheetImport();
    }

    public function sheets(): array
    {
        return [
            // Sheet1: Product Type, Attribute Type, Attribute Name, Options
            0 => $this->sheetImport,
        ];
    }
}
