<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\BulkOperationService;
use Illuminate\Http\Request;

class BulkOperationController extends Controller
{
    public function __construct(private BulkOperationService $bulkService)
    {
    }

    public function bulkUpdateStage(Request $request)
    {
        $validated = $request->validate([
            'lead_ids' => 'required|array|min:1',
            'lead_ids.*' => 'integer|exists:leads,id',
            'stage' => 'required|in:new,contacted,qualified,proposal,negotiation,closed_won,closed_lost',
        ]);

        $result = $this->bulkService->bulkUpdateStage(
            $validated['lead_ids'],
            $validated['stage'],
            $request->user()
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    public function bulkUpdateAssignment(Request $request)
    {
        $validated = $request->validate([
            'lead_ids' => 'required|array|min:1',
            'lead_ids.*' => 'integer|exists:leads,id',
            'assigned_to' => 'required|integer|exists:users,id',
        ]);

        $result = $this->bulkService->bulkUpdateAssignment(
            $validated['lead_ids'],
            $validated['assigned_to'],
            $request->user()
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'lead_ids' => 'required|array|min:1',
            'lead_ids.*' => 'integer|exists:leads,id',
        ]);

        $result = $this->bulkService->bulkDelete(
            $validated['lead_ids'],
            $request->user()
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    public function bulkUpdateProbability(Request $request)
    {
        $validated = $request->validate([
            'lead_ids' => 'required|array|min:1',
            'lead_ids.*' => 'integer|exists:leads,id',
            'probability' => 'required|integer|min:0|max:100',
        ]);

        $result = $this->bulkService->bulkUpdateProbability(
            $validated['lead_ids'],
            $validated['probability'],
            $request->user()
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    public function bulkUpdateValue(Request $request)
    {
        $validated = $request->validate([
            'lead_ids' => 'required|array|min:1',
            'lead_ids.*' => 'integer|exists:leads,id',
            'value' => 'required|numeric|min:0',
        ]);

        $result = $this->bulkService->bulkUpdateValue(
            $validated['lead_ids'],
            (float)$validated['value'],
            $request->user()
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    public function bulkExport(Request $request)
    {
        $validated = $request->validate([
            'lead_ids' => 'required|array|min:1',
            'lead_ids.*' => 'integer|exists:leads,id',
            'columns' => 'nullable|array',
        ]);

        $result = $this->bulkService->bulkExport(
            $validated['lead_ids'],
            $validated['columns'] ?? null
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }
}
