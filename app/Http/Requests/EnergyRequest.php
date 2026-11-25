<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Nutrition\ActivityLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnergyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'weight' => ['required', 'numeric', 'between:25,400'],
            'height' => ['required', 'numeric', 'between:100,250'],
            'age' => ['required', 'integer', 'between:18,120'],
            'sex' => ['required', Rule::in(['male', 'female'])],
            'activity' => ['required', Rule::enum(ActivityLevel::class)],
            'needs_guidance' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'weight.*' => 'Nhập cân nặng từ 25 đến 400 kg.',
            'height.*' => 'Nhập chiều cao từ 100 đến 250 cm.',
            'age.*' => 'Công cụ dành cho người trưởng thành từ 18 tuổi.',
            'sex.*' => 'Chọn tham số giới tính dùng trong công thức.',
            'activity.*' => 'Chọn mức vận động.',
            'needs_guidance.*' => 'Chọn thông tin phù hợp.',
        ];
    }
}
