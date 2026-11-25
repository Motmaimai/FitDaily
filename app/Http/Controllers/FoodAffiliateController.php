<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\FoodAffiliateProduct;
use Illuminate\Http\RedirectResponse;

final class FoodAffiliateController
{
    public function __invoke(int $product): RedirectResponse
    {
        $record = FoodAffiliateProduct::query()->where('active', true)
            ->whereHas('food', fn ($query) => $query->verified())->findOrFail($product);
        abort_unless(FoodAffiliateProduct::allowsUrl($record->url, $record->platform), 404);
        $record->increment('click_count');

        return redirect()->away($record->url, 302, ['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
    }
}
