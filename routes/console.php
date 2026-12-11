<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Safety net: the review is queued on retrospective submit; this catches edits/failures.
Schedule::command('kaizen:weekly-review')->sundays()->at('19:00');
