<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerLead\StoreRequest;
use App\Models\CustomerLead;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class CustomerLeadController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the resource.
     * Admin sees all, Marketing sees their own, Customer sees their own by email.
     *
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();

            $query = CustomerLead::with('user:id,name');

            if ($user->isMarketing()) {
                $query->where('user_id', $user->id);
            } elseif ($user->isCustomer()) {
                $query->where('email', $user->email);
            }
            // Admin sees all, so no extra where clause for admin

            $leads = $query->latest()->paginate(15);

            return $this->success($leads, 'Leads retrieved successfully');
        } catch (Throwable $e) {
            Log::error('Leads Retrieval Error: '.$e->getMessage(), [
                'user_id' => $request->user()->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->error('An error occurred while retrieving leads', 500);
        }
    }

    /**
     * Store a newly created resource in storage (Marketing only).
     *
     * @return JsonResponse
     */
    public function store(StoreRequest $request)
    {
        DB::beginTransaction();

        try {
            $lead = CustomerLead::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'status' => $request->status ?? 'new',
                'user_id' => $request->user()->id,
            ]);

            DB::commit();

            return $this->success($lead, 'Lead created successfully', 201);
        } catch (Throwable $e) {
            DB::rollBack();

            Log::error('Lead Creation Error: '.$e->getMessage(), [
                'data' => $request->validated(),
                'user_id' => $request->user()->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->error('An error occurred while creating the lead', 500);
        }
    }
}
