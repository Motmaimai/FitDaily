<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#356b4f">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/icons/calo-mark.svg">
    <link rel="apple-touch-icon" href="/icons/calo-192.png">
    @php
        $path = request()->getPathInfo();
        $food = $page['props']['food'] ?? null;
        $origin = rtrim(config('brand.url'), '/');
        $mealTitles = ['/mon-an/bua-sang' => 'Món ăn sáng', '/mon-an/bua-trua' => 'Món ăn trưa', '/mon-an/bua-toi' => 'Món ăn tối'];
        $publicCatalog = $path === '/mon-an' || isset($mealTitles[$path]);
        $public = $publicCatalog || in_array($path, ['/', '/cong-cu-nang-luong'], true)
            || ($food && !str_starts_with($food['slug'], 'fitdaily-demo-'));
        $description = $path === '/' ? config('brand.home_description') : (($food['description'] ?? null) ?: config('brand.description'));
        $imagePath = filled($food['image'] ?? null) ? parse_url($food['image'], PHP_URL_PATH) : null;
        $image = $origin.($imagePath ?: '/images/vietnamese-meal-1200.webp');
        $recipe = $page['props']['recipe'] ?? null;
        $recipeSchema = null;
        if ($public && $food && $imagePath && filled($recipe['instructions'] ?? null) && !empty($recipe['ingredients'])) {
            $recipeSchema = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Recipe',
                'name' => $food['name'],
                'image' => $image,
                'description' => $food['description'] ?? null,
                'prepTime' => empty($recipe['prep_minutes']) ? null : 'PT'.$recipe['prep_minutes'].'M',
                'cookTime' => empty($recipe['cook_minutes']) ? null : 'PT'.$recipe['cook_minutes'].'M',
                'recipeYield' => $recipe['serves'] ?? null,
                'recipeIngredient' => collect($recipe['ingredients'])->map(fn ($item) => trim(($item['amount'] ?? '').' '.($item['unit'] ?? '').' '.$item['name']))->all(),
                'recipeInstructions' => [['@type' => 'HowToStep', 'text' => $recipe['instructions']]],
            ]);
        }
        $title = match ($path) {
            '/' => config('brand.home_title').' · '.config('brand.name'),
            '/cong-cu-nang-luong' => 'Tính BMI, BMR và TDEE · '.config('brand.name'),
            '/mon-an' => 'Bảng calo món ăn Việt Nam · '.config('brand.name'),
            default => isset($mealTitles[$path]) || $food ? ($mealTitles[$path] ?? $food['name']).' · '.config('brand.name') : config('brand.name'),
        };
    @endphp
    <title inertia>{{ $title }}</title>
    <meta name="description" content="{{ $public ? $description : config('brand.name') }}">
    @if ($public)
        <link rel="canonical" href="{{ $origin.$path }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('brand.name') }}">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ $origin.$path }}">
        <meta property="og:image" content="{{ $image }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $title }}">
        <meta name="twitter:description" content="{{ $description }}">
        <meta name="twitter:image" content="{{ $image }}">
    @else
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if ($recipeSchema)
        <script type="application/ld+json">{!! json_encode($recipeSchema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endif
    @if ($path === '/')
        <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => config('brand.name'), 'url' => $origin, 'inLanguage' => 'vi'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endif
    @viteReactRefresh
    @vite('resources/js/app.tsx')
    @inertiaHead
</head>
<body>
    @if ($public && ($food || $publicCatalog))
        <noscript>
            <main>
                <h1>{{ $food['name'] ?? ($mealTitles[$path] ?? 'Khám phá món ăn') }}</h1>
                @if ($food)
                    <p>{{ $description }}</p>
                    @if ($food['energy'] !== null)
                        <p>{{ $food['energy'] }} kcal / 100 {{ $food['basis'] }}</p>
                    @endif
                    @if ($recipe)
                        <p>{{ $recipe['instructions'] }}</p>
                    @endif
                @else
                    <ul>
                        @foreach (data_get($page, 'props.foods.data', []) as $entry)
                            <li><a href="{{ route('catalog.show', $entry['slug']) }}">{{ $entry['name'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </main>
        </noscript>
    @endif
    @if ($path === '/' && isset($page['props']['landingMarkup']))
        {{-- The same escaped Blade output is used for the first response and subsequent Inertia visits. --}}
        @if (config('inertia.use_script_element_for_initial_page'))
            <script data-page="app" type="application/json">{!! json_encode($page, JSON_HEX_TAG) !!}</script>
            <div id="app">{!! $page['props']['landingMarkup'] !!}</div>
        @else
            <div id="app" data-page="{{ json_encode($page) }}">{!! $page['props']['landingMarkup'] !!}</div>
        @endif
    @else
        @inertia
    @endif
</body>
</html>
