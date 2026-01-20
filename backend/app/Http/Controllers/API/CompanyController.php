<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user->isSuperAdmin() && !$user->isSalesManager()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $query = Company::query();

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('industry', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by industry
        if ($request->has('industry')) {
            $query->where('industry', $request->industry);
        }

        $companies = $query->with(['creator', 'leads'])
            ->orderBy('name')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'data' => $companies->items(),
            'pagination' => [
                'total' => $companies->total(),
                'per_page' => $companies->perPage(),
                'current_page' => $companies->currentPage(),
                'last_page' => $companies->lastPage(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if (!$user->isSuperAdmin() && !$user->isSalesManager()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:companies',
            'industry' => 'nullable|string|max:255',
            'website' => 'nullable|url',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip_code' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:255',
            'employee_count' => 'nullable|integer|min:1',
            'annual_revenue' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $validated['created_by'] = $user->id;
        $company = Company::create($validated);

        return response()->json([
            'data' => $company->load(['creator']),
            'message' => 'Company created successfully',
        ], 201);
    }

    public function show(Request $request, Company $company)
    {
        $user = $request->user();

        if (!$user->isSuperAdmin() && !$user->isSalesManager()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $company->load(['creator', 'leads.assignedUser']);

        return response()->json([
            'data' => $company,
            'stats' => [
                'total_leads' => $company->lead_count,
                'open_leads' => $company->open_lead_count,
                'pipeline_value' => $company->total_pipeline_value,
                'revenue_won' => $company->total_revenue_won,
            ],
        ]);
    }

    public function update(Request $request, Company $company)
    {
        $user = $request->user();

        if (!$user->isSuperAdmin() && !$user->isSalesManager()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255|unique:companies,name,' . $company->id,
            'industry' => 'nullable|string|max:255',
            'website' => 'nullable|url',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip_code' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:255',
            'employee_count' => 'nullable|integer|min:1',
            'annual_revenue' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $company->update($validated);

        return response()->json([
            'data' => $company->load(['creator']),
            'message' => 'Company updated successfully',
        ]);
    }

    public function destroy(Request $request, Company $company)
    {
        $user = $request->user();

        if (!$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $company->delete();

        return response()->json(['message' => 'Company deleted successfully']);
    }

    public function getIndustries()
    {
        $industries = Company::query()
            ->distinct()
            ->whereNotNull('industry')
            ->pluck('industry')
            ->toArray();

        return response()->json(['industries' => $industries]);
    }
}
