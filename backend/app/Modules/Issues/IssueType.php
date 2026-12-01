<?php

namespace App\Modules\Issues;

enum IssueType: string
{
    case Task = 'task';
    case Bug = 'bug';
    case Story = 'story';
    case Epic = 'epic';
}
