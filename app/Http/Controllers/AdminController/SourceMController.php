<?php

namespace App\Http\Controllers\AdminController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Carbon;

class SourceMController extends Controller
{
    public function index(Request $request)
    {
        $services = DB::table('services')->pluck('service_name')->toArray();
        $sources = DB::table('mastersheet')
            ->select('id', 'countryname', 'cs', 'supplier', 'status')
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.source.index', compact('services', 'sources'));
    }

    public function getActiveCountries(Request $request)
    {
        $countries = DB::table('mastersheet')
            ->select('countryname', 'countrycode')
            ->where('batch_id', '1')
            // ->where('service', $request->service)
            ->orderBy('countryname', 'asc')
            ->groupBy(['countryname', 'countrycode'])
            ->get()
            ->toArray();
        return response()->json($countries);
    }

    // This method was added to handle fetching the source master data
    public function getSourceMasterData()
    {
        return DB::table('mastersheet')
            ->select('id', 'batch_id', 'countryname', 'source', 'cs', 'supplier', 'status', 'countrycode')
            ->where('batch_id', '1')
            ->orderBy('cs', 'asc')
            ->get()
            ->toArray();
    }

    // This method was added to handle fetching the source master data
    public function getVendorData(Request $request)
    {
        $suppliers = DB::table('mastersheet')
            ->select('supplier')
            ->where('batch_id', '1')
            ->where('countrycode', $request->country)
            ->groupBy('supplier')
            ->orderBy('supplier', 'asc')
            ->get()
            ->toArray();
        return response()->json($suppliers);
    }

     // This method was added to handle fetching the source master data
     public function getAttributes(Request $request)
     {
        $attributes = DB::table('attributes')->where('service',$request->service)->orderBy('service', 'asc')->get();
         return response()->json($attributes);
     }

    public function createSource(Request $request)
    {
        try {
            $cntList = DB::table('country_master')
                ->select('iso_code as cc', 'country_name as cn')
                ->where('activation_status', '1')
                ->get()
                ->toArray();
            $attributes = DB::table('attributes')->orderBy('service', 'asc')->get();
            $services = DB::table('services')->pluck('service_name')->toArray();
            $source_attributes = [];

            return view('admin.source.create', compact('cntList', 'services', 'attributes', 'source_attributes'));
        } catch (\Exception $e) {
            Log::error('Error fetching country list: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Unable to fetch country list. Please try again later.');
        }
    }

    public function insertSource(Request $request)
    {
        $customerId = Crypt::decryptString(Session::get('id'));
        $rules = [
            'service' => 'required',
            'cname' => 'required',
            'source' => 'required|min:1|max:8',
            'supplier' => 'required|min:4|max:25',
            'sample' => 'required',
            'sample_response' => 'required'
        ];
        $messages = [
            'service.required' => 'Service is required.',
            'cname.required' => 'Country name is required.',
            'source.required' => 'Source is required.',
            'supplier.required' => 'Supplier is required.',
            'sample.required' => 'Sample is required.',
            'sample_response.required' => 'Sample response is required.'
        ];
        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $cs = '';
        $cn = '';
        if ($request->cname) {
            $ccArr = array_unique(explode(',', $request->cname));
            $cs = $ccArr[0] ?? '';
            $cn = $ccArr[1] ?? '';
        }
        try {
            DB::beginTransaction();
            $insertSrc = DB::table('mastersheet')->insertGetId([
                'batch_id' => '1',
                'countryname' => $cn,
                'source' => $request->source,
                'cs' => $cs . $request->source,
                'supplier' => $request->supplier,
                'status' => $request->status,
                'sourceofdatainternal' => $request->sourceofdatainternal,
                'sourceofdata' => $request->sourceofdata,
                'typeofdata' => $request->typeofdata,
                'updatedsourceofdata' => $request->updatedsourceofdata,
                'updatedtypeofdata' => $request->updatedtypeofdata,
                'countrycode' => $cs,
                'databaselanguage' => $request->databaselanguage,
                'id_num' => $request->id_num ?? '-',
                'id_type' => $request->id_type ?? '-',
                'id_type_desc' => $request->id_type_desc ?? '-',
                'id_status' => $request->id_status ?? '-',
                'sample' => $request->sample,
                'sample_response' => $request->sample_response,
                'notes' => $request->notes,
                'technical_notes' => $request->technical_notes,
                'sales_notes' => $request->sales_notes,
                'remarks' => $request->remarks,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ]);

            if (isset($request->attribute) && !empty($request->attribute)) {
                foreach ($request->attribute as $name => $attribute) {
                    $value = explode(',', $name);
                    DB::table('source_attributes')->insert([
                        "source_id" => $insertSrc,
                        "attribute_id" => $value[0],
                        "attribute_name" => $value[1],
                        "value" => $attribute,
                        "created_by" => $customerId,
                        "created_at" => Carbon::now(),
                    ]);
                }
            }
            DB::commit();
            if ($insertSrc) {
                return Redirect::route('admin.source.index')->with('success', 'Source Created Successfully.');
            } else {
                return Redirect::route('admin.source.create')->with('error', 'Source creation failed. Please try again.');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error inserting source: ' . $e->getMessage());
            return Redirect::route('admin.source.create')->with('error', 'An error occurred while creating the source. Please try again later.');
        }
    }

    // This method was added to handle editing a source
    public function editSource($ID)
    {
        $getData = DB::table('mastersheet')
            ->select('*')
            ->where('mastersheet.id', $ID) // Specify table name to avoid ambiguity
            ->get()
            ->toArray();

        $source = $getData[0];
        $cntList = DB::table('country_master')->select('iso_code as cc', 'country_name as cn')->where('activation_status', '1')->get()->toArray();

        $source_attributes = DB::table('source_attributes')->where('source_id', $ID)->orderBy('attribute_name', 'asc')->get();
        $attributes = DB::table('attributes')->orderBy('service', 'asc')->get();
        $services = DB::table('services')->get()->pluck('service_name')->toArray();

        return view('admin.source.create', compact('source', 'cntList', 'services', 'attributes', 'source_attributes'));
    }

    public function updateSource(Request $request)
    {
        $customerId = Crypt::decryptString(Session::get('id'));
        $cs = '';
        $cn = '';
        if (@$request->cname) {
            $ccArr = array_unique(explode(',', $request->cname));
            $cs = $ccArr[0];
            $cn = $ccArr[1];
        }

        try {
            DB::beginTransaction();
            DB::table('mastersheet')->where('id', $request->id)
                ->update([
                    'batch_id' => '1',
                    'service' => $request->service,
                    'countryname' => $cn,
                    'source' => $request->source,
                    'cs' => $cs . $request->source,
                    'supplier' => $request->supplier,
                    'status' => $request->status,
                    'sourceofdatainternal' => $request->sourceofdatainternal,
                    'sourceofdata' => $request->sourceofdata,
                    'typeofdata' => $request->typeofdata,
                    'updatedsourceofdata' => $request->updatedsourceofdata,
                    'updatedtypeofdata' => $request->updatedtypeofdata,
                    'countrycode' => $cs,
                    'databaselanguage' => $request->databaselanguage,
                    'id_num' => $request->id_num ?? '-',
                    'id_type' => $request->id_type ?? '-',
                    'id_type_desc' => $request->id_type_desc ?? '-',
                    'id_status' => $request->id_status ?? '-',
                    'sample' => $request->sample,
                    'sample_response' => $request->sample_response,
                    'notes' => $request->notes,
                    'technical_notes' => $request->technical_notes,
                    'sales_notes' => $request->sales_notes,
                    'remarks' => $request->remarks,
                    'updated_at' => Carbon::now()->format('Y-m-d H:i:s'),
                ]);

            if (isset($request->attribute) && !empty($request->attribute)) {
                foreach ($request->attribute as $name => $attribute) {
                    $value = explode(',', $name);
                    $attributeId = $value[0];

                    $existingAttribute = DB::table('source_attributes')
                        ->where('source_id', $request->id)
                        ->where('attribute_id', $attributeId)
                        ->first();

                    if ($existingAttribute) {
                        DB::table('source_attributes')->where('id', $existingAttribute->id)->update([
                            "source_id" => $request->id,
                            "attribute_id" => $attributeId,
                            "attribute_name" => $value[1],
                            "value" => $attribute,
                            "updated_by" => $customerId,
                            "updated_at" => Carbon::now(),
                        ]);
                    } else {
                        // Insert new attribute if it doesn't exist
                        DB::table('source_attributes')->insert([
                            "source_id" => $request->id,
                            "attribute_id" => $attributeId,
                            "attribute_name" => $value[1],
                            "value" => $attribute,
                            "created_by" => $customerId,
                            "created_at" => Carbon::now(),
                        ]);
                    }
                }
            }

            DB::commit();
            return Redirect::route('admin.source.index')->with('success', 'Source updated Successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return Redirect::route('admin.source.edit')->with('error', 'Source Not updated.');
        }
    }
}
