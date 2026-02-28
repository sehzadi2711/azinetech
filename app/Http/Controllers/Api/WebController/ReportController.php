<?php

namespace App\Http\Controllers\Api\WebController;

use genRptKyc;
use Carbon\Carbon;
use App\Helpers\genRptTrans;
use App\Helpers\transReport;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class ReportController extends Controller
{

    public function getData(Request $request)
    {
        $cId = $request->cust_id;
        $resp = [];
        $rptData = DB::table('report_history')->select(
            'report_id',
            'report_status',
            'filter_by',
            DB::raw("CASE
                WHEN `filter_by` = 'date_range' then 'Date range'
                WHEN `filter_by` = 'trans_id' then 'Trans. id'
                WHEN `filter_by` = 'requ_id' then 'Req. id'
                ELSE 'None' END as filter_by"),
            'generate_at'
        )
            ->where('c_id', $cId)
            ->orderBy('id', 'desc')->limit(100)->get();

        $resp['rptData'] = $rptData;

        // subscribe Service Name List
        $subServiceList = serviceClasses::subscribeService($cId);
        $resp['subService'] = $subServiceList;

        return response()->json([
            'status' => 200,
            'response' => $resp,
        ]);
    }

    public function generate(Request $request)
    {
        $transId = time() . rand(0000, 9999);
        $cId = $request->cust_id;

        $penRpt = DB::table('report_history')->insertGetId([
            'c_id' => $cId,
            'report_id' => $transId,
            'request' => json_encode($request->all()),
            'filter_by' => $request->report_by,
            'report_status' => 0,
            'generate_at' => Carbon::now()->format('Y-m-d H:i:s')
        ]);

        if ($request->report_by == 'date_range') {
           $data = transReport::dateRange($request);
        } elseif ($request->report_by == 'requ_id') {
            $data = transReport::requestID($request);
        } else {
            $data = transReport::transID($request);
        }

        $pdf = Pdf::loadView('reactPDF/transactionPDF', $data);
        $dataCount = count(array_filter($data, fn($log) => !empty($log)));

        if ($dataCount > 0) {
            if ($dataCount < 100) {
                // Proceed to generate PDF if record count is less than 100
                $filePath = storage_path('app/public/report/all-service/' . $transId . '.pdf');
                $directory = storage_path('app/public/report/all-service');

                if (!file_exists($directory)) {
                    mkdir($directory, 0777, true);
                }

                $pdf->save($filePath);

                // Update the status in the 'report_history' table
                DB::table('report_history')
                    ->where('id', $penRpt)
                    ->update([
                        'report_status' => 1,  // 1 for success
                        'file_name' => $transId . '.pdf',
                    ]);
            }
        } else {
            DB::table('report_history')
                ->where('id', $penRpt)
                ->update([
                    'report_status' => 2,
                ]);
        }

        return response()->json([
            'status' => 200,
            'response' => [
                'result' => true,
                'message' => 'success',
                'report_id' => $transId,
            ],
        ]);
    }

    // public function generate(Request $request)
    // {
    //     $getData = array();
    //     $resp = array();
    //     $transId = time() . rand(0000, 9999);
    //     $pro_pic = $request->profile_pic;
    //     $cId = $request->cust_id;
    //     $services = $request->services;
    //     $transaction_status = $request->transaction_status;
    //     $env_type = $request->env_type;
    //     $hisId = DB::table('report_history')->insertGetId([
    //         'c_id' => $cId,
    //         'report_id' => $transId,
    //         'request' => json_encode($request->all()),
    //         'filter_by' => $request->report_by,
    //         'generate_at' => Carbon::now()->format('Y-m-d H:i:s')
    //     ]);

    //     if (in_array('KYC', $services)) {
    //         $kycQuery = DB::table('kyc_logs_sandbox')->select('trans_id', 'request_id', 'cs', 'request_at', 'response', 'trans_status', DB::raw("NULL AS response_type"), DB::raw("'kyc' AS service_name"));
    //         if (!empty($transaction_status)) {
    //             $kycStatusFound = array_filter($transaction_status, function ($status) {
    //                 return strpos($status, '(KYC)') !== false;
    //             });
    //             if (!empty($kycStatusFound)) {
    //                 $str_implode = implode(',', $kycStatusFound);
    //                 $str_replace = trim(str_ireplace('(KYC)', '', $str_implode));
    //                 $kyc_status_array = array_map('trim', explode(',', $str_replace));
    //                 $kycQuery->whereIn('trans_status', $kyc_status_array);
    //             }
    //         }
    //         if ($request->report_by === 'date_range') {
    //             $frmDt = $request->start_date . ' 00:00:00';
    //             $toDt = $request->end_date . ' 23:59:59';
    //             $kycQuery->whereBetween('request_at', [$frmDt, $toDt]);
    //         } else if ($request->report_by == 'trans_id') {
    //             $kycQuery->whereRaw('FIND_IN_SET(`trans_id`,"' . $request->trans_ids . '")');
    //         } else if ($request->report_by == 'requ_id') {
    //             $kycQuery->whereRaw('FIND_IN_SET(`request_id`,"' . $request->ids . '")');
    //         }
    //         $qry = $kycQuery;
    //     }
    //     if (in_array('AML', $services)) {
    //         $amlQuery = DB::table('aml_logs_sandbox')->select('trans_id', 'request_id', DB::raw("NULL AS cs"), 'request_at', 'response', 'trans_status', 'response_type', DB::raw("'aml' AS service_name"));
    //         if (!empty($transaction_status)) {
    //             $amlStatusFound = array_filter($transaction_status, function ($status) {
    //                 return strpos($status, '(AML)') !== false;
    //             });
    //             if (!empty($amlStatusFound)) {
    //                 $str_implode = implode(',', $amlStatusFound);
    //                 $str_replace = trim(str_ireplace('(AML)', '', $str_implode));
    //                 $aml_status_array = array_map('trim', explode(',', $str_replace));
    //                 $amlQuery->whereIn('trans_status', $aml_status_array);
    //             }
    //         }
    //         if ($request->report_by === 'date_range') {
    //             $frmDt = $request->start_date . ' 00:00:00';
    //             $toDt = $request->end_date . ' 23:59:59';
    //             $amlQuery->whereBetween('request_at', [$frmDt, $toDt]);
    //         } else if ($request->report_by == 'trans_id') {
    //             $amlQuery->whereRaw('FIND_IN_SET(`trans_id`,"' . $request->trans_ids . '")');
    //         } else if ($request->report_by == 'requ_id') {
    //             $amlQuery->whereRaw('FIND_IN_SET(`request_id`,"' . $request->ids . '")');
    //         }
    //         $qry = isset($qry) ? $qry->union($amlQuery) : $amlQuery;
    //     }
    //     if (in_array('KYB', $services)) {
    //         $kybQuery = DB::table('kyb_logs_sandbox')->select('trans_id', 'request_id', 'cs', 'request_at', 'response', 'trans_status', 'response_type', DB::raw("'kyb' AS service_name"));
    //         if (!empty($transaction_status)) {
    //             $kybStatusFound = array_filter($transaction_status, function ($status) {
    //                 return strpos($status, '(KYB)') !== false;
    //             });
    //             if (!empty($kybStatusFound)) {
    //                 $str_implode = implode(',', $kybStatusFound);
    //                 $str_replace = trim(str_ireplace('(KYB)', '', $str_implode));
    //                 $kyb_status_array = array_map('trim', explode(',', $str_replace));
    //                 $kybQuery->whereIn('trans_status', $kyb_status_array);
    //             }
    //         }
    //         if ($request->report_by === 'date_range') {
    //             $frmDt = $request->start_date . ' 00:00:00';
    //             $toDt = $request->end_date . ' 23:59:59';
    //             $kybQuery->whereBetween('request_at', [$frmDt, $toDt]);
    //         } else if ($request->report_by == 'trans_id') {
    //             $kybQuery->whereRaw('FIND_IN_SET(`trans_id`,"' . $request->trans_ids . '")');
    //         } else if ($request->report_by == 'requ_id') {
    //             $kybQuery->whereRaw('FIND_IN_SET(`request_id`,"' . $request->ids . '")');
    //         }
    //         $qry = isset($qry) ? $qry->union($kybQuery) : $kybQuery;
    //     }
    //     if (in_array('SOCIAL', $services)) {
    //         $socQuery = DB::table('social_logs_sandbox')->select('trans_id', 'request_id', DB::raw("NULL AS cs"), 'request_at', 'response', 'trans_status', DB::raw("NULL AS response_type"), DB::raw("'social' AS service_name"));
    //         if (!empty($transaction_status)) {
    //             $socialStatusFound = array_filter($transaction_status, function ($status) {
    //                 return strpos($status, '(SOCIAL)') !== false;
    //             });
    //             if (!empty($socialStatusFound)) {
    //                 $str_implode = implode(',', $socialStatusFound);
    //                 $str_replace = trim(str_ireplace('(SOCIAL)', '', $str_implode));
    //                 $soc_status_array = array_map('trim', explode(',', $str_replace));
    //                 $socQuery->whereIn('trans_status', $soc_status_array);
    //             }
    //         }
    //         if ($request->report_by === 'date_range') {
    //             $frmDt = $request->start_date . ' 00:00:00';
    //             $toDt = $request->end_date . ' 23:59:59';
    //             $socQuery->whereBetween('request_at', [$frmDt, $toDt]);
    //         } else if ($request->report_by == 'trans_id') {
    //             $socQuery->whereRaw('FIND_IN_SET(`trans_id`,"' . $request->trans_ids . '")');
    //         } else if ($request->report_by == 'requ_id') {
    //             $socQuery->whereRaw('FIND_IN_SET(`request_id`,"' . $request->ids . '")');
    //         }
    //         $qry = isset($qry) ? $qry->union($socQuery) : $socQuery;
    //     }
    //     if (in_array('TRUST', $services)) {
    //         $trustQuery = DB::table('trust_logs_sandbox')->select('trans_id', 'request_id', DB::raw("NULL AS cs"), 'request_at', 'response', 'trans_status', DB::raw("NULL AS response_type"), DB::raw("'trust' AS service_name"));
    //         if (!empty($transaction_status)) {
    //             $trustStatusFound = array_filter($transaction_status, function ($status) {
    //                 return strpos($status, '(TRUST)') !== false;
    //             });
    //             if (!empty($trustStatusFound)) {
    //                 $str_implode = implode(',', $trustStatusFound);
    //                 $str_replace = trim(str_ireplace('(TRUST)', '', $str_implode));
    //                 $trust_status_array = array_map('trim', explode(',', $str_replace));
    //                 $trustQuery->whereIn('trans_status', $trust_status_array);
    //             }
    //         }
    //         if ($request->report_by === 'date_range') {
    //             $frmDt = $request->start_date . ' 00:00:00';
    //             $toDt = $request->end_date . ' 23:59:59';
    //             $trustQuery->whereBetween('request_at', [$frmDt, $toDt]);
    //         } else if ($request->report_by == 'trans_id') {
    //             $trustQuery->whereRaw('FIND_IN_SET(`trans_id`,"' . $request->trans_ids . '")');
    //         } else if ($request->report_by == 'requ_id') {
    //             $trustQuery->whereRaw('FIND_IN_SET(`request_id`,"' . $request->ids . '")');
    //         }
    //         $qry = isset($qry) ? $qry->union($trustQuery) : $trustQuery;
    //     }
    //     $getData = $qry->get();
    //     if (empty($getData) || count($getData) == 0) {
    //         // dd($qry->count());
    //         $upArr = ['report_status' => '1', 'file_name' => 'test12.pdf'];

    //         $resp['result'] = true;
    //         $resp['message'] = 'success';
    //         $resp['report_id'] = $transId;
    //         $resp['filter_by'] = $request->report_by;
    //         $resp['report_status'] = 1;
    //         $resp['file_name'] = 'test12.pdf';
    //         $resp['generate_at'] = Carbon::now()->format('Y-m-d H:i:s');

    //         // $upArr = ['report_status' => '2'];
    //         // $resp['result'] = false;
    //         // $resp['message'] = 'not found.';
    //         // $resp['file_name'] = '';
    //     } else if ($getData->count() <= 0) {
    //         // dd($getData);
    //         $collection = collect($getData)->sortByDesc('request_at');

    //         $sortedArray = $collection->values()->toArray();

    //         foreach ($sortedArray as $singleData) {

    //             if ($singleData->service_name == "kyc") {
    //                 $result = genRptKyc::generate($singleData, $singleData->trans_id, $pro_pic);
    //             }
    //             if ($singleData->service_name == "social") {
    //                 $result = genRptKyc::generate($getData, $transId, $pro_pic);
    //             }
    //         }
    //         if ($serviceForRpt == 'kyc') {
    //         } else {
    //             $result = genRptTrans::generate($getData, $transId, $pro_pic);
    //         }

    //         $upArr = ['report_status' => '1', 'file_name' => $transId . '.pdf'];

    //         $resp['result'] = true;
    //         $resp['message'] = 'success';
    //         $resp['report_id'] = $transId;
    //     } else if ($qry->count() > 2) {
    //         dd($qry->count());
    //         $upArr = ['report_status' => '0', 'file_name' => $transId . '.pdf'];

    //         $resp['result'] = true;
    //         $resp['message'] = 'pending';
    //         $resp['file_name'] = '';
    //     } else {

    //         $upArr = ['report_status' => '2'];

    //         $resp['result'] = false;
    //         $resp['message'] = 'not found.';
    //         $resp['file_name'] = '';
    //     }

    //     DB::table('report_history')->where('id', $hisId)->update($upArr);

    //     return response()->json([
    //         'status' => 200,
    //         'response' => $resp,
    //     ]);
    // }

    // test method
    public function genReport()
    {

        $penRpt = DB::table('report_history')->select('id', 'c_id', 'report_id', 'request', DB::raw('(select `profile_pic` from `customers` where `customers`.`id` = `report_history`.`c_id`) as profile_pic'))->where('report_status', '0')->first();

        if ($penRpt) {
            //$wso2Unm = DB::table('cust_serv_subs')->select('username')->where('kyx_cust_id',$penRpt->c_id)->first();

            $request = (object) json_decode($penRpt->request);

            $Qry = DB::table('kyc_logs')->select('trans_id', 'request_id', 'cs', DB::raw("JSON_EXTRACT(`response`, '$.data.first_name.result') as first_name,
                JSON_EXTRACT(`response`,'$.data.middle_name.result') as middle_name,JSON_EXTRACT(`response`, '$.data.last_name.result') as last_name,JSON_EXTRACT(`response`, '$.data.dob.result') as dob,JSON_EXTRACT(`response`, '$.data.gender.result') as gender,JSON_EXTRACT(`response`, '$.data.address.result') as address,
                JSON_EXTRACT(`response`,'$.data.address1.result') as address1,JSON_EXTRACT(`response`, '$.data.address2.result') as address2,JSON_EXTRACT(`response`, '$.data.city.result') as city,JSON_EXTRACT(`response`, '$.data.state.result') as state,
                JSON_EXTRACT(`response`,'$.data.zip.result') as zip,JSON_EXTRACT(`response`, '$.data.phone.result') as phone,JSON_EXTRACT(`response`, '$.data.email.result') as email,JSON_EXTRACT(`response`, '$.data.id_num.result') as id_num"), 'request_at')->where('wso2_username', 'etoro_production@carbon.super');

            if ($request->report_by == 'date_range') {

                $dtArr = explode('-', $request->date_ranger);

                $frmDt = Carbon::createFromFormat('d/m/Y', trim($dtArr[0]))->format('Y-m-d') . ' 00:00:00';
                $toDt = Carbon::createFromFormat('d/m/Y', trim($dtArr[1]))->format('Y-m-d') . ' 23:59:59';

                $Qry->whereBetween('request_at', [$frmDt, $toDt]);
            } else if ($request->report_by == 'trans_id') {
                $Qry->whereRaw('FIND_IN_SET(`trans_id`,"' . $request->ids . '")');
            } else if ($request->report_by == 'requ_id') {
                $Qry->whereRaw('FIND_IN_SET(`request_id`,"' . $request->ids . '")');
            } else {
                $date = Carbon::now()->subDays(7) . ' 00:00:00';
                $Qry->where('request_at', '>=', $date);
            }

            if ($Qry->count() == 0) {
                $upArr = ['report_status' => '2'];
            } else {
                $upArr = ['report_status' => '1', 'file_name' => $penRpt->report_id . '.pdf'];

                $getData = $Qry->get();

                $result = genRptTrans::generate($getData, $penRpt->report_id, $penRpt->profile_pic);
            }

            DB::table('report_history')->where('id', $penRpt->id)->update($upArr);

            return true;
        } else {
            return true;
        }
    }
}
