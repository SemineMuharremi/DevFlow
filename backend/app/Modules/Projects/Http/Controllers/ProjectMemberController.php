<?php

namespace App\Modules\Projects\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Http\Requests\AddProjectMemberRequest;
use App\Modules\Projects\Models\Project;
use Illuminate\Http\Request;

class ProjectMemberController extends Controller
{
    public function index(Project $project)
    {
        $this->authorize('view', $project);

        return response()->json([
            'data' => $project->members()->get(['users.id', 'name', 'email', 'avatar_url']),
        ]);
    }

    public function store(AddProjectMemberRequest $request, Project $project)
    {
        $project->members()->syncWithoutDetaching([$request->validated()['user_id']]);

        return response()->json(['message' => 'Member added.'], 201);
    }

    public function destroy(Request $request, Project $project, int $user)
    {
        $this->authorize('manageMembers', $project);

        $project->members()->detach($user);

        return response()->json(['message' => 'Member removed.']);
    }
}
