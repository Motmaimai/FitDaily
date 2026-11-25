<?php

declare(strict_types=1);

namespace App\Http\Requests;

final class SaveHealthProfileRequest extends EnergyRequest
{
    public function rules(): array
    {
        $rules = [...parent::rules(), 'consent' => ['accepted'],
            'diet' => ['sometimes', 'in:omnivore,vegetarian'],
            'allergies' => ['sometimes', 'nullable', 'string', 'max:500'],
            'liked_foods' => ['sometimes', 'nullable', 'string', 'max:500'],
            'disliked_foods' => ['sometimes', 'nullable', 'string', 'max:500'],
            'excluded_foods' => ['sometimes', 'nullable', 'string', 'max:500'],
            'daily_budget' => ['sometimes', 'nullable', 'integer', 'between:0,10000000'],
            'prep_minutes' => ['sometimes', 'nullable', 'integer', 'between:0,720'],
        ];
        $rules['age'] = ['required', 'integer', 'between:1,120'];
        if (isset($this->user()->healthProfile()->first()?->metrics['birth_date'])) {
            $rules['age'] = ['exclude'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [...parent::messages(), 'consent.accepted' => 'Bạn cần đồng ý trước khi lưu hồ sơ sức khỏe.'];
    }
}
