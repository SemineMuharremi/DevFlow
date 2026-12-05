<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Issues\Actions\AddIssueDependencyAction;
use App\Modules\Issues\Actions\CreateIssueAction;
use App\Modules\Issues\DependencyType;
use App\Modules\Issues\IssueType;
use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssuePriority;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Issues\Models\Label;
use App\Modules\Collaboration\Actions\CreateCommentAction;
use App\Modules\Organizations\Actions\CreateOrganizationAction;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Actions\CreateProjectAction;
use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Actions\AddIssueToSprintAction;
use App\Modules\Sprints\Actions\CloseSprintAction;
use App\Modules\Sprints\Actions\CreateSprintAction;
use App\Modules\Sprints\Actions\StartSprintAction;
use App\Modules\Sprints\Models\Sprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Realistic demo dataset for manual QA and screenshots — "DevFlow Technologies".
 *
 * Deliberately NOT wired into DatabaseSeeder::run() and guarded against the
 * production environment: this is a dev-only convenience, never part of a
 * real deploy's migration/seed step.
 *
 * Every write goes through the same Actions/Services the real API uses
 * (CreateOrganizationAction, CreateProjectAction, CreateIssueAction, ...),
 * not raw fixture inserts — so the seeded data exercises the same
 * validation, tenant scoping, and side effects (activity log entries,
 * default status/priority seeding, notification dispatch) a real user's
 * actions would.
 *
 * Idempotent: if "DevFlow Technologies" already exists, the whole run is a
 * no-op. Run again after `php artisan migrate:fresh` to reset the demo
 * environment from scratch.
 *
 * Run with: php artisan db:seed --class="Database\Seeders\DemoSeeder"
 */
class DemoSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'DemoPass123!';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoSeeder refuses to run in the production environment.');

            return;
        }

        if (Organization::where('slug', 'devflow-technologies')->exists()) {
            $this->command?->info('Demo data already present (DevFlow Technologies exists) — skipping.');

            return;
        }

        // Notification dispatch goes through the queue in normal operation; force it
        // to run inline for this seeder run only, so demo notifications are visible
        // immediately without needing a queue worker running.
        config(['queue.default' => 'sync']);

        $users = $this->createUsers();
        $organization = $this->createOrganization($users['owner']);
        $this->addMembers($organization, $users);

        [$statuses, $priorities] = $this->referenceData($organization);
        $labels = $this->createLabels($organization);

        $platform = app(CreateProjectAction::class)->execute($organization->id, $users['owner'], [
            'name' => 'Platform Core',
            'key' => 'PLAT',
            'description' => 'Core backend platform: auth, API, and shared infrastructure.',
        ]);
        $mobile = app(CreateProjectAction::class)->execute($organization->id, $users['owner'], [
            'name' => 'Mobile App',
            'key' => 'MOB',
            'description' => 'Customer-facing iOS/Android app.',
        ]);

        foreach ([$platform, $mobile] as $project) {
            foreach ($users as $user) {
                $project->members()->syncWithoutDetaching([$user->id]);
            }
        }

        $platformIssues = $this->seedPlatformIssues($platform, $users, $statuses, $priorities, $labels);
        $mobileIssues = $this->seedMobileIssues($mobile, $users, $statuses, $priorities, $labels);

        $this->seedSprints($platform, $platformIssues);
        $this->seedSprints($mobile, $mobileIssues, mobileStyle: true);

        $this->seedComments($platformIssues, $mobileIssues, $users);

        $this->command?->info('Demo data seeded: organization "DevFlow Technologies" with 6 users, 2 projects, '
            .(count($platformIssues) + count($mobileIssues)).' issues, sprints, and comments/notifications.');
    }

    /** @return array<string, User> keyed by role slug for readability below */
    private function createUsers(): array
    {
        $make = fn (string $name, string $email) => User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => self::DEMO_PASSWORD,
                'email_verified_at' => now(),
            ]
        );

        return [
            'owner' => $make('Elena Vasquez', 'owner@devflow.test'),
            'admin' => $make('Marcus Chen', 'admin@devflow.test'),
            'pm' => $make('Priya Sharma', 'pm@devflow.test'),
            'dev' => $make('Jordan Reyes', 'dev@devflow.test'),
            'dev2' => $make('Sam Okafor', 'dev2@devflow.test'),
            'viewer' => $make('Taylor Kim', 'viewer@devflow.test'),
        ];
    }

    private function createOrganization(User $owner): Organization
    {
        return app(CreateOrganizationAction::class)->execute($owner, [
            'name' => 'DevFlow Technologies',
            'slug' => 'devflow-technologies',
        ]);
    }

    /** @param array<string, User> $users */
    private function addMembers(Organization $organization, array $users): void
    {
        // Mirrors the exact write AcceptInvitationAction performs — the owner
        // membership already exists from CreateOrganizationAction.
        $roles = [
            'admin' => OrganizationRole::Admin,
            'pm' => OrganizationRole::ProjectManager,
            'dev' => OrganizationRole::Developer,
            'dev2' => OrganizationRole::Developer,
            'viewer' => OrganizationRole::Viewer,
        ];

        foreach ($roles as $key => $role) {
            OrganizationMember::create([
                'organization_id' => $organization->id,
                'user_id' => $users[$key]->id,
                'role' => $role,
            ]);
        }
    }

    /** @return array{0: array<string, IssueStatus>, 1: array<string, IssuePriority>} */
    private function referenceData(Organization $organization): array
    {
        // Created by SeedDefaultReferenceData when CreateOrganizationAction fired
        // OrganizationCreated above.
        $statuses = IssueStatus::where('organization_id', $organization->id)->get()->keyBy('name');
        $priorities = IssuePriority::where('organization_id', $organization->id)->get()->keyBy('name');

        return [$statuses->all(), $priorities->all()];
    }

    /** @return array<string, Label> */
    private function createLabels(Organization $organization): array
    {
        $defs = [
            'Bug' => '#ef4444',
            'Feature' => '#3b82f6',
            'Enhancement' => '#8b5cf6',
            'Documentation' => '#10b981',
            'Tech Debt' => '#f59e0b',
        ];

        $labels = [];
        foreach ($defs as $name => $color) {
            $labels[$name] = Label::create([
                'organization_id' => $organization->id,
                'name' => $name,
                'color' => $color,
            ]);
        }

        return $labels;
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, IssueStatus>  $statuses
     * @param  array<string, IssuePriority>  $priorities
     * @param  array<string, Label>  $labels
     * @return array<string, Issue> keyed by a short mnemonic for cross-referencing (dependencies/sprints/comments)
     */
    private function seedPlatformIssues(Project $project, array $users, array $statuses, array $priorities, array $labels): array
    {
        $create = app(CreateIssueAction::class);
        $issues = [];

        $issues['auth_design'] = $create->execute($project, $users['owner'], [
            'title' => 'Design authentication flow',
            'description' => 'Define the Sanctum SPA cookie-session flow, including CSRF bootstrap and session lifetime.',
            'type' => IssueType::Story->value,
            'status_id' => $statuses['Done']->id,
            'priority_id' => $priorities['High']->id,
            'assignee_id' => $users['dev']->id,
        ]);

        $issues['jwt_refresh'] = $create->execute($project, $users['pm'], [
            'title' => 'Implement JWT refresh tokens',
            'description' => 'Add refresh-token rotation for long-lived sessions.',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['In Progress']->id,
            'priority_id' => $priorities['High']->id,
            'assignee_id' => $users['dev']->id,
        ]);

        $issues['memory_leak'] = $create->execute($project, $users['admin'], [
            'title' => 'Fix memory leak in worker queue',
            'description' => 'Queue workers grow unbounded memory under sustained load — suspected unreleased Eloquent model references.',
            'type' => IssueType::Bug->value,
            'status_id' => $statuses['In Progress']->id,
            'priority_id' => $priorities['Urgent']->id,
            'assignee_id' => $users['dev2']->id,
            'label_ids' => [$labels['Bug']->id],
        ]);

        $issues['cicd'] = $create->execute($project, $users['admin'], [
            'title' => 'Set up CI/CD pipeline',
            'description' => 'GitHub Actions: dependency audit, test suite, type-check, build.',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['Done']->id,
            'priority_id' => $priorities['Medium']->id,
            'assignee_id' => $users['admin']->id,
        ]);

        $issues['rate_limit'] = $create->execute($project, $users['pm'], [
            'title' => 'API rate limiting',
            'description' => 'Per-endpoint rate limits for general, auth, and AI traffic.',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['To Do']->id,
            'priority_id' => $priorities['Medium']->id,
            'assignee_id' => $users['dev2']->id,
        ]);

        $issues['db_pooling'] = $create->execute($project, $users['owner'], [
            'title' => 'Database connection pooling',
            'description' => 'Evaluate PgBouncer for the Postgres production deployment.',
            'type' => IssueType::Epic->value,
            'status_id' => $statuses['Backlog']->id,
            'priority_id' => $priorities['Low']->id,
        ]);

        $issues['db_pooling_research'] = $create->execute($project, $users['owner'], [
            'title' => 'Research pooling libraries',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['To Do']->id,
            'priority_id' => $priorities['Low']->id,
            'assignee_id' => $users['dev']->id,
            'parent_issue_id' => $issues['db_pooling']->id,
        ]);

        $issues['db_pooling_benchmark'] = $create->execute($project, $users['owner'], [
            'title' => 'Benchmark pool sizes',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['Backlog']->id,
            'priority_id' => $priorities['Low']->id,
            'assignee_id' => $users['dev2']->id,
            'parent_issue_id' => $issues['db_pooling']->id,
        ]);

        $issues['api_docs'] = $create->execute($project, $users['pm'], [
            'title' => 'Write API documentation',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['To Do']->id,
            'priority_id' => $priorities['Low']->id,
            'assignee_id' => $users['pm']->id,
            'label_ids' => [$labels['Documentation']->id],
        ]);

        $issues['legacy_middleware'] = $create->execute($project, $users['admin'], [
            'title' => 'Refactor legacy auth middleware',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['Cancelled']->id,
            'priority_id' => $priorities['Low']->id,
            'label_ids' => [$labels['Tech Debt']->id],
        ]);

        $issues['redis_cache'] = $create->execute($project, $users['pm'], [
            'title' => 'Add Redis caching layer',
            'description' => 'Cache analytics endpoints with explicit per-entity invalidation.',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['In Progress']->id,
            'priority_id' => $priorities['High']->id,
            'assignee_id' => $users['dev']->id,
            'label_ids' => [$labels['Feature']->id],
        ]);

        app(AddIssueDependencyAction::class)->execute($issues['jwt_refresh'], $issues['auth_design'], DependencyType::Blocks);
        app(AddIssueDependencyAction::class)->execute($issues['rate_limit'], $issues['jwt_refresh'], DependencyType::Blocks);

        return $issues;
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, IssueStatus>  $statuses
     * @param  array<string, IssuePriority>  $priorities
     * @param  array<string, Label>  $labels
     * @return array<string, Issue>
     */
    private function seedMobileIssues(Project $project, array $users, array $statuses, array $priorities, array $labels): array
    {
        $create = app(CreateIssueAction::class);
        $issues = [];

        $issues['onboarding'] = $create->execute($project, $users['pm'], [
            'title' => 'Design onboarding screens',
            'type' => IssueType::Story->value,
            'status_id' => $statuses['Done']->id,
            'priority_id' => $priorities['Medium']->id,
            'assignee_id' => $users['pm']->id,
        ]);

        $issues['push_notifications'] = $create->execute($project, $users['pm'], [
            'title' => 'Implement push notifications',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['In Progress']->id,
            'priority_id' => $priorities['High']->id,
            'assignee_id' => $users['dev2']->id,
        ]);

        $issues['ios_crash'] = $create->execute($project, $users['admin'], [
            'title' => 'Fix crash on iOS 18',
            'description' => 'Reported crash on launch for devices running iOS 18 beta.',
            'type' => IssueType::Bug->value,
            'status_id' => $statuses['To Do']->id,
            'priority_id' => $priorities['Urgent']->id,
            'assignee_id' => $users['dev']->id,
            'label_ids' => [$labels['Bug']->id],
        ]);

        $issues['dark_mode'] = $create->execute($project, $users['pm'], [
            'title' => 'Dark mode support',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['Backlog']->id,
            'priority_id' => $priorities['Low']->id,
            'label_ids' => [$labels['Feature']->id],
        ]);

        $issues['offline_sync'] = $create->execute($project, $users['owner'], [
            'title' => 'Offline sync',
            'type' => IssueType::Epic->value,
            'status_id' => $statuses['In Progress']->id,
            'priority_id' => $priorities['High']->id,
            'assignee_id' => $users['dev2']->id,
        ]);

        $issues['local_cache'] = $create->execute($project, $users['owner'], [
            'title' => 'Local cache layer',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['In Progress']->id,
            'priority_id' => $priorities['High']->id,
            'assignee_id' => $users['dev2']->id,
            'parent_issue_id' => $issues['offline_sync']->id,
        ]);

        $issues['store_listing'] = $create->execute($project, $users['pm'], [
            'title' => 'App store listing copy',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['To Do']->id,
            'priority_id' => $priorities['Low']->id,
            'assignee_id' => $users['pm']->id,
        ]);

        $issues['accessibility'] = $create->execute($project, $users['admin'], [
            'title' => 'Accessibility audit',
            'type' => IssueType::Task->value,
            'status_id' => $statuses['Backlog']->id,
            'priority_id' => $priorities['Medium']->id,
        ]);

        return $issues;
    }

    /** @param array<string, Issue> $issues */
    private function seedSprints(Project $project, array $issues, bool $mobileStyle = false): void
    {
        $createSprint = app(CreateSprintAction::class);
        $startSprint = app(StartSprintAction::class);
        $closeSprint = app(CloseSprintAction::class);
        $addToSprint = app(AddIssueToSprintAction::class);

        if (! $mobileStyle) {
            // Platform Core: one completed sprint, one active.
            $sprint1 = $createSprint->execute($project, [
                'name' => 'Sprint 1 - Foundation',
                'goal' => 'Ship authentication and CI/CD.',
                'starts_on' => Carbon::now()->subWeeks(3)->toDateString(),
                'ends_on' => Carbon::now()->subWeek()->toDateString(),
            ]);
            $startSprint->execute($sprint1);
            foreach (['auth_design', 'cicd'] as $key) {
                $addToSprint->execute($sprint1, $issues[$key]);
            }
            $closeSprint->execute($sprint1->refresh());

            $sprint2 = $createSprint->execute($project, [
                'name' => 'Sprint 2 - Hardening',
                'goal' => 'Rate limiting, caching, and the worker memory leak.',
                'starts_on' => Carbon::now()->subDays(3)->toDateString(),
                'ends_on' => Carbon::now()->addDays(11)->toDateString(),
            ]);
            $startSprint->execute($sprint2);
            foreach (['jwt_refresh', 'memory_leak', 'rate_limit', 'redis_cache'] as $key) {
                $addToSprint->execute($sprint2, $issues[$key]);
            }

            return;
        }

        // Mobile App: a single active sprint.
        $sprint = $createSprint->execute($project, [
            'name' => 'Sprint 1 - MVP',
            'goal' => 'Push notifications and offline sync groundwork.',
            'starts_on' => Carbon::now()->subDays(5)->toDateString(),
            'ends_on' => Carbon::now()->addDays(9)->toDateString(),
        ]);
        $startSprint->execute($sprint);
        foreach (['push_notifications', 'ios_crash', 'offline_sync', 'local_cache'] as $key) {
            $addToSprint->execute($sprint, $issues[$key]);
        }
    }

    /**
     * @param  array<string, Issue>  $platformIssues
     * @param  array<string, Issue>  $mobileIssues
     * @param  array<string, User>  $users
     */
    private function seedComments(array $platformIssues, array $mobileIssues, array $users): void
    {
        $createComment = app(CreateCommentAction::class);

        $createComment->execute($platformIssues['memory_leak'], $users['owner'], [
            'body' => '@Sam Okafor can you pair with Jordan on this? It is blocking the Sprint 2 close.',
            'mentioned_user_ids' => [$users['dev2']->id],
        ]);

        $createComment->execute($platformIssues['memory_leak'], $users['dev2'], [
            'body' => "On it — looks like the queue worker isn't releasing the Eloquent model from the previous job. Will have a fix up for review today.",
        ]);

        $createComment->execute($platformIssues['jwt_refresh'], $users['dev'], [
            'body' => 'Refresh-token rotation is implemented. @Priya Sharma ready for QA whenever you have time.',
            'mentioned_user_ids' => [$users['pm']->id],
        ]);

        $createComment->execute($mobileIssues['push_notifications'], $users['pm'], [
            'body' => '@Sam Okafor what is the ETA on the Android side? iOS testing is going well so far.',
            'mentioned_user_ids' => [$users['dev2']->id],
        ]);

        $createComment->execute($mobileIssues['ios_crash'], $users['admin'], [
            'body' => 'Reproduced on an iPhone 15 running the iOS 18 beta. Stack trace attached in the linked ticket.',
        ]);
    }
}
