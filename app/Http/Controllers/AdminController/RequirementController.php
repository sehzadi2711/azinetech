<?php

namespace App\Http\Controllers\AdminController;

use Exception;
use App\Models\Inquiry;
use App\Models\Requirement;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class RequirementController extends Controller
{

    public function index(Request $request)
    {
        try {
            $user = auth()->user();

            $requirements = Requirement::with('inquiry', 'services', 'countries')->orderBy('id', 'desc');

            if ($user->role != 1) {
                $requirements->whereHas('inquiry', function ($query) use ($user) {
                    $query->where('sales_person_id', $user->sales_person_id);
                });
            }

            $requirements = $requirements->get();

            return view('admin.requirements.index', compact('requirements'));
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'An error occurred while fetching inquiry data: ' . $e->getMessage()]);
        }
    }

    public function create()
    {
        $services = DB::table('services')->get();
        $countries = DB::table('country_master')->get();

        $inquiries = Inquiry::query();
        if (auth()->user()->hasRole('Super Admin')) {
            $inquiries = $inquiries->get();
        } else {
            $inquiries = $inquiries->where('sales_person_id', auth()->id())->get();
        }

        $industries = ['IT', 'Gambling', 'Finance', 'Healthcare'];
        return view('admin.requirements.create', compact('services', 'countries', 'industries', 'inquiries'));
    }

    public function edit($id)
    {
        $requirement = Requirement::with('services', 'countries', 'inquiry')->where('id', $id)->first();
        if (!$requirement) {
            return redirect()->route('admin.requirements.index')->with('error', 'Requirement not found');
        }

        $services = DB::table('services')->get();
        $countries = DB::table('country_master')->get();
        $inquiries = DB::table('inquiries')->get();
        $industries = ['IT', 'Gambling', 'Finance', 'Healthcare'];
        $selectedServices = @$requirement->services?->pluck('id')->toArray();
        $selectedCountry = @$requirement->countries?->pluck('id')->toArray();
        return view('admin.requirements.create', compact('requirement', 'services', 'countries', 'industries', 'inquiries', 'selectedServices', 'selectedCountry'));
    }


    public function store(Request $request)
    {
        $request->validate([
            'description' => 'required|string',
            'service_id' => 'required|array',
            'service_id.*' => 'exists:services,id',
            'country_id' => 'required|array',
            'country_id.*' => 'exists:country_master,id',
            'industry' => 'required|string',
            'monthly_limit' => 'required|numeric',
        ]);

        $requirement = Requirement::create([
            'inquiry_id' => $request->inquiry_id,
            'description' => $request->description,
            'industry' => $request->industry,
            'monthly_limit' => $request->monthly_limit,
        ]);

        $requirement->services()->sync($request->service_id);
        $requirement->countries()->sync($request->country_id);

        return redirect()->route('admin.requirements.index')->with('success', 'Requirement created successfully.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'description' => 'required|string',
            'service_id' => 'required|array',
            'service_id.*' => 'exists:services,id',
            'country_id' => 'required|array',
            'country_id.*' => 'exists:country_master,id',
            'industry' => 'required|string',
            'monthly_limit' => 'required|numeric',
        ]);

        $requirement = Requirement::find($id);

        if (!$requirement) {
            return redirect()->route('admin.requirements.index')->with('error', 'Requirement not found.');
        }

        $requirement->update([
            'inquiry_id' => $request->inquiry_id,
            'description' => $request->description,
            'industry' => $request->industry,
            'monthly_limit' => $request->monthly_limit,
        ]);
        $requirement->services()->sync($request->service_id);
        $requirement->countries()->sync($request->country_id);

        return redirect()->route('admin.requirements.index')->with('success', 'Requirement updated successfully.');
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $requirement = Requirement::find($id);
            if (!$requirement) {
                DB::rollBack();
                return redirect()->route('admin.requirements.index')->with('error', 'Requirement not found.');
            }
            $requirement->services()->detach();
            $requirement->countries()->detach();
            $requirement->delete();
            DB::commit();
            return redirect()->route('admin.requirements.index')->with('success', 'Requirement deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.requirements.index')->with('error', 'Something went wrong. Please try again.');
        }
    }
}
