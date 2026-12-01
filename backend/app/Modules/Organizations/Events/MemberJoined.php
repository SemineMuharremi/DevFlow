<?php

namespace App\Modules\Organizations\Events;

use App\Modules\Organizations\Models\OrganizationMember;
use Illuminate\Foundation\Events\Dispatchable;

class MemberJoined
{
    use Dispatchable;

    public function __construct(public OrganizationMember $member) {}
}
