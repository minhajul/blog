<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\SiteSection;
use App\Models\Experience;
use App\Models\Setting;
use Illuminate\View\View;

final class ExperienceController extends Controller
{
    public function __invoke(): View
    {
        abort_unless(Setting::isSectionEnabled(SiteSection::EXPERIENCES), 404);

        $experiences = Experience::query()->timeline()->get();

        return view('frontend.experiences.index', compact('experiences'));
    }
}
