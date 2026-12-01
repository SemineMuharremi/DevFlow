<?php

namespace App\Modules\Organizations\Events;

use App\Modules\Organizations\Models\OrganizationInvitation;
use Illuminate\Foundation\Events\Dispatchable;

class MemberInvited
{
    use Dispatchable;

    public function __construct(public OrganizationInvitation $invitation) {}
}
