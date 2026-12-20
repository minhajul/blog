<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Experience;
use Illuminate\View\View;

final class ExperienceController extends Controller
{
    public function __invoke(): View
    {
        $experiences = Experience::query()->timeline()->get();

        return view('frontend.experiences.index', compact('experiences'));
    }
}
