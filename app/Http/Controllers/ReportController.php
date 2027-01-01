<?php

namespace App\Http\Controllers;

use App\Support\CompanyStats;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __invoke(Request $request, CompanyStats $stats): Response
    {
        $companyId = $request->user()->company_id;

        return Inertia::render('reports/index', [
            'stats' => Inertia::defer(fn () => $stats->get($companyId)),
        ]);
    }
}
