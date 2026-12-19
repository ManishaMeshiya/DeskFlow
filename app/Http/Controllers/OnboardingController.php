<?php

namespace App\Http\Controllers;

use App\Actions\Companies\CreateCompany;
use App\Http\Requests\StoreCompanyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()->company_id !== null) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('onboarding/create');
    }

    public function store(StoreCompanyRequest $request, CreateCompany $createCompany): RedirectResponse
    {
        $createCompany->handle(
            $request->user(),
            $request->safe()->only(['name', 'slug']),
            $request->file('logo'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Your company is ready. Welcome to DeskFlow!']);

        return redirect()->route('dashboard');
    }
}
