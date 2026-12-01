<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Food;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class HomeController
{
    public function __invoke(Request $request): Response
    {
        $authenticated = $request->user() !== null;
        $foods = Food::query()->verified()->whereNotIn('slug', Food::RESERVED_SLUGS)
            ->whereNotNull('energy')->where('kind', 'dish')
            ->orderByRaw('CASE WHEN image_path IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('id')->limit(4)->get(['id', 'slug', 'name', 'energy', 'basis', 'image_path']);

        return Inertia::render('Home', [
            'authenticated' => $authenticated,
            'landingTitle' => config('brand.home_title'),
            'landingMarkup' => view('landing.content', compact('authenticated', 'foods'))->render(),
        ]);
    }
}
