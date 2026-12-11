<?php

namespace App\Events;

use App\Models\Retrospective;
use Illuminate\Foundation\Events\Dispatchable;

final class RetrospectiveSubmitted
{
    use Dispatchable;

    public function __construct(public readonly Retrospective $retrospective, public readonly bool $isNew) {}
}
