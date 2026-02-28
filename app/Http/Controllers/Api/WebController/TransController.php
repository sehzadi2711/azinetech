<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Illuminate\Support\Str;
use App\Helpers\transReport;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Helpers\bulkRequestReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class TransController extends Controller
{
    public function Duration(Request $request)
    {
        try {
            $table_prefix = $request->env_type == 'Sandbox' ? 'sandbox' : 'production';
            $cId = $request->cust_id;

            $currentDate = Carbon::now();
            $startDate = @$request->start_date ? Carbon::parse($request->start_date) : null;
            $endDate = @$request->end_date ? Carbon::parse($request->end_date) : null;

            if ($startDate && $endDate) {
                $dateFilter = $startDate;
            } elseif (@$request->duration == 'last30days') {
                $dateFilter = $currentDate->subDays(30);
            } elseif (@$request->duration == 'thismonth') {
                $dateFilter = $currentDate->startOfMonth();
            } else {
                $dateFilter = $currentDate;
            }

            $serviceArray = $request->serviceArray ?? [];
            $validServices = DB::table('cust_serv_subs')->where('kyx_cust_id', $cId)->orderBy('service_name')->selectRaw('UPPER(service_name) as service_name')->pluck('service_name')->toArray();

            $filteredServices = !empty($serviceArray) ? array_intersect($serviceArray, $validServices) : $validServices;

            $query = DB::table('kyx_logs_' . $table_prefix . ' as k')
                ->select('k.request_id', DB::raw('MAX(k.request_at) AS max_request_at'));

            $kycMtArray = $request->kyc_mt ?? [];
            $serviceStatusList = serviceClasses::serviceSt;

            // Join kyc and kyb logs
            $query->leftJoin('kyc_logs_' . $table_prefix . ' as h', function ($join) use ($cId) {
                $join->on('h.request_id', '=', 'k.request_id')
                    ->where('h.customer_id', $cId);
            })->leftJoin('kyb_logs_' . $table_prefix . ' as i', function ($join) use ($cId) {
                $join->on('i.request_id', '=', 'k.request_id')
                    ->where('i.customer_id', $cId);
            });

            foreach ($filteredServices as $service) {
                $service = Str::lower($service);
                if (!empty($kycMtArray)) {
                    $allStatus = [];
                    foreach ($kycMtArray as $statusService) {
                        preg_match('/(.*)\s\((.*)\)/', $statusService, $matches);

                        if (count($matches) == 3) {
                            $status = $matches[1];
                            $service = strtolower($matches[2]);
                            if (isset($serviceStatusList[$service][$status])) {
                                $allStatus[] = explode('-', $serviceStatusList[$service][$status]);
                            }
                        }
                    }
                    if (!empty($allStatus)) {
                        foreach ($allStatus as $serviceOrStatus) {
                            $query->addSelect(
                                DB::raw(
                                    "(SELECT CONCAT(a.service, '-', a.trans_status)
                                                FROM `kyx_logs_sandbox` AS a
                                                WHERE a.request_id = k.request_id
                                                AND a.service = '$serviceOrStatus[0]'
                                                AND a.customer_id = $cId
                                                AND a.trans_status = '$serviceOrStatus[1]'
                                                ORDER BY a.id DESC LIMIT 1) AS $serviceOrStatus[0]"
                                )
                            );
                        }
                    }
                } else {
                    $query->addSelect(
                        DB::raw(
                            "(SELECT CONCAT(a.service, '-', a.trans_status)
                            FROM `kyx_logs_sandbox` AS a
                            WHERE a.request_id = k.request_id
                            AND a.service = '$service'
                            AND a.customer_id = $cId
                            ORDER BY a.id DESC LIMIT 1) AS $service"
                        )
                    );
                }
            }

            if (@$request->kyc_cs) {
                $query->whereIn('i.cs', $request->kyc_cs)
                    ->orWhereIn('h.cs', $request->kyc_cs);
            }

            $query->addSelect(
                DB::raw("GROUP_CONCAT(DISTINCT h.cs) AS cs1"),
                DB::raw("MAX(h.request_at) AS reqAt"),
                DB::raw("GROUP_CONCAT(DISTINCT i.cs) AS kyb_cs1"),
                DB::raw("MAX(i.request_at) AS kyb_reqAt")
            );

            $query->where('k.customer_id', $cId)
                ->whereDate('k.request_at', '>=', $dateFilter)
                ->groupBy('k.request_id');

            $query->orderByDesc('max_request_at');

            $resp['transHistory'] = $query->get();
            if (!empty($request->serviceArray)) {
                $resp['transHistory'] = $resp['transHistory']->filter(function ($item) use ($request) {
                    foreach ($request->serviceArray as $service) {
                        if (property_exists($item, Str::lower($service)) && !is_null($item->{Str::lower($service)})) {
                            return true;
                        }
                    }
                    return false;
                })->values();
            }

            $subServiceList = DB::table('cust_serv_subs')->where('kyx_cust_id', $cId)->orderBy('service_name')->pluck('service_name')->toArray();
            $resp['subService'] = $subServiceList;

            $kycCS = array_values(
                collect($resp['transHistory'])
                    ->pluck('cs1')
                    ->filter()
                    ->map(function ($value) {
                        return explode(',', $value);
                    })
                    ->flatten()
                    ->unique()
                    ->toArray()
            );

            $kybCS = array_values(
                collect($resp['transHistory'])
                    ->pluck('kyb_cs1')
                    ->filter()
                    ->map(function ($value) {
                        return explode(',', $value);
                    })
                    ->flatten()
                    ->unique()
                    ->toArray()
            );

            $resp['kycCS'] = array_values(array_unique(array_merge($kycCS, $kybCS)));

            return response()->json([
                'status' => 200,
                'response' => $resp
            ]);
        } catch (\Exception $e) {
            // Handle the exception and return a response with an error message
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
        $subServiceList = serviceClasses::subscribeService($cId);
        $resp['subService'] = $subServiceList;

        $kycCS = array_values(collect($resp['transHistory'])->pluck('cs1')->filter()->unique()->toArray());
        $kybCS = array_values(collect($resp['transHistory'])->pluck('kyb_cs1')->filter()->unique()->toArray());
        $resp['kycCS'] = array_merge($kycCS, $kybCS);
        return response()->json([
            'status' => 200,
            'response' => $resp
        ]);
    }

    public function search(Request $request)
    {
        $cId = $request->cust_id;
        $env_type = $request->env_type;
        if ($env_type == "Production") {
            $getSearch = DB::table('kyx_logs_production')->select('request_id');
        } else {
            $getSearch = DB::table('kyx_logs_sandbox')->select('request_id');
        }
        $getSearch->where('customer_id', $cId);
        if (!empty($request->tra_req_id)) {
            $getSearch->where('request_id', $request->tra_req_id);
            $getSearch->orWhere('trans_id', $request->tra_req_id);
        }
        $result = $getSearch->first();
        if($result){
            return response()->json([
                'status' => 200,
                'response' => $result
            ]);
        }else{
            return response()->json([
                'status' => 404,
                'message' => 'No records found'
            ]);
        }
    }

    public function transRptView(Request $request)
    {
        try {
            $env_type = $request->env_type;
            $currentDate = Carbon::now();
            $pdfName = time() . uniqid() . '.pdf';
            if ($request->duration == 'last30days') {
                $dateFilter = $currentDate->subDays(30);
            } elseif ($request->duration == 'thismonth') {
                $dateFilter = $currentDate->startOfMonth();
            } else {
                $dateFilter = $currentDate;
            }

            // Fetch logs for the last 30 days
            $aml_logs = DB::table($env_type === "Production" ? "aml_logs_production" : "aml_logs_sandbox")
                ->where('request_id', $request->req_id)
                ->where('customer_id', $request->cust_id)
                ->where('request_at', '>=', $dateFilter)
                ->orderBy('request_at', 'desc')
                ->get()
                ->toArray();

            $kyc_logs = DB::table($env_type === "Production" ? "kyc_logs_production" : "kyc_logs_sandbox")
                ->where('request_id', $request->req_id)
                ->where('customer_id', $request->cust_id)
                ->where('request_at', '>=', $dateFilter)
                ->orderBy('request_at', 'desc')
                ->get()
                ->toArray();

            $kyc_age_logs = DB::table($env_type === "Production" ? "ageverify_logs_production" : "ageverify_logs_sandbox")
                ->where('request_id', $request->req_id)
                ->where('customer_id', $request->cust_id)
                ->where('request_at', '>=', $dateFilter)
                ->orderBy('request_at', 'desc')
                ->get()
                ->toArray();

            $kyb_logs = DB::table($env_type === "Production" ? "kyb_logs_production" : "kyb_logs_sandbox")
                ->where('request_id', $request->req_id)
                ->where('customer_id', $request->cust_id)
                ->where('request_at', '>=', $dateFilter)
                ->orderBy('request_at', 'desc')
                ->get()
                ->toArray();

            $social_logs = DB::table($env_type === "Production" ? "social_logs_production" : "social_logs_sandbox")
                ->where('request_id', $request->req_id)
                ->where('customer_id', $request->cust_id)
                // ->where('request_at', '>=', $dateFilter)
                ->orderBy('request_at', 'desc')
                ->get()
                ->toArray();

            $trust_logs = [];
            if ($env_type != "Production") {
                $trust_logs = DB::table("trust_logs_sandbox")
                    ->where('request_id', $request->req_id)
                    ->where('customer_id', $request->cust_id)
                    ->where('request_at', '>=', $dateFilter)
                    ->orderBy('request_at', 'desc')
                    ->get()
                    ->toArray();
            }

            // Scan Logs Start
            $scan_logs = [];
            $scan_tableName =  ($env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
            $scan_trans_id = DB::table($scan_tableName)
                ->select('id', 'trans_id', 'service', 'request_id')
                ->where('request_id', $request->req_id)
                ->where('customer_id', $request->cust_id)
                ->where('service', 'scan')
                ->orderBy('request_at', 'desc')
                ->first();

            if ($scan_trans_id) {
                if ($env_type === "Production") {
                    $token = "lNFgSpQrdePsRwX2UG6lMIMTR0v8PagXAc3GyeOb6Mo6MuSkkFM6tNsnyb95kE6T";
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $token,
                        'Content-Type' => 'application/json'
                    ])->get('https://prod.idmvalidate.com/verify/identifier/' . $scan_trans_id->trans_id);
                } else {
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('7b3da9efc5a246ee83ad5ed1967a2b01:36344c07370c416ca422238f6f9e151d'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://sandbox.idmvalidate.com/token', $paramGenToken);

                    $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                    if ($genToken) {
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://sandbox.idmvalidate.com/verify/identifier/' . $scan_trans_id->trans_id);
                    }
                }
                $scan_logs[] = $response->json();
            }
            // Scan Logs End

            $live_logs = [];
            $live_tableName =  ($env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
            $live_trans_id = DB::table($live_tableName)
                ->select('id', 'trans_id', 'service', 'request_id')
                ->where('request_id', $request->req_id)
                ->where('customer_id', $request->cust_id)
                ->where('service', 'live')
                ->orderBy('request_at', 'desc')
                ->first();
            if ($live_trans_id) {
                if ($env_type === "Production") {
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('16bf9d66f76f4e869b0f801457f5480f:69f3bbf28f9c479bb231adf6a2c839b4'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://prod.idmvalidate.com/token', $paramGenToken);

                    $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                    if ($genToken) {
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://prod.idmvalidate.com/verify/identifier/' . $live_trans_id->trans_id);
                    }
                } else {
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('4bf00246af7f4e02a4f053ba01f6d46a:4e0dec26506747bc8c4a6ae4dd25696e'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://sandbox.idmvalidate.com/token', $paramGenToken);

                    $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                    if ($genToken) {
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://sandbox.idmvalidate.com/verify/identifier/' . $live_trans_id->trans_id);
                    }
                }
                $live_logs[] = $response->json();
            }
            $data = [
                'aml_logs' => $aml_logs,
                'kyc_logs' => $kyc_logs,
                'kyb_logs' => $kyb_logs,
                'kyc_age_logs' => $kyc_age_logs,
                'social_logs' => $social_logs,
                'scan_logs' => $scan_logs,
                'live_logs' => $live_logs,
                'trust_logs' => $trust_logs,
            ];
            $pdf = Pdf::loadView('reactPDF/transactionPDF', $data);
            $filePath = storage_path('app/public/report/trans-details/' . $pdfName);
            $directory = storage_path('app/public/report/trans-details');
            if (!file_exists($directory)) {
                mkdir($directory, 0777, true);
            }
            $pdf->save($filePath);
            if (count(array_filter($data, fn($log) => !empty($log))) > 0) {
                return response()->json([
                    'status' => 200,
                    'response' => $pdfName
                ]);
            } else {
                return response()->json([
                    'status' => 404,
                    'message' => 'Record Not Found.'
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    public function transRptDelete(Request $request)
    {
        $filePath = storage_path('app/public/report/trans-details/' . $request->file_name); // Adjust the path as needed

        if (File::exists($filePath)) {
            File::delete($filePath);
        }
        return response()->json([
            'status' => 200,
            'message' => 'Successfully file unlink'
        ]);
    }

    public function cronReportGen(Request $request)
    {
        $penRpts = DB::table('report_history')->select('id', 'c_id', 'report_id', 'request', DB::raw('(select `profile_pic` from `customers` where `customers`.`id` = `report_history`.`c_id`) as profile_pic'))->where('report_status', '0')->get();
        foreach ($penRpts as  $penRpt) {
            $request = json_decode($penRpt->request);
            if ($request->report_by == 'date_range') {
                $data = transReport::dateRange($request);
            } elseif ($request->report_by == 'requ_id') {
                $data = transReport::requestID($request);
            } else {
                $data = transReport::transID($request);
            }

            PDF::setOptions(['isHtml5ParserEnabled' => true, 'isPhpEnabled' => true]);
            $pdf = Pdf::loadView('reactPDF/transactionPDF', $data);
            if (count(array_filter($data, fn($log) => !empty($log))) > 0) {
                $filePath = storage_path('app/public/report/all-service/' . $penRpt->report_id . '.pdf');
                $directory = storage_path('app/public/report/all-service');
                if (!file_exists($directory)) {
                    mkdir($directory, 0777, true);
                }
                $pdf->save($filePath);
                DB::table('report_history')
                    ->where('id', $penRpt->id)
                    ->update([
                        'report_status' => 1,
                        'file_name' => $penRpt->report_id . '.pdf',
                    ]);
                echo "Success fully Generate Reports " . $penRpt->report_id . "\n";
            } else {
                DB::table('report_history')
                    ->where('id', $penRpt->id)
                    ->update([
                        'report_status' => 2,
                    ]);
                echo "Failed & Not found any records " . $penRpt->report_id . "\n";
            }
        }
    }

    public function kycExcel()
    {
        $pendExlSheet = DB::table('bulk_request')->select('id', 'service', 'file_name', 'status', 'cust_id', 'kyx_id', 'env_type')->where('status', '1')->get();
        foreach ($pendExlSheet as $pendExl) {
            $filePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);
            $credential = [
                'cust_id' => $pendExl->cust_id,
                'kyx_id' => $pendExl->kyx_id,
                'env_type' => $pendExl->env_type,
            ];
            if (file_exists($filePath)) {
                $handle = fopen($filePath, 'r');
                if ($handle !== false) {
                    $csvData = [];
                    while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                        $csvData[] = $data;
                    }
                    fclose($handle);
                    if ($pendExl->service == 'KYC') {
                        $data = bulkRequestReport::kyc($csvData, $credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);

                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id",
                            "country_code",
                            "source",
                            "request_id",
                            "first_name",
                            "last_name",
                            "middle_name",
                            "age",
                            "gender",
                            "city",
                            "state",
                            "zip",
                            "address",
                            "address1",
                            "address2",
                            "phone",
                            "yob",
                            "dob",
                            "id_num",
                            "id_type",
                            "email",
                            "marital_status",
                            "id_status",
                            "request",
                            "response"
                        ];
                        fputcsv($output, $headers);

                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['country_code']) ? $row['country_code'] : '',
                                isset($row['source']) ? $row['source'] : '',
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['first_name']) ? $row['first_name'] : '',
                                isset($row['last_name']) ? $row['last_name'] : '',
                                isset($row['middle_name']) ? $row['middle_name'] : '',
                                isset($row['age']) ? $row['age'] : '',
                                isset($row['gender']) ? $row['gender'] : '',
                                isset($row['city']) ? $row['city'] : '',
                                isset($row['state']) ? $row['state'] : '',
                                isset($row['zip']) ? $row['zip'] : '',
                                isset($row['address']) ? $row['address'] : '',
                                isset($row['address1']) ? $row['address1'] : '',
                                isset($row['address2']) ? $row['address2'] : '',
                                isset($row['phone']) ? $row['phone'] : '',
                                isset($row['yob']) ? $row['yob'] : '',
                                isset($row['dob']) ? $row['dob'] : '',
                                isset($row['id_num']) ? $row['id_num'] : '',
                                isset($row['id_type']) ? $row['id_type'] : '',
                                isset($row['email']) ? $row['email'] : '',
                                isset($row['marital_status']) ? $row['marital_status'] : '',
                                isset($row['id_status']) ? $row['id_status'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    } else if ($pendExl->service == 'KYB') {
                        $data = bulkRequestReport::kyb($csvData, $credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);

                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id",
                            "request_type",
                            "request_id",
                            "company_name",
                            "country_code",
                            "source",
                            "state",
                            "officer_name",
                            "officer_id",
                            "company_number",
                            "request",
                            "response"
                        ];
                        fputcsv($output, $headers);

                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['request_type']) ? $row['request_type'] : '',
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['company_name']) ? $row['company_name'] : '',
                                isset($row['country_code']) ? $row['country_code'] : '',
                                isset($row['source']) ? $row['source'] : '',
                                isset($row['state']) ? $row['state'] : '',
                                isset($row['officer_name']) ? $row['officer_name'] : '',
                                isset($row['officer_id']) ? $row['officer_id'] : '',
                                isset($row['company_number']) ? $row['company_number'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    } else if ($pendExl->service == 'AML') {
                        $data = bulkRequestReport::aml($csvData, $credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);

                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id",
                            "request_type",
                            "request_id",
                            "first_name",
                            "last_name",
                            "middle_name",
                            "name_type",
                            "gender",
                            "city",
                            "state",
                            "zip",
                            "address",
                            "dob",
                            "age",
                            "country",
                            "company_name",
                            "response_type",
                            "monitoring",
                            "request",
                            "response"
                        ];
                        fputcsv($output, $headers);

                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['request_type']) ? $row['request_type'] : '',
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['first_name']) ? $row['first_name'] : '',
                                isset($row['last_name']) ? $row['last_name'] : '',
                                isset($row['middle_name']) ? $row['middle_name'] : '',
                                isset($row['name_type']) ? $row['name_type'] : '',
                                isset($row['gender']) ? $row['gender'] : '',
                                isset($row['city']) ? $row['city'] : '',
                                isset($row['state']) ? $row['state'] : '',
                                isset($row['zip']) ? $row['zip'] : '',
                                isset($row['address']) ? $row['address'] : '',
                                isset($row['dob']) ? $row['dob'] : '',
                                isset($row['age']) ? $row['age'] : '',
                                isset($row['country']) ? $row['country'] : '',
                                isset($row['company_name']) ? $row['company_name'] : '',
                                isset($row['response_type']) ? $row['response_type'] : '',
                                isset($row['monitoring']) ? $row['monitoring'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    } else if ($pendExl->service == 'SCAN') {
                        $data = bulkRequestReport::scan($csvData, $credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);

                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id",
                            "requestID",
                            "mobile",
                            "name",
                            "country",
                            "dateOfBirth",
                            "callbackURL",
                            "redirectURL",
                            "request",
                            "response"
                        ];
                        fputcsv($output, $headers);

                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['requestID']) ? $row['requestID'] : '',
                                isset($row['mobile']) ? $row['mobile'] : '',
                                isset($row['name']) ? $row['name'] : '',
                                isset($row['country']) ? $row['country'] : '',
                                isset($row['dateOfBirth']) ? $row['dateOfBirth'] : '',
                                isset($row['callbackURL']) ? $row['callbackURL'] : '',
                                isset($row['redirectURL']) ? $row['redirectURL'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    } else if ($pendExl->service == 'LIVE') {
                        $data = bulkRequestReport::live($csvData, $credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);

                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id",
                            "requestID",
                            "mobile",
                            "name",
                            "country",
                            "dateOfBirth",
                            "callbackURL",
                            "redirectURL",
                            "request",
                            "response"
                        ];
                        fputcsv($output, $headers);

                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['requestID']) ? $row['requestID'] : '',
                                isset($row['mobile']) ? $row['mobile'] : '',
                                isset($row['name']) ? $row['name'] : '',
                                isset($row['country']) ? $row['country'] : '',
                                isset($row['dateOfBirth']) ? $row['dateOfBirth'] : '',
                                isset($row['callbackURL']) ? $row['callbackURL'] : '',
                                isset($row['redirectURL']) ? $row['redirectURL'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    } else if ($pendExl->service == 'SOCIAL') {
                        $data = bulkRequestReport::social($csvData, $credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);

                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id",
                            "request_id",
                            "email",
                            "phone",
                            "request",
                            "response"
                        ];
                        fputcsv($output, $headers);

                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['email']) ? $row['email'] : '',
                                isset($row['phone']) ? $row['phone'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    } else if ($pendExl->service == 'TRUST') {
                        $data = bulkRequestReport::trust($csvData, $credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);

                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id",
                            "request_id",
                            "email",
                            "phone",
                            "ip",
                            "request",
                            "response"
                        ];
                        fputcsv($output, $headers);

                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['email']) ? $row['email'] : '',
                                isset($row['phone']) ? $row['phone'] : '',
                                isset($row['ip']) ? $row['ip'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    } else if ($pendExl->service == 'VERIFY') {
                        $data = bulkRequestReport::verify($csvData, $credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);

                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id",
                            "country_code",
                            "source",
                            "request_id",
                            "first_name",
                            "last_name",
                            "middle_name",
                            "age",
                            "age_range",
                            "dob",
                            "yob",
                            "gender",
                            "address",
                            "address1",
                            "address2",
                            "city",
                            "state",
                            "zip",
                            "id_num",
                            "id_type",
                            "phone",
                            "email",
                            "marital_status",
                            "double_verify",
                            "request",
                            "response"
                        ];
                        fputcsv($output, $headers);

                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['country_code']) ? $row['country_code'] : '',
                                isset($row['source']) ? $row['source'] : '',
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['first_name']) ? $row['first_name'] : '',
                                isset($row['last_name']) ? $row['last_name'] : '',
                                isset($row['middle_name']) ? $row['middle_name'] : '',
                                isset($row['age']) ? $row['age'] : '',
                                isset($row['age_range']) ? $row['age_range'] : '',
                                isset($row['dob']) ? $row['dob'] : '',
                                isset($row['yob']) ? $row['yob'] : '',
                                isset($row['gender']) ? $row['gender'] : '',
                                isset($row['address']) ? $row['address'] : '',
                                isset($row['address1']) ? $row['address1'] : '',
                                isset($row['address2']) ? $row['address2'] : '',
                                isset($row['city']) ? $row['city'] : '',
                                isset($row['state']) ? $row['state'] : '',
                                isset($row['zip']) ? $row['zip'] : '',
                                isset($row['id_num']) ? $row['id_num'] : '',
                                isset($row['id_type']) ? $row['id_type'] : '',
                                isset($row['phone']) ? $row['phone'] : '',
                                isset($row['email']) ? $row['email'] : '',
                                isset($row['marital_status']) ? $row['marital_status'] : '',
                                isset($row['double_verify']) ? $row['double_verify'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    }
                } else {
                    echo "Failed to open the file: " . $filePath;
                }
            } else {
                echo "File not found: " . $filePath;
            }
        }
    }
    public function kybSourceInsert(){
        $filePath = storage_path('app/public/report/mastersheet_202412161855.csv');
        if (file_exists($filePath)) {
            $handle = fopen($filePath, 'r');
            if ($handle !== false) {
                $csvData = [];
                while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                    $csvData[] = $data;
                }
                // dd($csvData);
                $filteredData = [];
                foreach($csvData as $kybData){
                    if (isset($kybData[2]) && $kybData[2] === 'KYB') {
                        $filteredData[] = $kybData;
                    }
                }
                // dd($filteredData);
                foreach($filteredData as $kyb){
                    // dd($kyb);
                    $insertArray = [
                        'batch_id' => $kyb[1],
                        'countryname' => $kyb[3],
                        'source' => $kyb[4],
                        'cs' => $kyb[5],
                        'supplier' => $kyb[6],
                        'status' => $kyb[7],
                        'countrycode' => $kyb[13],   
                        'created_at' => Carbon::now()->format('Y-m-d H:i:s'),   
                        'updated_at' => null,   
                    ];
                    $qry = DB::table('kyb_mastersheet')->insert($insertArray);
                    if($qry){
                        echo 'donne';
                    }else{
                        echo 'errorr';
                    }
                }

                // fclose($handle);
            }
        }
    }
}
