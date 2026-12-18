<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Report\ReportService;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Thin Controller for the Admin/Owner dashboard (FR-21).
 */
class DashboardController extends Controller
{
    public function index(ReportService $service): Response
    {
        Gate::authorize('access-admin');

        return Inertia::render('admin/dashboard', $service->getDashboardSummary());
    }
}
