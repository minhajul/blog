<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\SiteSection;
use App\Models\Project;
use App\Models\Setting;

final class ProjectController extends Controller
{
    public function __invoke()
    {
        abort_unless(Setting::isSectionEnabled(SiteSection::PROJECTS), 404);

        $projects = Project::query()->latest()->get();

        return view('frontend.projects.index', compact('projects'));
    }
}
