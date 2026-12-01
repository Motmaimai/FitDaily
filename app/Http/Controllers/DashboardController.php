<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Nutrition\CatalogMetrics;
use App\Domain\Nutrition\HealthHistory;
use App\Domain\Nutrition\RecommendationProfile;
use App\Domain\Nutrition\WeeklyMenu;
use App\Models\FoodDiaryItem;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController
{
    public function __invoke(Request $request, RecommendationProfile $profiles, WeeklyMenu $menu, HealthHistory $health): Response
    {
        $filters = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'history_date' => 'nullable|date_format:Y-m-d',
        ]);
        $user = $request->user();
        $profile = $profiles->forUser($user);
        $today = $menu->today($user, $profile);
        $start = $menu->start($today);
        $variant = max(0, min(30, $request->integer('variant')));
        [$ranked, $browseGroups] = $menu->options($user, $profile, $start);
        $pool = collect($ranked['foods'])->groupBy('meal');
        $groups = $menu->groups($pool, $today->dayOfWeekIso - 1 + $variant);
        CatalogMetrics::count('suggestion', $groups->flatten(1)->pluck('slug')->all());
        $month = isset($filters['month'])
            ? CarbonImmutable::createFromFormat('!Y-m', $filters['month'], $today->getTimezone())
            : $today->startOfMonth();
        $calendar = $menu->records($user, $menu->start($month), $month->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY))
            ->get()->groupBy('logged_on')
            ->map(fn ($items) => (object) $items->mapWithKeys(fn (FoodDiaryItem $item) => [$item->meal => $menu->record($item)])->all());
        $week = [];
        foreach (range(0, 6) as $offset) {
            $date = $start->addDays($offset);
            $key = $date->toDateString();
            $week[] = ['date' => $key, 'groups' => (object) $menu->groups($pool->isEmpty() ? $browseGroups : $pool, $variant + $offset)->all()];
        }
        Inertia::encryptHistory();

        return Inertia::render('Dashboard', [
            'result' => $profile['assessment'] ?? null,
            'profile' => $profile === null ? null : array_intersect_key($profile, array_flip(['goal', 'weight', 'height', 'energy', 'energy_low', 'energy_high', 'energy_status'])),
            'recommendations' => $ranked,
            'groups' => (object) $groups->all(),
            'browseGroups' => (object) $browseGroups->all(),
            'variant' => $variant,
            'profileUpdated' => (bool) $request->session()->get('profile_updated'),
            'today' => $today->toDateString(), 'week' => $week,
            'healthEntries' => $health->entries($user, $today, 30),
            'mealCalendar' => (object) $calendar->all(),
            'month' => $month->format('Y-m'),
        ]);
    }
}
