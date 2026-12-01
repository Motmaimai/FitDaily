<?php

declare(strict_types=1);

namespace App\Domain\FoodScan;

use App\Domain\Nutrition\FeatureAccess;
use App\Jobs\AnalyzeMealPhoto;
use App\Models\AiProviderProfile;
use App\Models\FoodScan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class MealScans
{
    public const RIGHTS = ['scan_monthly', 'scan_daily', 'scan_reports'];

    public function __construct(private FeatureAccess $access, private MealAnalysisProvider $provider) {}

    public function history(User $user): Builder
    {
        return $user->foodScans()->where('version', 2)->whereNull('hidden_at')->getQuery();
    }

    public function quota(User $user): array
    {
        return [...$this->usage($user), ...$this->configuration(AiProviderProfile::selected())];
    }

    public function configuration(?AiProviderProfile $profile): array
    {
        $provider = $profile?->provider ?? 'openai';

        return ['provider' => $provider, 'providerName' => AiProviderProfile::PROVIDERS[$provider],
            'configured' => $profile ? extension_loaded('gd') : $this->provider->configured()];
    }

    private function usage(User $user): array
    {
        $daily = $this->access->limit($user, 'scan_daily');
        $limit = $daily > 0 ? $daily : $this->access->limit($user, 'scan_monthly');
        $local = now('Asia/Ho_Chi_Minh')->toImmutable();
        $start = $daily > 0 ? $local->startOfDay() : $local->startOfMonth();
        $end = $daily > 0 ? $start->addDay() : $start->addMonth();
        $counts = $user->foodScans()->where('version', 2)
            ->where('created_at', '>=', $start->utc())->where('created_at', '<', $end->utc())
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $used = (int) ($counts['complete'] ?? 0);
        $reserved = (int) ($counts['pending'] ?? 0) + (int) ($counts['processing'] ?? 0);

        return ['limit' => $limit, 'used' => $used, 'reserved' => $reserved, 'remaining' => max(0, $limit - $used - $reserved),
            'resetsAt' => $end->toISOString(), 'period' => $daily > 0 ? 'daily' : 'monthly'];
    }

    public function submit(User $user, UploadedFile $image, string $key, ?string $consentedProvider = null): FoodScan
    {
        $lookup = $user->foodScans()->where('version', 2)->where('idempotency_key', $key);
        [$scan, $created] = DB::transaction(function () use ($user, $image, $key, $lookup, $consentedProvider): array {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $existing = $lookup->first();
            if ($existing) {
                abort_if($existing->hidden_at, 404);

                return [$existing, false];
            }
            $profile = AiProviderProfile::selected();
            $quota = [...$this->usage($user), ...$this->configuration($profile)];
            abort_if($quota['limit'] < 1, 403);
            if (! $quota['configured'] || $quota['remaining'] < 1) {
                throw ValidationException::withMessages(['image' => $quota['configured'] ? 'Bạn đã hết lượt phân tích trong kỳ này.' : 'Dịch vụ phân tích ảnh chưa sẵn sàng.']);
            }

            if (($consentedProvider ?? 'openai') !== $quota['provider']) {
                throw ValidationException::withMessages(['consent' => 'Nhà cung cấp AI đã thay đổi. Hãy tải lại trang và xác nhận lại.']);
            }

            return [$user->foodScans()->create(['version' => 2, 'idempotency_key' => $key, 'provider' => $quota['provider'],
                'ai_profile_id' => $profile?->id, 'model' => $profile?->model ?? config('food_scan.model'), 'plan_code' => $this->access->plan($user)->code,
                'image' => MealImage::normalize($image), 'status' => 'pending']), true];
        }, 3);
        if ($created) {
            try {
                AnalyzeMealPhoto::dispatch($scan->id)->onQueue('food-scan');
            } catch (Throwable) {
                FoodScan::query()->whereKey($scan->id)->where('status', 'pending')->update(['status' => 'failed', 'failure_code' => 'queue']);
            }
        }

        return $scan;
    }

    public function process(int $id): void
    {
        $query = FoodScan::query()->whereKey($id)->where('version', 2)->whereNull('hidden_at');
        if (! (clone $query)->where('status', 'pending')->update(['status' => 'processing'])) {
            return;
        }
        $scan = $query->first();
        if (! $scan) {
            return;
        }
        $started = hrtime(true);
        $attributes = ['status' => 'failed', 'failure_code' => 'provider'];
        try {
            $user = User::query()->find($scan->user_id);
            $profile = $scan->ai_profile_id ? AiProviderProfile::query()->find($scan->ai_profile_id) : null;
            $ready = $scan->ai_profile_id
                ? ($profile?->enabled && $profile->provider === $scan->provider && $profile->model === $scan->model)
                : ($scan->provider === 'openai' && $this->provider->configured());
            if ($user && ! $user->locked_at && $ready && $this->usage($user)['limit'] > 0 && $scan->image) {
                $reply = $this->provider->analyze($scan->image, $scan->model, $profile);
                $attributes = ['status' => $reply['failure'] ? 'failed' : ($reply['result'] ? 'complete' : 'non_food'), 'failure_code' => $reply['failure'],
                    'result' => $reply['result'], 'input_tokens' => $reply['input'], 'output_tokens' => $reply['output'],
                    'estimated_cost_microusd' => $this->cost($reply, $profile)];
            } else {
                $attributes['failure_code'] = 'unavailable';
            }
        } catch (ConnectionException) {
            $attributes['failure_code'] = 'provider_connection';
        } catch (Throwable) {
            // Provider exceptions may contain the request body. Only store a fixed failure code.
        }
        $attributes['processing_ms'] = (int) round((hrtime(true) - $started) / 1_000_000);
        $scan->fill($attributes);
        $query->where('status', 'processing')->update($scan->getDirty());
    }

    public function remove(FoodScan $scan): void
    {
        DB::transaction(function () use ($scan): void {
            $record = FoodScan::query()->lockForUpdate()->findOrFail($scan->id);
            $record->update(['hidden_at' => now(), 'image' => null, 'result' => null, 'feedback' => null,
                'status' => in_array($record->status, ['pending', 'processing'], true) ? 'failed' : $record->status]);
        });
    }

    private function cost(array $reply, ?AiProviderProfile $profile): ?int
    {
        $input = $profile ? $profile->input_price : config('food_scan.input_usd_per_million');
        $output = $profile ? $profile->output_price : config('food_scan.output_usd_per_million');
        if (! is_numeric($input) || ! is_numeric($output) || $input < 0 || $output < 0 || $reply['input'] === null || $reply['output'] === null) {
            return null;
        }

        return (int) round($input * $reply['input'] + $output * $reply['output']);
    }
}
