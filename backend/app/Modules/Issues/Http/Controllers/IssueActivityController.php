<?php

namespace App\Modules\Issues\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Issues\Models\Issue;
use App\Modules\Projects\Models\Project;
use App\Support\Activity\ActivityLog;
use App\Support\Activity\Http\ActivityLogResource;
use Illuminate\Http\Request;

class IssueActivityController extends Controller
{
    public function index(Request $request, Project $project, Issue $issue)
    {
        abort_if($issue->project_id !== $project->id, 404);
        $this->authorize('view', $issue);

        $activity = ActivityLog::where('subject_type', $issue->getMorphClass())
            ->where('subject_id', $issue->id)
            ->orderByDesc('created_at')
            ->paginate(min((int) $request->integer('per_page', 25), 100));

        return ActivityLogResource::collection($activity);
    }
}
