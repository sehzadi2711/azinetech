<?php

namespace App\Http\Controllers\AdminController;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class PackageController extends Controller
{
    /**
     * Retrieve and display packages and subscriptions.
     */
    // 1. Load the View (index)
    public function index()
    {
        $userPackages = DB::table('packages')
            ->select('id', 'package_type', 'package_name', 'amount', 'sale_amount', 'duration', 'status', 'created_at')
            ->where('package_type',1)
            ->orderBy('id', 'desc')
            ->get();
        $servicePackages = DB::table('packages')
            ->select('id', 'package_type', 'package_name', 'amount', 'sale_amount', 'duration', 'status', 'created_at')
            ->where('package_type',2)
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.package.index', compact('userPackages','servicePackages'));
    }

    // 2. Fetch Package Data (AJAX for Package Table)
    // public function getPackagesData(Request $request)
    // {
    //     try {
    //         if ($request->ajax()) {
    //             $packages = DB::table('packages')
    //                 ->select('id', 'package_type', 'package_name', 'amount', 'sale_amount', 'duration', 'status', 'created_at');

    //             // Apply search filter if provided
    //             if ($request->has('search') && $request->search['value']) {
    //                 $search = strtolower($request->search['value']);
    //                 $packageTypeSearch = null;
    //                 $status = null;

    //                 // Simplified search handling for package types
    //                 if (strpos($search, 'user package') !== false) {
    //                     $packageTypeSearch = 1;
    //                 } elseif (strpos($search, 'service package') !== false) {
    //                     $packageTypeSearch = 2;
    //                 } elseif (strpos($search, 'pay bill') !== false) {
    //                     $packageTypeSearch = 3;
    //                 }

    //                 // Simplified search handling for status
    //                 if (stripos($search, 'active') !== false) {
    //                     $status = 1;
    //                 } elseif (stripos($search, 'inactive') !== false) {
    //                     $status = 0;
    //                 }

    //                 // Apply filters for search
    //                 $packages->where(function ($q) use ($search, $packageTypeSearch, $status) {
    //                     $q->where('package_name', 'like', "%$search%")
    //                         ->orWhere('duration', 'like', "%$search%");

    //                     if ($packageTypeSearch !== null) {
    //                         $q->orWhere('package_type', '=', $packageTypeSearch);
    //                     }

    //                     if ($status !== null) {
    //                         $q->orWhere('status', '=', $status);
    //                     }

    //                     if ($date = \DateTime::createFromFormat('d-m-Y', $search)) {
    //                         // If the date is valid, format it in 'Y-m-d' format
    //                         $formattedDate = $date->format('Y-m-d');
    //                         $q->orWhereDate('created_at', $formattedDate);
    //                     }
    //                 });
    //             }

    //             // Execute the query and get the results
    //             $packages = $packages->orderBy('id', 'desc')
    //                 ->get();

    //             $formattedData = $packages->map(function ($package, $index) {
    //                 $packageType = match ($package->package_type) {
    //                     1 => 'User Package',
    //                     2 => 'Service Package',
    //                     default => 'Pay Bill',
    //                 };

    //                 return [
    //                     'package_type' => $packageType,
    //                     'package_name' => $package->package_name,
    //                     'duration' => $package->duration,
    //                     'status' => $package->status == 1
    //                         ? '<span class="text-success font-weight-bold">Active</span>'
    //                         : '<span class="text-danger font-weight-bold">Inactive</span>',
    //                     'created_at' => date('d-m-Y', strtotime($package->created_at)),  // Optional date formatting
    //                     'action' => '<a class="btn-tbl editBtn" href="' . route('admin.package.create', $package->id) . '"><i class="fa fa-pencil-square"></i> Edit</a>',
    //                 ];
    //             });

    //             return response()->json([
    //                 'draw' => $request->draw,
    //                 'recordsTotal' => $packages->count(),
    //                 'recordsFiltered' => $packages->count(),
    //                 'data' => $formattedData,
    //             ]);
    //         }
    //     } catch (\Exception $e) {
    //         return response()->json(['error' => 'An error occurred: ' . $e->getMessage()]);
    //     }
    // }

    public function createPackage($ID = null,$Package = null)
    {
        $Package = request()->query('Package');
        $getPackage = null;
        if ($ID) {
            $getPackage = DB::table('packages')
                ->where('id', $ID)
                ->first();

            if (!$getPackage) {
                return redirect()->route('admin.package.create')
                    ->with('error', 'Package not found.');
            }
        }

        return view('admin.package.create', compact('getPackage','Package'));
    }

    /**
     * Insert a new package.
     */
    public function insertPackage(Request $request)
    {
        $customerId = Crypt::decryptString(Session::get('id'));

        // Centralize validation rules
        $validator = Validator::make($request->all(), [
            'package_name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1|max:999999',
            'sale_amount' => 'required|numeric|min:1|max:999999',
            'monthDuration' => 'required|integer|min:1',
            'status' => 'required|boolean'
        ], [
            'package_name.required' => 'Package name is required.',
            'amount.required' => 'Amount is required.',
            'sale_amount.required' => 'Sale amount is required.',
            'monthDuration.required' => 'Duration is required.',
            'status.required' => 'Status is required.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }
        // dd($request->all());
        try {
            DB::table('packages')->insert([
                'package_type' => isset($request->package_type) && $request->package_type == "userTab" ? 1 : 2,
                'package_name' => $request->package_name,
                'amount' => $request->amount,
                'sale_amount' => $request->sale_amount,
                'duration' => $request->monthDuration . ' months',
                'status' => $request->status,
                'created_at' => Carbon::now(),
                'created_by' => $customerId,
            ]);

            return Redirect::route('admin.package.index')->with('success', 'Package created successfully.');
        } catch (\Exception $e) {
            return Redirect::route('admin.package.create')->with('error', 'Package not created: ' . $e->getMessage());
        }
    }

    /**
     * Update an existing package.
     */
    public function updatePackage(Request $request)
    {
        try {
            DB::table('packages')
                ->where('id', $request->id)
                ->update([
                    'package_type' => $request->package_type,
                    'package_name' => $request->package_name,
                    'amount' => $request->amount,
                    'sale_amount' => $request->sale_amount,
                    'duration' => $request->monthDuration . ' months',
                    'status' => $request->status,
                    'updated_at' => Carbon::now(),
                    'updated_by' => Crypt::decryptString(Session::get('id')),
                ]);

            return Redirect::route('admin.package.index')->with('success', 'Package updated successfully.');
        } catch (\Exception $e) {
            return Redirect::route('admin.package.create')->with('error', 'Package not updated: ' . $e->getMessage());
        }
    }
    /**
     * Delete a package.
     */
    public function destroy($id)
    {
        try {
            $customerId = Crypt::decryptString(Session::get('id'));

            DB::table('packages')
                ->where('id', $id)
                ->update([
                    'status' => 0,
                    'deleted_at' => Carbon::now(),
                    'deleted_by' => $customerId
                ]);

            return response()->json(['success' => true, 'message' => 'Package deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete Package: ' . $e->getMessage()]);
        }
    }
    public function show($id)
    {
        try {
            $package = DB::table('packages')->where('id', $id)->first();
            // $requirements = $inquiry->requirements()->orderBy('created_at', 'desc')->get(); // Assuming a relationship exists

            return view('admin.package.view', compact('package'));
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'An error occurred while fetching package details: ' . $e->getMessage()]);
        }
    }
}
