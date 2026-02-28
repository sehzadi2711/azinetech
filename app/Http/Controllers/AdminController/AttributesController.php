<?php

namespace App\Http\Controllers\AdminController;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class AttributesController extends Controller
{
    public function index(Request $request)
    {
        try {
            $attributes = DB::table('attributes')->get();
            return view('admin.attributes.index', compact('attributes'));
        } catch (\Exception $e) {
            Log::error("Error fetching attributes: " . $e->getMessage());
            return redirect()->back()->with('error', 'An error occurred while fetching data. Please try again later.');
        }
    }

    public function createAttribute(Request $request)
    {
        try {
            $cntList = DB::table('country_master')
                ->select('iso_code as cc', 'country_name as cn')
                ->where('activation_status', '1')
                ->get()
                ->toArray();
            $services = DB::table('services')->get()->pluck('service_name')->toArray();
            return view('admin.attributes.create', compact('services'));
        } catch (\Exception $e) {
            Log::error('Error fetching country list: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Unable to fetch country list. Please try again later.');
        }
    }

    public function insertAttribute(Request $request)
    {
        $customerId = Crypt::decryptString(Session::get('id'));

        $validator = Validator::make($request->all(), [
            'service' => 'required|string|max:255',
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $duplicate = DB::table('attributes')
            ->where('service', $request->service)
            ->where('name', $request->name)
            ->exists();

        if ($duplicate) {
            return redirect()->back()->with('error', 'Duplicate attribute not allowed for the same service.')->withInput();
        }

        try {
            DB::table('attributes')->insert([
                'service' => $request->service,
                'name' => $request->name,
                'remark' => $request->remark,
                'default_value' => $request->default_value,
                'status' => $request->status,
                'created_at' => Carbon::now(),
                'created_by' => $customerId,
            ]);

            return Redirect::route('admin.attribute.index')->with('success', 'Attribute created successfully.');
        } catch (\Exception $e) {
            return Redirect::route('admin.attribute.create')->with('error', 'Attribute not created: ' . $e->getMessage());
        }
    }

    public function editAttribute($id)
    {
        try {
            $attribute = DB::table('attributes')->where('id', $id)->first();
            $services = DB::table('services')->get()->pluck('service_name')->toArray();
            return view('admin.attributes.create', compact('attribute', 'services'));
        } catch (\Exception $e) {
            Log::error('Error fetching attribute for edit: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Unable to fetch attribute. Please try again later.');
        }
    }

    public function updateAttribute(Request $request)
    {
        $customerId = Crypt::decryptString(Session::get('id'));

        $validator = Validator::make($request->all(), [
            'service' => 'required|string|max:255',
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }
        $duplicate = DB::table('attributes')
            ->where('service', $request->service)
            ->where('name', $request->name)
            ->where('id', '!=', $request->id)
            ->exists();
        if ($duplicate) {
            return redirect()->back()->with('error', 'Duplicate attribute not allowed for the same service.')->withInput();
        }
        try {
            DB::table('attributes')->where('id', $request->id)->update([
                'service' => $request->service,
                'name' => $request->name,
                'remark' => $request->remark,
                'default_value' => $request->default_value,
                'status' => $request->status,
                'updated_at' => Carbon::now(),
                'updated_by' => $customerId,
            ]);

            return Redirect::route('admin.attribute.index')->with('success', 'Attribute updated successfully.');
        } catch (\Exception $e) {
            return Redirect::route('admin.attribute.edit', $request->id)->with('error', 'Attribute not updated: ' . $e->getMessage());
        }
    }
}
