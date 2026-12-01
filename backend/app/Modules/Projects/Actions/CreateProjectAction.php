<?php

namespace App\Modules\Projects\Actions;

use App\Models\User;
use App\Modules\Analytics\Services\AnalyticsCache;
use App\Modules\Projects\Models\Project;
use Illuminate\Support\Facades\DB;

class CreateProjectAction
{
    public function __construct(private AnalyticsCache $analyticsCache) {}

    public function execute(int $organizationId, User $creator, array $data): Project
    {
        return DB::transaction(function () use ($organizationId, $creator, $data) {
            $project = Project::create([
                'organization_id' => $organizationId,
                'name' => $data['name'],
                'key' => strtoupper($data['key']),
                'description' => $data['description'] ?? null,
                'is_restricted' => $data['is_restricted'] ?? false,
                'created_by' => $creator->id,
            ]);

            $project->members()->attach($creator->id);

            $this->analyticsCache->forgetOrganizationOverview($organizationId);

            return $project;
        });
    }
}
