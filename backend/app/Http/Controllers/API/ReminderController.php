<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Reminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReminderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        $query = Reminder::where('user_id', $user->id)
            ->with('lead:id,first_name,last_name,company,stage');

        if ($request->has('completed')) {
            $query->where('is_completed', $request->boolean('completed'));
        }

        if ($request->has('overdue')) {
            $query->where('is_completed', false)
                ->where('remind_at', '<', now());
        }

        $reminders = $query->orderBy('remind_at', 'asc')->get();

        return response()->json($reminders);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lead_id' => 'required|exists:leads,id',
            'message' => 'required|string',
            'remind_at' => 'required|date|after:now',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $lead = Lead::findOrFail($request->lead_id);
        
        // Check if user has access to this lead
        $user = $request->user();
        if ($user->isSalesRepresentative() && $lead->assigned_to !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $reminder = Reminder::create([
            'lead_id' => $request->lead_id,
            'user_id' => $user->id,
            'message' => $request->message,
            'remind_at' => $request->remind_at,
        ]);

        return response()->json($reminder->load('lead'), 201);
    }

    public function update(Request $request, $id)
    {
        $reminder = Reminder::findOrFail($id);
        
        if ($reminder->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'message' => 'sometimes|required|string',
            'remind_at' => 'sometimes|required|date',
            'is_completed' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->only(['message', 'remind_at', 'is_completed']);
        
        if (isset($data['is_completed']) && $data['is_completed']) {
            $data['completed_at'] = now();
        }

        $reminder->update($data);

        return response()->json($reminder->load('lead'));
    }

    public function destroy(Request $request, $id)
    {
        $reminder = Reminder::findOrFail($id);
        
        if ($reminder->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $reminder->delete();

        return response()->json(['message' => 'Reminder deleted successfully']);
    }
}

