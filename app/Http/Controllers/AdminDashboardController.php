<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $clients = Client::with('credentials')->latest()->get();
        $stats = collect(['draft', 'in_progress', 'ready_to_deploy', 'completed'])->mapWithKeys(
            fn ($status) => [$status => Client::where('status', $status)->count()]
        );

        return view('admin.dashboard', compact('clients', 'stats'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:255',
            'brand_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
        ]);
        $client = Client::create([...$data, 'onboarding_token' => (string) Str::uuid(), 'status' => 'draft']);

        return back()->with('success', 'Klien baru berhasil ditambahkan.');
    }
}
