<?php

namespace App\Http\Controllers\AdminController;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Inquiry;
use App\Models\SalesUser;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class InquiryController extends Controller
{
    // Add status constants
    const STATUS_COLORS = [
        'pending' => 'warning',
        'open' => 'info',
        'on_hold' => 'secondary',
        'in_progress' => 'primary',
        'completed' => 'success',
        'cancelled' => 'danger'
    ];

    public function index(Request $request)
    {
        try {
            // Fetch the authenticated user
            $user = auth()->user();

            $inquiriesQuery = Inquiry::query();

            if (auth()->user()->hasRole('Super Admin')) {
                // If the user is a Super Admin, retrieve all users
                $salesPersons = $inquiriesQuery->get();
            } else {
                // If the user is not a Super Admin, only retrieve the current user's ID
                $salesPersons = $inquiriesQuery->where('sales_person_id', auth()->id())->get();
            }

            $inquiries = $inquiriesQuery->get()->map(function ($inquiry) {
                $inquiry->status = $this->getStatusBadge($inquiry->status);
                return $inquiry;
            });

            // Return view with inquiries data
            return view('admin.inquiry.index', compact('inquiries'));
        } catch (\Exception $e) {
            // Return error response in case of an exception
            return redirect()->back()->withErrors(['error' => 'An error occurred while fetching inquiry data: ' . $e->getMessage()]);
        }
    }

    private function getStatusBadge($status)
    {
        $color = self::STATUS_COLORS[$status] ?? 'secondary';
        $label = ucwords(str_replace('_', ' ', $status));
        return '<span class="badge badge-' . $color . '">' . $label . '</span>';
    }

    public function edit($id = null)
    {
        $inquiry = null;
        $salesPersons = User::role('Sales')->get();

        $statuses = [
            'pending' => 'Pending',
            'open' => 'Open',
            'on_hold' => 'On Hold',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled'
        ];

        // Add services array
        $services = [
            'KYC',
            'KYB',
            'AML',
            'VERIFY',
            'SOCIAL'
        ];

        if ($id) {
            $inquiry = Inquiry::findOrFail($id);
            if ($inquiry) {
                $inquiry->services = explode(',', $inquiry->services);
            }
        }

        return view('admin.inquiry.create', compact('inquiry', 'salesPersons', 'statuses', 'services'));
    }

    public function store(Request $request)
    {
        $customerId = Crypt::decryptString(Session::get('id'));
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'sales_person_id' => 'nullable|exists:kyx_master,id',
            'company_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'country' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'monthly_volume' => 'required|numeric|min:0',
            'services' => 'required|array|min:1',
            'services.*' => 'required|string',
            'message' => 'required|string',
            'status' => 'required|in:pending,open,on_hold,in_progress,completed,cancelled'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            Inquiry::create([
                'name' => $request->name,
                'sales_person_id' => $request->sales_person_id,
                'company_name' => $request->company_name,
                'email' => $request->email,
                'country' => $request->country,
                'phone' => $request->phone,
                'monthly_volume' => $request->monthly_volume,
                'services' => implode(',', $request->services), // Convert array to string
                'message' => $request->message,
                'status' => $request->status,
                'created_by' => $customerId
            ]);

            return redirect()->route('admin.inquiry.index')->with('success', 'Inquiry created successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to create inquiry: ' . $e->getMessage())->withInput();
        }
    }

    public function update(Request $request, $id)
    {
        $customerId = Crypt::decryptString(Session::get('id'));

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'sales_person_id' => 'nullable|exists:kyx_master,id',
            'company_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'country' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'monthly_volume' => 'required|numeric|min:0',
            'services' => 'required|array|min:1',
            'services.*' => 'required|string',
            'message' => 'required|string',
            'status' => 'required|in:pending,open,on_hold,in_progress,completed,cancelled'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $inquiry = Inquiry::findOrFail($id);

            $inquiry->update([
                'name' => $request->name,
                'sales_person_id' => $request->sales_person_id,
                'company_name' => $request->company_name,
                'email' => $request->email,
                'country' => $request->country,
                'phone' => $request->phone,
                'monthly_volume' => $request->monthly_volume,
                'services' => implode(',', $request->services), // Convert array to string
                'message' => $request->message,
                'status' => $request->status,
                'updated_by' => $customerId
            ]);

            return redirect()->route('admin.inquiry.index')->with('success', 'Inquiry updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to update inquiry: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        try {
            $customerId = Crypt::decryptString(Session::get('id'));

            DB::table('inquiries')
                ->where('id', $id)
                ->update([
                    'deleted_at' => Carbon::now(),
                    'deleted_by' => $customerId
                ]);

            return response()->json(['success' => true, 'message' => 'Inquiry deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete inquiry: ' . $e->getMessage()]);
        }
    }

    public function show($id)
    {
        try {
            $inquiry = Inquiry::findOrFail($id);
            $requirements = $inquiry->requirements()->orderBy('created_at', 'desc')->get(); // Assuming a relationship exists

            return view('admin.inquiry.view', compact('inquiry', 'requirements'));
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'An error occurred while fetching inquiry details: ' . $e->getMessage()]);
        }
    }
}
