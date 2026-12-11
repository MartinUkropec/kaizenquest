<?php

namespace App\Events;

use App\Models\TimeEntry;
use Illuminate\Foundation\Events\Dispatchable;

final class TimeLogged
{
    use Dispatchable;

    public function __construct(public readonly TimeEntry $entry) {}
}
