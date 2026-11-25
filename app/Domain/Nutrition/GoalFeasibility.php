<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

enum GoalFeasibility: string
{
    case ReviewRequired = 'review_required';
    case OutsidePlanningLimits = 'outside_planning_limits';
    case WithinPlanningLimits = 'within_planning_limits';
}
