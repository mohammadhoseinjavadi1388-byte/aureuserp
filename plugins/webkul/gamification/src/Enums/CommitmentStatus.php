<?php

namespace Webkul\Gamification\Enums;

enum CommitmentStatus: string
{
    case Open = 'open';

    case Done = 'done';

    case Carried = 'carried';

    case Dropped = 'dropped';
}
