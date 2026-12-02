<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Bahan Baku',
            'Kemasan',
            'Transportasi',
            'Utilitas',
            'Gaji',
            'Lain-lain',
        ];

        foreach ($categories as $index => $name) {
            ExpenseCategory::firstOrCreate(
                ['name' => $name],
                ['sort_order' => $index + 1]
            );
        }
    }
}
