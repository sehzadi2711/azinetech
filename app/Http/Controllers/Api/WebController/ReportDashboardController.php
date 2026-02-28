<?php

namespace App\Http\Controllers\Api\WebController;

use DateTime;
use DatePeriod;
use DateInterval;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class ReportDashboardController extends Controller {

    public function reportChart(Request $request){
        // dd($request->all());
        $startDate = $endDate = null;
        // $request->start_date = "06-03-2025";
        // $request->end_date = "06-03-2025";
        // $request->start_date = "3/6/2025, 12:03:03 PM"; 
        // $request->end_date = "3/6/2025, 12:03:03 PM"; 
        // $request->start_date = "06/03/2025, 12:19:10";         
        // $request->end_date =  "06/03/2025, 12:19:10"; 
        $startDateTime = $request->start_date;
        $endDateTime = $request->end_date;

        if (strpos($request->start_date, ',') !== false && strpos($request->end_date, ',') !== false) {
            if (strpos($startDateTime, 'AM') !== false || strpos($startDateTime, 'PM') !== false) {
                $startDate = Carbon::createFromFormat('m/d/Y, h:i:s A', $startDateTime)->startOfDay();
                $endDate = Carbon::createFromFormat('m/d/Y, h:i:s A', $endDateTime)->endOfDay();
            } else {
                $startDate = Carbon::createFromFormat('d/m/Y, H:i:s', $startDateTime)->startOfDay();
                $endDate = Carbon::createFromFormat('d/m/Y, H:i:s', $endDateTime)->endOfDay();
            }
        }else{
            if (strpos($startDateTime, '-') !== false) {
                $startDateTime = Carbon::createFromFormat('d-m-Y', $startDateTime)->format('Y-m-d') . ' 00:00:00';
                $endDateTime = Carbon::createFromFormat('d-m-Y', $endDateTime)->format('Y-m-d') . ' 23:59:59';
            }elseif (strpos($startDateTime, '/') !== false) {
                $startDateTime = Carbon::createFromFormat('m/d/Y', $startDateTime)->format('Y-m-d') . ' 00:00:00';
                $endDateTime = Carbon::createFromFormat('m/d/Y', $endDateTime)->format('Y-m-d') . ' 23:59:59';
            }
            $startDate = Carbon::createFromFormat('Y-m-d H:i:s', $startDateTime)->startOfDay();
            $endDate = Carbon::createFromFormat('Y-m-d H:i:s', $endDateTime)->endOfDay();
        }
        // dd($startDate, $endDate);
        $cId = $request->kyx_id;
        $cust_id = $request->cust_id;
        $custSubscribe = serviceClasses::subscribeService($cust_id);
        
        $serviceCounts = $this->getServiceCounts($cust_id, $startDate, $endDate, $request->environment, $request->service ?? []);
        // code for 3d donut and pie chart hits count 
        $pieChartArr = [];
        foreach ($custSubscribe as $subService) {
            $serviceName = strtolower($subService);
        
            if (array_key_exists($serviceName, $serviceCounts)) {
                array_push($pieChartArr, [
                    'name' => strtoupper($serviceName),
                    'y' => $serviceCounts[$serviceName],
                ]);
            }
        }
        $keyToCheck = 'y';
        $pieArrFilter = array_filter($pieChartArr, function ($subarray) use ($keyToCheck) {
            return $subarray[$keyToCheck] !== 0;
        });
        $pieChartCount = array_values($pieArrFilter);
        // end code for 3d donut and pie chart hits count 

        // code for 3d donut and pie chart Percentage 
        $piePercentArr = [];
        $total = array_sum($serviceCounts);
        foreach ($custSubscribe as $subService) {
            $serviceName = strtolower($subService);
        
            if (array_key_exists($serviceName, $serviceCounts)) {
                
                $percent = ($serviceCounts[$serviceName] > 0) ? round(($serviceCounts[$serviceName] / $total) * 100, 2) : 0;
        
                array_push($piePercentArr, [
                    'name' => strtoupper($serviceName),
                    'y' => $percent,
                ]);
            }
        }
        $piePercetArrFilter = array_filter($piePercentArr, function ($subarray) use ($keyToCheck) {
            return $subarray[$keyToCheck] !== 0;
        });
        $pieChartPertange = array_values($piePercetArrFilter);

        // end code for 3d donut and pie chart Percentage 
        
        // Service Datatable Array

        $serviceData = [];
        foreach ($custSubscribe as $subService) {
            $serviceName = strtolower($subService);
            if (array_key_exists($serviceName, $serviceCounts)) {
                $percent = ($serviceCounts[$serviceName] > 0) ? round(($serviceCounts[$serviceName] / $total) * 100, 2) . '%' : '0%';
                
                array_push($serviceData, [
                    'service' => strtoupper($subService),
                    'percent' => $percent,
                    'hitCount' => $serviceCounts[$serviceName],
                    'getStartDate' => $startDate,
                    'getEndDate' => $endDate,
                ]);
            }
        }
        $keyCheckService1 = "percent";
        $keyCheckService2 = "hitCount";

        $dataTableFltr = array_filter($serviceData, function ($subarray) use ($keyCheckService1, $keyCheckService2) {
            return $subarray[$keyCheckService1] !== '0%' && $subarray[$keyCheckService2] !== 0;
        });

        $finalServiceData = array_values($dataTableFltr);
        
        // code for 3d column chart Percentage

        $columnChartPercent1 = [];
        $columnChartpercent2 = [];

        foreach ($custSubscribe as $subService) {
            $serviceName = strtolower($subService);
            if (array_key_exists($serviceName, $serviceCounts)) {
                $percent = ($serviceCounts[$serviceName] > 0) ? round(($serviceCounts[$serviceName] / $total) * 100, 2) : 0;
                
                $columnChartPercent1[] = strtoupper($subService);
                $columnChartpercent2[] = $percent;
            }
        }
        $columnMergedArr = array_combine($columnChartPercent1, $columnChartpercent2);
        
        $columnFilter = array_filter($columnMergedArr, function($value) {
            return $value !== 0;
        });
        $columnChartPercentcat = array_keys($columnFilter);
        $columnChartdatapercent = array_values($columnFilter);
            
        // end code for 3d column chart Percentage

        // code for 3d column chart Hit Count

        $columnChartCount1 = [];
        $columnChartCount2 = [];

        foreach ($custSubscribe as $subService) {
            $serviceName = strtolower($subService);
            if (array_key_exists($serviceName, $serviceCounts)) {
                $hitCount = $serviceCounts[$serviceName];
                
                $columnChartCount1[] = strtoupper($subService);
                $columnChartCount2[] = $hitCount;
            }
        }
        $columnCountMergedArr = array_combine($columnChartCount1, $columnChartCount2);
        
        $columnCountFilter = array_filter($columnCountMergedArr, function($value) {
            return $value !== 0;
        });
        $columnChartHitcat = array_keys($columnCountFilter);
        $columnChartdataHits = array_values($columnCountFilter);

        // end code for 3d column chart Hit Count
        $response = [
            'chart_type' => $request->chart_opt,
            'serviceData' => $finalServiceData,
            'subService' => $custSubscribe,
            'status_code' => 200,
            'status' => 'success',
        ];
    
        if ($request->chart_opt == "pie_chart"){
            $response['pieChartPertange'] = $pieChartPertange;
            $response['pieChartCount'] = $pieChartCount;
        } elseif ($request->chart_opt == "pie_donut_chart"){
            $response['pieChartCountDonut'] = $pieChartCount;
            $response['pieChartPercentDonut'] = $pieChartPertange;
        } elseif ($request->chart_opt == "bar_chart") {
            $response['columnChartcat'] = $columnChartPercentcat;
            $response['columnChartdata'] = $columnChartdatapercent;
            $response['columnChartHitcat'] = $columnChartHitcat;
            $response['columnChartdataHits'] = $columnChartdataHits;
        }
        return response()->json($response);
        
    }
    private function getServiceCounts($cust_id, $startDate, $endDate, $environment, $services = []){
        $startDate = Carbon::parse($startDate)->toDateString();
        $endDate = Carbon::parse($endDate)->toDateString();

        $start_Date = $startDate . ' 00:00:00';
        $end_Date = $endDate . ' 23:59:59';
       
        $serviceTableName = ($environment == "Production") ? "kyx_logs_production" : "kyx_logs_sandbox";
        $query = DB::table($serviceTableName)->where('customer_id', $cust_id)->whereBetween('request_at', [$start_Date, $end_Date]);
            
        if (!empty($services)) {
            $query->whereIn('service', $services);
        }
        $serviceCounts = [
            'kyc' => 0,
            'kyb' => 0,
            'aml' => 0,
            'scan' => 0,
            'social' => 0,
            'trust' => 0,
            'live' => 0,
            'verify' => 0,
        ];
        $results = $query->get(['service']);

        foreach ($results as $result) {
            if (array_key_exists($result->service, $serviceCounts)) {
                $serviceCounts[$result->service]++;
            }
        }
        return $serviceCounts;
    }
    public function individualService(Request $request){
        // dd($request->all());
        $startDate = Carbon::parse($request->startDate)->startOfDay();
        $endDate = Carbon::parse($request->endDate)->endOfDay();

        $stackCat = [];
        $currentDate = clone $startDate;

        while ($currentDate <= $endDate) {
            $stackCat[] = $currentDate->format('d-m-Y');
            $currentDate->addDay();
        }

        $service = strtolower($request->service);
        if (empty($service)) {
            return response()->json([
                'status' => 201,
                'message' => 'Service Not Selected',
            ]);
        }
        
        if($service == 'verify'){
            $tableName = ($request->environment == "Production") ? "ageverify_logs_production" : "ageverify_logs_sandbox";
        }elseif($service == 'live' || $service == 'scan'){
            $tableName = ($request->environment == "Production") ? "kyx_logs_production" : "kyx_logs_sandbox";
        }else{
            $tableName = ($request->environment == "Production") ? $service."_logs_production" : $service."_logs_sandbox";
        }
        $qryStartDate = date("Y-m-d", strtotime(reset($stackCat))). " 00:00:00";
        $qryEndDate = date("Y-m-d", strtotime(end($stackCat))). " 23:59:59";

        $resultQry = DB::table($tableName)->select(DB::raw('DATE(request_at) as date'), 'trans_status', DB::raw('COUNT(*) as count'))
            ->where('user_id', $request->kyx_id)
            ->whereBetween('request_at', [$qryStartDate , $qryEndDate])
            ->groupBy('date', 'trans_status');
        
        if($service == 'live' || $service == 'scan'){
            $resultQry->where('service', $service);
        }
        $resultQry = $resultQry->get();
        $tempArr = collect($resultQry);
        $allserviceRes = $this->getCountsForAllService($service, $tempArr, $stackCat);

        $response = [
            'chart_type' => 'stack_column_chart',
            'indiServiceData' => $allserviceRes[1],
            'stackCat' => $stackCat,
            'stackData' => $allserviceRes[0],
            'status_code' => 200,
            'status' => 'success',
        ];
        return response()->json([
            'status' => 200,
            'response' => $response
        ]);
    }
    private function getCountsForAllService($serviceName, $tempArr = [], $stackCat = []){
        if($serviceName == 'kyc'){
            $resp = array_map(function($tag) use ($tempArr){
                $countArr = array();
    
                $noMatch = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','No Match');
                $matchCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Match');
                $failedCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Failed');
    
                $countArr['No Match'] = ($noMatch->count() > 0) ? $noMatch->first()->count : 0;
                $countArr['Match'] = ($matchCount->count() > 0) ? $matchCount->first()->count : 0;
                $countArr['Failed'] = ($failedCount->count() > 0) ? $failedCount->first()->count : 0;
                
                return $countArr;
            },$stackCat);

            $noMatchArray = [];
            $matchArray = [];
            $failedArray = [];
    
            foreach ($resp as $item) {
                $noMatchArray[] = $item["No Match"];
                $matchArray[] = $item["Match"];
                $failedArray[] = $item['Failed'];
            }
            $datasets = [
                'Match' => $matchArray,
                'No Match' => $noMatchArray,
                'Failed' => $failedArray,
            ];

            $stackData = [];
            foreach ($datasets as $name => $data) {
                $stackData[] = ['name' => $name, 'data' => $data];
            }
            // for Table data
            $indiServiceData = [];
            foreach($stackCat as $tbledate){
                $indiServiceData[] = [
                    'date' => $tbledate,
                    'Match' => 0,
                    'NoMatch' => 0,
                    'Failed' => 0,
                ];
            }
            foreach ($tempArr as $data) {
                $date = date("d-m-Y", strtotime($data->date));
                $transStatus = $data->trans_status;
                $count = $data->count;
                $key = array_search($date, array_column($indiServiceData, 'date'));
        
                if ($key !== false) {
                    if ($transStatus == "Match") {
                        $indiServiceData[$key]['Match'] = $count;
                    }if ($transStatus == "No Match") {
                        $indiServiceData[$key]['NoMatch'] = $count;
                    }if ($transStatus == "Failed") {
                        $indiServiceData[$key]['Failed'] = $count;
                    }
                }
                
            }
            return [$stackData,$indiServiceData];
        }elseif($serviceName == 'aml') {
            $resp = array_map(function($tag) use ($tempArr){
                $countArr = array();
    
                $noMatch = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','No Match');
                $matchCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Match');
                $failedCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Failed');
                $foundCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Found');
                $notFoundCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Not Found');
    
                $countArr['No Match'] = ($noMatch->count() > 0) ? $noMatch->first()->count : 0;
                $countArr['Match'] = ($matchCount->count() > 0) ? $matchCount->first()->count : 0;
                $countArr['Failed'] = ($failedCount->count() > 0) ? $failedCount->first()->count : 0;
                $countArr['Found'] = ($foundCount->count() > 0) ? $foundCount->first()->count : 0;
                $countArr['Not Found'] = ($notFoundCount->count() > 0) ? $notFoundCount->first()->count : 0;
                
                return $countArr;
            },$stackCat);

            $noMatchArray = [];
            $matchArray = [];
            $failedArray = [];
            $foundArray = [];
            $notFoundArray = [];
    
            foreach ($resp as $item) {
                $noMatchArray[] = $item["No Match"];
                $matchArray[] = $item["Match"];
                $failedArray[] = $item['Failed'];
                $foundArray[] = $item['Found'];
                $notFoundArray[] = $item['Not Found'];
            }
            $datasets = [
                'Match' => $matchArray,
                'No Match' => $noMatchArray,
                'Failed' => $failedArray,
                'Found' => $foundArray,
                'Not Found' => $notFoundArray,
            ];

            $stackData = [];
            foreach ($datasets as $name => $data) {
                $stackData[] = ['name' => $name, 'data' => $data];
            }
            // for Table data
            $indiServiceData = [];
            foreach($stackCat as $tbledate){
                $indiServiceData[] = [
                    'date' => $tbledate,
                    'Match' => 0,
                    'NoMatch' => 0,
                    'Failed' => 0,
                    'Found' => 0,
                    'NotFound' => 0,
                ];
            }
            foreach ($tempArr as $data) {
                $date = date("d-m-Y", strtotime($data->date));
                $transStatus = $data->trans_status;
                $count = $data->count;
                $key = array_search($date, array_column($indiServiceData, 'date'));
        
                if ($key !== false) {
                    if ($transStatus == "Match") {
                        $indiServiceData[$key]['Match'] = $count;
                    }if ($transStatus == "No Match") {
                        $indiServiceData[$key]['NoMatch'] = $count;
                    }if ($transStatus == "Failed") {
                        $indiServiceData[$key]['Failed'] = $count;
                    }if ($transStatus == "Found") {
                        $indiServiceData[$key]['Found'] = $count;
                    }if ($transStatus == "Not Found") {
                        $indiServiceData[$key]['NotFound'] = $count;
                    }
                }
                
            }
            return [$stackData,$indiServiceData];
        }elseif($serviceName == 'social' || $serviceName == "trust" || $serviceName == "kyb"){
            $resp = array_map(function($tag) use ($tempArr){
                $countArr = array();
    
                $failedCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Failed');
                $foundCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Found');
                $notFoundCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Not Found');
    
                $countArr['Failed'] = ($failedCount->count() > 0) ? $failedCount->first()->count : 0;
                $countArr['Found'] = ($foundCount->count() > 0) ? $foundCount->first()->count : 0;
                $countArr['Not Found'] = ($notFoundCount->count() > 0) ? $notFoundCount->first()->count : 0;
                
                return $countArr;
            },$stackCat);

            $failedArray = [];
            $foundArray = [];
            $notFoundArray = [];
    
            foreach ($resp as $item) {
                $failedArray[] = $item['Failed'];
                $foundArray[] = $item['Found'];
                $notFoundArray[] = $item['Not Found'];
            }
            $datasets = [
                'Failed' => $failedArray,
                'Found' => $foundArray,
                'Not Found' => $notFoundArray,
            ];

            $stackData = [];
            foreach ($datasets as $name => $data) {
                $stackData[] = ['name' => $name, 'data' => $data];
            }
            // for Table data
            $indiServiceData = [];
            foreach($stackCat as $tbledate){
                $indiServiceData[] = [
                    'date' => $tbledate,
                    'Failed' => 0,
                    'Found' => 0,
                    'NotFound' => 0,
                ];
            }
            foreach ($tempArr as $data) {
                $date = date("d-m-Y", strtotime($data->date));
                $transStatus = $data->trans_status;
                $count = $data->count;
                $key = array_search($date, array_column($indiServiceData, 'date'));
        
                if ($key !== false) {
                    if ($transStatus == "Failed") {
                        $indiServiceData[$key]['Failed'] = $count;
                    }if ($transStatus == "Found") {
                        $indiServiceData[$key]['Found'] = $count;
                    }if ($transStatus == "Not Found") {
                        $indiServiceData[$key]['NotFound'] = $count;
                    }
                }
            }
            return [$stackData,$indiServiceData];
        }elseif($serviceName == "scan" || $serviceName == "live"){
            $resp = array_map(function($tag) use ($tempArr){
                $countArr = array();
    
                // $successCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Success');
                // $startedCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Started');
                // $pendingCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Pending');
                // $failedCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Failed');
                // $expiredCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Expired');
                // $errorCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Error');

                $successCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','success');
                $startedCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','started');
                $pendingCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','in_progress');
                $failedCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','failed');
                $expiredCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','timed_out');
                $errorCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','error');
    
                $countArr['Success'] = ($successCount->count() > 0) ? $successCount->first()->count : 0;
                $countArr['Started'] = ($startedCount->count() > 0) ? $startedCount->first()->count : 0;
                $countArr['Pending'] = ($pendingCount->count() > 0) ? $pendingCount->first()->count : 0;
                $countArr['Failed'] = ($failedCount->count() > 0) ? $failedCount->first()->count : 0;
                $countArr['Expired'] = ($expiredCount->count() > 0) ? $expiredCount->first()->count : 0;
                $countArr['Error'] = ($errorCount->count() > 0) ? $errorCount->first()->count : 0;
                
                return $countArr;
            },$stackCat);

            $failedArray = [];
            $successArray = [];
            $startedArray = [];
            $pendingArray = [];
            $expiredArray = [];
            $errorArray = [];
    
            foreach ($resp as $item) {
                $failedArray[] = $item['Failed'];
                $successArray[] = $item['Success'];
                $pendingArray[] = $item['Pending'];
                $startedArray[] = $item['Started'];
                $expiredArray[] = $item['Expired'];
                $errorArray[] = $item['Error'];
            }
            $datasets = [
                'Failed' => $failedArray,
                'Success' => $successArray,
                'Pending' => $pendingArray,
                'Started' => $startedArray,
                'Expired' => $expiredArray,
                'Error' => $errorArray,
            ];

            $stackData = [];
            foreach ($datasets as $name => $data) {
                $stackData[] = ['name' => $name, 'data' => $data];
            }
            // for Table data
            $indiServiceData = [];
            foreach($stackCat as $tbledate){
                $indiServiceData[] = [
                    'date' => $tbledate,
                    'Failed' => 0,
                    'Success' => 0,
                    'Pending' => 0,
                    'Started' => 0,
                    'Expired' => 0,
                    'Error' => 0,
                ];
            }
            foreach ($tempArr as $data) {
                $date = date("d-m-Y", strtotime($data->date));
                $transStatus = $data->trans_status;
                $count = $data->count;
                $key = array_search($date, array_column($indiServiceData, 'date'));
        
                // if ($key !== false) {
                //     if ($transStatus == "Failed") {
                //         $indiServiceData[$key]['Failed'] = $count;
                //     }if ($transStatus == "Success") {
                //         $indiServiceData[$key]['Success'] = $count;
                //     }if ($transStatus == "Pending") {
                //         $indiServiceData[$key]['Pending'] = $count;
                //     }if ($transStatus == "Started") {
                //         $indiServiceData[$key]['Started'] = $count;
                //     }if ($transStatus == "Expired") {
                //         $indiServiceData[$key]['Expired'] = $count;
                //     }if ($transStatus == "Error") {
                //         $indiServiceData[$key]['Error'] = $count;
                //     }
                // }
                if ($key !== false) {
                    if ($transStatus == "failed") {
                        $indiServiceData[$key]['Failed'] = $count;
                    }if ($transStatus == "success") {
                        $indiServiceData[$key]['Success'] = $count;
                    }if ($transStatus == "in_progress") {
                        $indiServiceData[$key]['Pending'] = $count;
                    }if ($transStatus == "started") {
                        $indiServiceData[$key]['Started'] = $count;
                    }if ($transStatus == "timed_out") {
                        $indiServiceData[$key]['Expired'] = $count;
                    }if ($transStatus == "error") {
                        $indiServiceData[$key]['Error'] = $count;
                    }
                }
            }
            return [$stackData,$indiServiceData];
        }elseif($serviceName == 'verify'){
            $resp = array_map(function($tag) use ($tempArr){
                $countArr = array();
    
                $noFound = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','No Found');
                $verifiedCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Verified');
                $failedCount = $tempArr->where('date',date("Y-m-d", strtotime($tag)))->where('trans_status','Failed');
    
                $countArr['No Found'] = ($noFound->count() > 0) ? $noFound->first()->count : 0;
                $countArr['Verified'] = ($verifiedCount->count() > 0) ? $verifiedCount->first()->count : 0;
                $countArr['Failed'] = ($failedCount->count() > 0) ? $failedCount->first()->count : 0;
                
                return $countArr;
            },$stackCat);

            $noFoundArray = [];
            $verifiedArray = [];
            $failedArray = [];
    
            foreach ($resp as $item) {
                $noFoundArray[] = $item["No Found"];
                $verifiedArray[] = $item["Verified"];
                $failedArray[] = $item['Failed'];
            }
            $datasets = [
                'Verified' => $verifiedArray,
                'No Found' => $noFoundArray,
                'Failed' => $failedArray,
            ];

            $stackData = [];
            foreach ($datasets as $name => $data) {
                $stackData[] = ['name' => $name, 'data' => $data];
            }
            // for Table data
            $indiServiceData = [];
            foreach($stackCat as $tbledate){
                $indiServiceData[] = [
                    'date' => $tbledate,
                    'Verified' => 0,
                    'NoFound' => 0,
                    'Failed' => 0,
                ];
            }
            foreach ($tempArr as $data) {
                $date = date("d-m-Y", strtotime($data->date));
                $transStatus = $data->trans_status;
                $count = $data->count;
                $key = array_search($date, array_column($indiServiceData, 'date'));
        
                if ($key !== false) {
                    if ($transStatus == "Verified") {
                        $indiServiceData[$key]['Verified'] = $count;
                    }if ($transStatus == "No Found") {
                        $indiServiceData[$key]['NoFound'] = $count;
                    }if ($transStatus == "Failed") {
                        $indiServiceData[$key]['Failed'] = $count;
                    }
                }
                
            }
            return [$stackData,$indiServiceData];
        }
    }

}
