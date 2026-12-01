<?php

namespace App\Modules\Issues;

enum DependencyType: string
{
    case Blocks = 'blocks';
    case RelatesTo = 'relates_to';
}
