<?php

namespace App\Http\Controllers;

use App\Http\Presenters\DashboardPresenter;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardPresenter $presenter): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Dashboard', $presenter->build($user, CarbonImmutable::today()));
    }
}
