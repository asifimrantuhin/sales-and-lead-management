<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\LeadService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ExportController extends Controller
{
    public function __construct(private LeadService $leadService)
    {
    }

    public function leads(Request $request)
    {
        $user = $request->user();
        $query = $this->leadService->getLeadsQuery($user);

        // Apply filters
        if ($request->has('stage')) {
            $query->where('stage', $request->stage);
        }

        if ($request->has('source')) {
            $query->where('source', $request->source);
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $leads = $query->with(['assignedUser', 'creator'])->get();

        $export = new class($leads) implements FromCollection, WithHeadings, WithMapping {
            public function __construct(private $leads) {}

            public function collection()
            {
                return $this->leads;
            }

            public function headings(): array
            {
                return [
                    'ID',
                    'First Name',
                    'Last Name',
                    'Company',
                    'Email',
                    'Phone',
                    'Source',
                    'Stage',
                    'Value',
                    'Probability',
                    'Assigned To',
                    'Created By',
                    'Created At',
                ];
            }

            public function map($lead): array
            {
                return [
                    $lead->id,
                    $lead->first_name,
                    $lead->last_name,
                    $lead->company,
                    $lead->email,
                    $lead->phone,
                    $lead->source,
                    $lead->stage,
                    $lead->value,
                    $lead->probability,
                    $lead->assignedUser?->name,
                    $lead->creator->name,
                    $lead->created_at->format('Y-m-d H:i:s'),
                ];
            }
        };

        return Excel::download($export, 'leads_' . date('Y-m-d') . '.xlsx');
    }
}

