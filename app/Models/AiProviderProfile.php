<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class AiProviderProfile extends Model
{
    public const PROVIDERS = ['openai' => 'OpenAI', 'gemini' => 'Google Gemini'];

    protected $fillable = ['name', 'provider', 'model', 'api_key', 'input_price', 'output_price', 'priority', 'enabled'];

    protected $hidden = ['api_key'];

    protected $casts = ['api_key' => 'encrypted', 'enabled' => 'boolean'];

    public static function selected(): ?self
    {
        return self::query()->where('enabled', true)->orderBy('priority')->orderBy('id')->first();
    }
}
