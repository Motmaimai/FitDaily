<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\FoodScan\MealScans;
use App\Domain\FoodScan\ScanReport;
use App\Domain\Nutrition\FeatureAccess;
use App\Domain\Nutrition\RecommendationProfile;
use App\Models\FoodScan;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class MealScanController
{
    public function index(Request $request, MealScans $scans): Response
    {
        Inertia::encryptHistory();

        return Inertia::render('MealScan', ['mode' => 'upload', 'quota' => $scans->quota($request->user())]);
    }

    public function history(Request $request, MealScans $scans): Response
    {
        $input = $request->validate(['status' => 'nullable|in:pending,processing,complete,failed,non_food']);
        $records = $scans->history($request->user())->when($input['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('created_at')->latest('id')->paginate(12, ['id', 'provider', 'status', 'result', 'created_at'])->withQueryString()
            ->through(fn (FoodScan $scan) => ['id' => $scan->id, 'status' => $scan->status, 'date' => $scan->created_at->toISOString(),
                'meal' => $scan->result['meal'] ?? null, 'energy' => $scan->result['totals']['energy'] ?? null, 'demo' => $scan->provider === 'demo']);
        Inertia::encryptHistory();

        return Inertia::render('MealScan', ['mode' => 'history', 'history' => $records, 'status' => $input['status'] ?? '']);
    }

    public function store(Request $request, MealScans $scans, FeatureAccess $access): RedirectResponse
    {
        $user = $request->user();
        abort_unless($access->limit($user, 'scan_monthly') > 0 || $access->limit($user, 'scan_daily') > 0, 403);
        $input = $request->validate(['image' => 'required|file|mimetypes:image/jpeg,image/png,image/webp|max:10240',
            'key' => 'required|uuid', 'consent' => 'accepted', 'provider' => 'nullable|in:openai,gemini']);
        $scan = $scans->submit($user, $input['image'], $input['key'], $input['provider'] ?? null);

        return redirect('/phan-tich-bua-an/'.$scan->id, 303);
    }

    public function show(Request $request, int $scan, MealScans $scans, RecommendationProfile $profiles): Response
    {
        $record = $scans->history($request->user())->select(['id', 'provider', 'status', 'result', 'feedback', 'created_at'])
            ->selectRaw('image IS NOT NULL AS has_image')->findOrFail($scan);
        $target = $record->status === 'complete' ? ($profiles->forUser($request->user())['energy'] ?? null) : null;
        Inertia::encryptHistory();

        return Inertia::render('MealScan', ['mode' => 'result', 'scan' => [
            'id' => $record->id, 'status' => $record->status, 'result' => $record->result,
            'image' => $record->has_image ? '/phan-tich-bua-an/'.$record->id.'/anh' : null,
            'date' => $record->created_at->toISOString(),
            'target' => $target, 'feedback' => $record->feedback,
            'demo' => $record->provider === 'demo',
        ]]);
    }

    public function feedback(Request $request, int $scan, MealScans $scans): RedirectResponse
    {
        $data = $request->validate(['feedback' => 'required|in:wrong_dish,wrong_portion,other']);
        $record = $scans->history($request->user())->where('status', 'complete')->findOrFail($scan);
        $scans->history($request->user())->whereKey($record->id)->update($data);

        return redirect('/phan-tich-bua-an/'.$record->id, 303);
    }

    public function image(Request $request, int $scan, MealScans $scans): HttpResponse
    {
        $image = $scans->history($request->user())->findOrFail($scan)->image;
        abort_unless($image, 404);

        return response(base64_decode($image, true), 200, [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, int $scan, MealScans $scans): RedirectResponse
    {
        $scans->remove($scans->history($request->user())->findOrFail($scan));

        return redirect('/phan-tich-bua-an/lich-su', 303);
    }

    public function report(Request $request, FeatureAccess $access, ScanReport $reports): Response
    {
        $enabled = $access->limit($request->user(), 'scan_reports') > 0;
        $input = $request->validate(['period' => 'nullable|in:today,week,month,30,custom',
            'from' => 'required_if:period,custom|nullable|date_format:Y-m-d',
            'to' => 'required_if:period,custom|nullable|date_format:Y-m-d|after_or_equal:from']);
        $period = $input['period'] ?? 'week';
        $today = now('Asia/Ho_Chi_Minh')->toImmutable()->startOfDay();
        $start = match ($period) {
            'today' => $today, 'month' => $today->startOfMonth(), '30' => $today->subDays(29), default => $today->subDays(6),
        };
        $end = $today->addDay();
        if ($period === 'custom') {
            $start = CarbonImmutable::parse($input['from'], 'Asia/Ho_Chi_Minh')->startOfDay();
            $end = CarbonImmutable::parse($input['to'], 'Asia/Ho_Chi_Minh')->startOfDay()->addDay();
            if ($end->gt($today->addDay()) || $start->diffInDays($end) > 90) {
                throw ValidationException::withMessages(['to' => 'Chọn tối đa 90 ngày, đến hôm nay hoặc sớm hơn.']);
            }
        }
        Inertia::encryptHistory();

        return Inertia::render('MealScan', ['mode' => 'report', 'period' => $period,
            'range' => ['from' => $start->toDateString(), 'to' => $end->subDay()->toDateString(), 'today' => $today->toDateString()],
            'report' => $enabled ? $reports->summarize($request->user(), $start, $end) : null]);
    }
}
