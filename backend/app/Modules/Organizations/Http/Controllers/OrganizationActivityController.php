<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationMembershipService;
use App\Support\Activity\ActivityLog;
use App\Support\Activity\Http\ActivityLogResource;
use Illuminate\Http\Request;

/**
 * Org-wide activity feed — added for Phase 3's Dashboard/Collaboration
 * screens (docs/12-decisions-and-risks.md). activity_logs already carries
 * organization_id, so this is a thin read over existing data; no new
 * writes or module coupling introduced.
 */
class OrganizationActivityController extends Controller
{
    public function index(Request $request, Organization $organization, OrganizationMembershipService $memberships)
    {
        abort_unless($memberships->isMember($request->user(), $organization), 403);

        $activity = ActivityLog::where('organization_id', $organization->id)
            ->orderByDesc('created_at')
            ->paginate(min((int) $request->integer('per_page', 25), 100));

        return ActivityLogResource::collection($activity);
    }
}
