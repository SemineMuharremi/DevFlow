<?php

namespace App\Modules\Organizations\Events;

use App\Modules\Organizations\Models\Organization;
use Illuminate\Foundation\Events\Dispatchable;

class OrganizationCreated
{
    use Dispatchable;

    public function __construct(public Organization $organization) {}
}
