<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class FoodAffiliateProduct extends Model
{
    public const PLATFORMS = ['shopee' => 'Shopee', 'lazada' => 'Lazada', 'tiktok' => 'TikTok Shop', 'other' => 'Nền tảng khác'];

    protected $fillable = ['name', 'ingredient', 'platform', 'url', 'image_path', 'price_vnd', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }

    public static function allowsUrl(string $url, string $platform): bool
    {
        if (! filter_var($url, FILTER_VALIDATE_URL) || preg_match('/[\\\\\x00-\x20\x7f]/', $url)) {
            return false;
        }
        $parts = parse_url($url);
        if ($platform === 'other') {
            return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
                && filled($parts['host'] ?? null) && ! isset($parts['user']) && ! isset($parts['pass']);
        }
        $hosts = [
            'shopee' => ['shopee.vn', 'www.shopee.vn', 's.shopee.vn'],
            'lazada' => ['lazada.vn', 'www.lazada.vn', 's.lazada.vn', 'c.lazada.vn'],
            'tiktok' => ['shop.tiktok.com', 'vt.tiktok.com', 'www.tiktok.com'],
        ];

        return ($parts['scheme'] ?? null) === 'https'
            && ! isset($parts['user']) && ! isset($parts['pass']) && ! isset($parts['port'])
            && in_array(strtolower($parts['host'] ?? ''), $hosts[$platform] ?? [], true);
    }
}
