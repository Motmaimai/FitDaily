<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Nutrition\ActivityLevel;
use App\Domain\Nutrition\HealthAssessmentService;
use App\Http\Requests\EnergyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class EnergyController
{
    public function show(Request $request): Response
    {
        Inertia::encryptHistory();

        return Inertia::render('Energy', ['result' => $request->session()->get('energy_result')]);
    }

    public function calculate(EnergyRequest $request, HealthAssessmentService $service): RedirectResponse
    {
        $data = $request->validated();
        $result = $service->assess(
            (float) $data['weight'],
            (float) $data['height'],
            (int) $data['age'],
            $data['sex'],
            ActivityLevel::from($data['activity']),
            (bool) $data['needs_guidance'],
        );

        return redirect('/cong-cu-nang-luong')->with('energy_result', (array) $result);
    }
}
