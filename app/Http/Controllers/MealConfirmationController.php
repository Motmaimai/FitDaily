<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Nutrition\RecommendationProfile;
use App\Domain\Nutrition\WeeklyMenu;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class MealConfirmationController
{
    public function __invoke(Request $request, RecommendationProfile $profiles, WeeklyMenu $week): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'meal' => ['required', Rule::in(WeeklyMenu::SLOTS)],
            'food' => ['present', 'nullable', 'integer', 'min:1'],
        ]);
        $user = $request->user();
        $profile = $profiles->forUser($user);
        $today = $week->today($user, $profile);
        $start = $week->start($today);
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $data['date'], $today->getTimezone());
        if ($date->lt($start) || $date->gt($today)) {
            throw ValidationException::withMessages(['meal' => 'Bạn có thể xác nhận bữa đã qua hoặc hôm nay trong tuần hiện tại.']);
        }

        $card = null;
        if ($data['food'] !== null) {
            [$ranked, $browse] = $week->options($user, $profile, $start);
            $options = collect($ranked['foods'])->where('meal', $data['meal'])->concat($browse->get($data['meal'], []));
            $card = $options->firstWhere('id', (int) $data['food']);
            if ($card === null) {
                throw ValidationException::withMessages(['meal' => 'Món này không còn trong gợi ý của bữa. Hãy tải lại trang.']);
            }
        }

        DB::transaction(function () use ($user, $week, $data, $card): void {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $key = $week->key($data['meal']);
            if ($card === null) {
                $user->foodDiaries()->where('logged_on', $data['date'])->first()?->items()->where('source_key', $key)->delete();

                return;
            }
            $diary = $user->foodDiaries()->firstOrCreate(['logged_on' => $data['date']]);
            $diary->items()->updateOrCreate(['source_key' => $key], [
                'food_id' => $card['id'], 'meal' => $data['meal'],
                'snapshot' => [...$card['nutrition'], 'name' => $card['name'], 'amount' => $card['grams'], 'unit' => 'g', 'source' => 'Đã ăn theo thực đơn tuần'],
            ]);
        }, attempts: 3);

        return back(303);
    }
}
