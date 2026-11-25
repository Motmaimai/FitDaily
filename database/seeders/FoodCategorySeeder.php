<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\FoodCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

final class FoodCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Cơm', 'Bún, phở, mì', 'Bánh mì', 'Thịt', 'Cá và hải sản', 'Trứng', 'Rau củ', 'Trái cây',
            'Sữa', 'Đồ uống', 'Cà phê', 'Đồ ăn nhanh', 'Đồ ăn vặt', 'Đồ uống có cồn', 'Suất cơm văn phòng',
            'Suất cơm công nhân', 'Món ăn gia đình', 'Món ăn chay'] as $name) {
            FoodCategory::query()->updateOrCreate(['slug' => Str::slug($name, '-', 'vi')], ['name' => $name]);
        }
    }
}
