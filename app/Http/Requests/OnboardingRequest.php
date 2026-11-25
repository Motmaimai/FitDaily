<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Nutrition\ActivityLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class OnboardingRequest extends FormRequest
{
    public function rules(): array
    {
        return self::rulesForStep((int) $this->route('step'));
    }

    public static function rulesForStep(int $step): array
    {
        return match ($step) {
            1 => [
                'height' => ['required', 'numeric', 'between:100,250'],
                'weight' => ['required', 'numeric', 'between:25,400'],
                'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.today()->subYears(120)->toDateString()],
                'sex' => ['required', Rule::in(['male', 'female'])],
                'timezone' => ['required', 'timezone'],
                'consent' => ['accepted'],
            ],
            2 => [
                'activity' => ['required', Rule::enum(ActivityLevel::class)],
                'occupation' => ['nullable', 'string', 'max:120'],
                'meal_count' => ['nullable', 'integer', 'between:1,12'],
                'coffee_habit' => ['nullable', 'string', 'max:120'],
                'eating_out' => ['nullable', 'string', 'max:120'],
                'work_hours' => ['nullable', 'numeric', 'between:0,24'],
                'sleep_hours' => ['nullable', 'numeric', 'between:0,24'],
                'exercise_habit' => ['nullable', 'string', 'max:120'],
            ],
            3 => [
                'liked_foods' => ['nullable', 'string', 'max:500'],
                'disliked_foods' => ['nullable', 'string', 'max:500'],
                'allergies' => ['nullable', 'string', 'max:500'],
                'excluded_foods' => ['nullable', 'string', 'max:500'],
                'diet' => ['required', Rule::in(['omnivore', 'vegetarian'])],
                'daily_budget' => ['nullable', 'integer', 'between:0,10000000'],
                'prep_minutes' => ['nullable', 'integer', 'between:0,720'],
                'region' => ['nullable', 'string', 'max:100'],
            ],
            4 => ['needs_guidance' => ['required', 'boolean']],
            5 => ['goal' => ['required', Rule::in(['lose', 'gain', 'maintain', 'habits', 'composition'])]],
            default => [],
        };
    }

    public function messages(): array
    {
        return [
            'required' => 'Vui lòng điền thông tin này.',
            'accepted' => 'Bạn cần đồng ý trước khi lưu thông tin sức khỏe.',
            'between' => 'Giá trị phải nằm trong khoảng :min đến :max.',
            'max' => 'Thông tin có thể dài tối đa :max ký tự.',
            'numeric' => 'Vui lòng nhập số.',
            'integer' => 'Vui lòng nhập số nguyên.',
            'in' => 'Vui lòng chọn một giá trị trong danh sách.',
            'date_format' => 'Vui lòng điền ngày hợp lệ.',
            'before_or_equal' => 'Ngày sinh phải là hôm nay hoặc trước hôm nay.',
            'after_or_equal' => 'Công cụ hỗ trợ hồ sơ từ 120 tuổi trở xuống.',
            'timezone' => 'Vui lòng chọn múi giờ hợp lệ.',
        ];
    }
}
