<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use App\Helpers\bulkRequestParams;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

class BulkImportController extends Controller
{

    public function bulkRequestCsv(Request $request)
    {
        if ($request->file('bulkReqcsv')) {
            $file = $request->file('bulkReqcsv');

            $handle = fopen($file, 'r');
            if ($handle !== false) {
                $csvData = [];
                while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                    $csvData[] = $data;
                }
                if (count($csvData) > 1) {
                    if ($request->service == 'KYC') {
                        $data = bulkRequestParams::kyc($csvData);
                    } else if ($request->service == 'KYB') {
                        $data = bulkRequestParams::kyb($csvData);
                    } else if ($request->service == 'AML') {
                        $data = bulkRequestParams::aml($csvData);
                    } else if ($request->service == 'SCAN') {
                        $data = bulkRequestParams::scan($csvData);
                    } else if ($request->service == 'LIVE') {
                        $data = bulkRequestParams::live($csvData);
                    } else if ($request->service == 'SOCIAL') {
                        $data = bulkRequestParams::social($csvData);
                    } else if ($request->service == 'TRUST') {
                        $data = bulkRequestParams::trust($csvData);
                    } else if ($request->service == 'VERIFY') {
                        $data = bulkRequestParams::verify($csvData);
                    }
                    if (count($data) > 0) {
                        return response()->json([
                            'status' => 'error',
                            'status_code' => 202,
                            'message' => $data
                        ]);
                    } else {
                        $imgStr = "data:image/png;base64," . base64_encode(file_get_contents($file->path()));
                        $fNm = time();
                        $imgNm = $request->service . '_' . $fNm . '.' . $file->getClientOriginalExtension();
                        $file->move(storage_path('app/public/bulkReqCsv/'), $imgNm);
                        $bulkReq = [
                            'service' => $request->service,
                            'file_name' => $imgNm,
                            'status' => 1,
                            'cust_id' => $request->cust_id,
                            'kyx_id' => $request->kyx_id,
                            'env_type' => $request->env_type,
                            'upload_time' => Carbon::now()->toDateTimeString()
                        ];
                        $query = DB::table('bulk_request')->insert($bulkReq);
                        if ($query) {
                            return response()->json([
                                'status' => 'success',
                                'status_code' => 200,
                                'message' => "File is Uploaded Successfully.",
                                'response' => $imgNm
                            ]);
                        }
                    }
                } else {
                    return response()->json([
                        'status' => 'error',
                        'status_code' => 201,
                        'message' => "At least one row must be entered."
                    ]);
                }
            }
        } else {
            return response()->json([
                'status' => 'error',
                'status_code' => 201,
                'message' => "File is not valid."
            ]);
        }
    }

    public function getBulkRequest(Request $request)
    {
        $cId = $request->cust_id;
        $resp = [];
        $subServiceList = serviceClasses::subscribeService($cId);
        $resp['subService'] = $subServiceList;

        $bulkReqData = DB::table('bulk_request')->select('id', 'service', 'file_name', 'status', 'upload_time')->get()->toArray();

        $resp['bulkReqData'] = $bulkReqData;

        return response()->json([
            'status' => 'success',
            'status_code' => 200,
            'response' => $resp
        ]);
    }
}
