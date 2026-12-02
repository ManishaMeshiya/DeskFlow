<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class TicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('tickets/index', [
            'tickets' => [
                ['id' => 1, 'subject' => 'Charged twice for my order', 'status' => 'open'],
                ['id' => 2, 'subject' => 'Cannot reset my password', 'status' => 'closed'],
                ['id' => 3, 'subject' => 'Shoes arrived damaged', 'status' => 'open'],
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return Inertia::render('tickets/show', [
            'ticket' => ['id' => (int) $id, 'subject' => 'Charged twice for my order', 'status' => 'open'],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
