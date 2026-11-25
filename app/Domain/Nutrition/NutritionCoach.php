<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use Illuminate\Support\Facades\Http;
use Throwable;

final class NutritionCoach
{
    public const TOPICS = ['habits' => 'Duy trì thói quen', 'eating_out' => 'Chọn món khi ăn ngoài', 'ingredients' => 'Hiểu nguồn dinh dưỡng'];

    private const TIPS = [
        'habits' => [
            'routine' => 'Chọn món dễ tìm và phù hợp nhịp sinh hoạt của bạn.',
            'portion' => 'Xem khẩu phần tham khảo để hình dung món phù hợp với bữa của bạn.',
            'steady' => 'Sau một bữa khác thường, trở lại bữa ăn cân bằng theo nhịp sinh hoạt của bạn.',
        ],
        'eating_out' => [
            'options' => 'Xem các lựa chọn rau, nguồn đạm và món tinh bột bạn thấy phù hợp trong thực đơn.',
            'sauce' => 'Nếu muốn điều chỉnh khẩu vị, bạn có thể xin để nước sốt riêng.',
            'allergens' => 'Nếu có dị ứng, hỏi nơi bán về thành phần và nguy cơ tiếp xúc chéo.',
        ],
        'ingredients' => [
            'complete' => 'Xem nguyên liệu và khẩu phần trên trang chi tiết món.',
            'unknown' => 'Món có thông tin chưa đầy đủ có thể xem trong kho chung. Hãy kiểm tra nguồn trước khi dùng các chỉ số.',
            'trend' => 'Nếu nhịp sống hay mục tiêu thay đổi, hãy cập nhật hồ sơ để điều chỉnh gợi ý.',
        ],
    ];

    public function configured(): bool
    {
        return filled(config('food_scan.openai.key')) && filled(config('food_scan.coach_model'));
    }

    public function respond(string $topic, bool $useAI): array
    {
        $tips = self::TIPS[$topic];
        $fallback = ['tips' => array_values($tips), 'ai_selected' => false];
        if (! $useAI || ! $this->configured()) {
            return $fallback;
        }

        try {
            $response = Http::withToken(config('food_scan.openai.key'))->connectTimeout(3)->timeout(12)
                ->post(config('food_scan.openai.endpoint'), [
                    'model' => config('food_scan.coach_model'), 'store' => false, 'max_output_tokens' => 300,
                    'input' => 'Choose one or two IDs from the approved suggestions given the topic. Input: '.json_encode([
                        'topic' => $topic, 'suggestions' => $tips,
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'text' => ['format' => [
                        'type' => 'json_schema', 'name' => 'coach_tips', 'strict' => true,
                        'schema' => ['type' => 'object', 'required' => ['ids'], 'additionalProperties' => false, 'properties' => [
                            'ids' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => array_keys($tips)]],
                        ]],
                    ]],
                ])->throw()->json();
            $text = collect($response['output'] ?? [])->flatMap(fn ($message) => $message['content'] ?? [])
                ->firstWhere('type', 'output_text')['text'] ?? '';
            $ids = json_decode($text, true, 16, JSON_THROW_ON_ERROR)['ids'] ?? [];
            if (! is_array($ids) || ! array_is_list($ids) || count($ids) < 1 || count($ids) > 2) {
                return $fallback;
            }
            $selected = [];
            foreach ($ids as $id) {
                if (! is_string($id) || ! isset($tips[$id])) {
                    return $fallback;
                }
                $selected[$id] = $tips[$id];
            }

            return ['tips' => array_values($selected), 'ai_selected' => true];
        } catch (Throwable) {
            return $fallback;
        }
    }
}
