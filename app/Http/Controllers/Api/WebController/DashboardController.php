<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Elastic\Elasticsearch\ClientBuilder;

class DashboardController extends Controller {
    
    public function Duration(Request $request){
        $graphDt = array();
        $resp = array();
        $database = env('DB_DATABASE');
        $tableName = $request->environment === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
        
        $kyx_id = $request->kyx_id;
        $cust_id = $request->cust_id; // 2

        $subService = DB::table('cust_serv_subs as cs')
            ->select('cs.kyx_cust_id', 'cs.service_name', 'sv.service_content')
            ->join('services as sv','sv.service_name','cs.service_name')
            ->where('cs.activation_status',1)->where('cs.kyx_cust_id',$cust_id)
            ->pluck('service_content', 'service_name')
            ->toArray();

        $subServices = DB::table('cust_serv_subs as cs')
            ->select('cs.kyx_cust_id','cs.service_name','cs.activation_status','sv.service_content','sv.service_route','sv.service_url','sv.service_icon')
            ->join('services as sv','sv.service_name','cs.service_name')
            ->where('cs.activation_status',1)->where('cs.kyx_cust_id',$cust_id)
            ->get()->toArray();
        
        $subServiceList = serviceClasses::subscribeService($cust_id);
        $disService = DB::table('services')->select('service_name','service_content','service_route','service_url','service_icon','activation_status')
            ->where('activation_status',1)
            ->get()->toArray();
        
        $disableservices = array_filter($disService, function ($disServices) use ($subServiceList) {
            return !in_array($disServices->service_name, $subServiceList);
        });

        $resp['srvContent'] = array_intersect_key($subService, array_flip($subServiceList));
        $resp['disableservices'] = array_values($disableservices);
        $resp['subService'] = array_values($subServices);
        
        if($request->has('duration')){
            DB::table('customers')->where('id',$cust_id)->update(['duration' => $request->duration]);
        }elseif(@$request->action == 'changeEnv'){
            DB::table('customers')->where('id',$cust_id)->update(['environment' => $request->environment]);
        }elseif(@$request->theme_change){
            DB::table('kyx_master')->where('id',$kyx_id)->update(['theme' => $request->theme_change]);
        }
       
        //count data
            $cntQry = DB::table($tableName)->select(DB::raw('COUNT(id) as count'),'service')->where('customer_id',$cust_id);
            if($request->duration == 'last30days'){
                $cntQry->whereRaw('date(`request_at`) BETWEEN CURDATE() - INTERVAL 30 DAY AND CURDATE()');
            }else{
                $dtfirst = date('Y-m-').'01';
                $cntQry->whereRaw('date(`request_at`) BETWEEN "'.$dtfirst.'" AND CURDATE()');
            }
            $cntQry->groupBy('service');
            $result = $cntQry->get()->keyBy('service');
            
            foreach ($subServiceList as $service) {
                $resp['transCount'][$service] = $result->get($service)->count ?? 0;
            }
        //end

        //graph
            $stackCat = [];
            $startDate = ($request->duration == 'last30days') ? Carbon::now()->subDays(30) : Carbon::now()->firstOfMonth();

            $period = CarbonPeriod::create($startDate, Carbon::now());

            foreach ($period as $date) {
                $stackCat[] = $date->format('d-m-Y');
            }
            $datasets = [];
            foreach ($stackCat as $date) {
                $convertedDate = Carbon::createFromFormat('d-m-Y', $date)->toDateString();
                $datasets[$date] = [];
                foreach($subServiceList as $subserName){
                    $datasets[$date][$subserName] = DB::table($tableName)
                        ->where('service', $subserName)
                        ->whereDate('request_at', $convertedDate)
                        ->count();
                }
            }
            
            $stackData = [];
            foreach ($datasets as $date => $datasetValues) {
                foreach ($datasetValues as $service => $count) {
                    if (in_array($service, $subServiceList)) {
                        $stackData[$service]['name'] = ($service === 'verify' ? 'AGE' : 'IDM') . $service;
                        $stackData[$service]['data'][] = $count;
                    }
                }
            }

            $resp['graphData']['stackCat'] = $stackCat;
            $resp['graphData']['stackData'] = array_values($stackData);
        
        //end

        //last transaction
            if($request->environment === "Production"){
                $lateTransQry = "SELECT DISTINCT request_id ,max(`request_at`) AS max_request_at,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_production` AS a WHERE a.`request_id` = `kyx_logs_production`.`request_id` and a.`service` = 'kyc' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS kyc,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_production` AS a WHERE a.`request_id` = `kyx_logs_production`.`request_id` and a.`service` = 'aml' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS aml,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_production` AS a WHERE a.`request_id` = `kyx_logs_production`.`request_id` and a.`service` = 'kyb' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS kyb,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_production` AS a WHERE a.`request_id` = `kyx_logs_production`.`request_id` and a.`service` = 'scan' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS scan,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_production` AS a WHERE a.`request_id` = `kyx_logs_production`.`request_id` and a.`service` = 'live' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS live,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_production` AS a WHERE a.`request_id` = `kyx_logs_production`.`request_id` and a.`service` = 'social' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS social,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_production` AS a WHERE a.`request_id` = `kyx_logs_production`.`request_id` and a.`service` = 'trust' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS trust,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_production` AS a WHERE a.`request_id` = `kyx_logs_production`.`request_id` and a.`service` = 'verify' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS verify,
                    (SELECT GROUP_CONCAT(DISTINCT `cs`) FROM `kyc_logs_production` AS b WHERE b.customer_id = $cust_id AND b.request_id = `kyx_logs_production`.`request_id`) AS cs1,
                    (SELECT max(`request_at`) FROM `kyc_logs_production` AS c WHERE c.customer_id = $cust_id AND c.request_id = `kyx_logs_production`.`request_id`) AS reqAt,
                    (SELECT GROUP_CONCAT(DISTINCT `cs`) FROM `kyb_logs_production` AS d WHERE d.customer_id = $cust_id AND d.request_id = `kyx_logs_production`.`request_id`) AS kyb_cs1,
                    (SELECT max(`request_at`) FROM `kyb_logs_production` AS e WHERE e.customer_id = $cust_id AND e.request_id = `kyx_logs_production`.`request_id`) AS kyb_reqAt
                    FROM `$database`.`kyx_logs_production`
                        WHERE customer_id = $cust_id" ;
                    if($request->duration == 'thismonth'){
                        $lateTransQry .= " AND DATE_FORMAT(request_at, '%Y-%m') = '".date('Y-m')."'";
                        $lateTransQry .= " GROUP BY request_id";
                        $lateTransQry .= " ORDER BY max_request_at DESC LIMIT 10";
                    }else{
                        $lateTransQry .= " AND request_at BETWEEN NOW() - INTERVAL 30 DAY AND NOW() GROUP BY `request_id` ORDER BY max_request_at DESC LIMIT 10 ";
                    }
            }else{
                $lateTransQry = "SELECT DISTINCT request_id ,max(`request_at`) AS max_request_at,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_sandbox` AS a WHERE a.`request_id` = `kyx_logs_sandbox`.`request_id` and a.`service` = 'kyc' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS kyc,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_sandbox` AS a WHERE a.`request_id` = `kyx_logs_sandbox`.`request_id` and a.`service` = 'aml' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS aml,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_sandbox` AS a WHERE a.`request_id` = `kyx_logs_sandbox`.`request_id` and a.`service` = 'kyb' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS kyb,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_sandbox` AS a WHERE a.`request_id` = `kyx_logs_sandbox`.`request_id` and a.`service` = 'scan' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS scan,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_sandbox` AS a WHERE a.`request_id` = `kyx_logs_sandbox`.`request_id` and a.`service` = 'live' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS live,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_sandbox` AS a WHERE a.`request_id` = `kyx_logs_sandbox`.`request_id` and a.`service` = 'social' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS social,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_sandbox` AS a WHERE a.`request_id` = `kyx_logs_sandbox`.`request_id` and a.`service` = 'trust' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS trust,
                    (SELECT CONCAT(`service`,'-',`trans_status`) FROM `kyx_logs_sandbox` AS a WHERE a.`request_id` = `kyx_logs_sandbox`.`request_id` and a.`service` = 'verify' and a.`customer_id` = $cust_id order by a.id desc limit 1) AS verify,
                    (SELECT GROUP_CONCAT(DISTINCT `cs`) FROM `kyc_logs_sandbox` AS b WHERE b.customer_id = $cust_id AND b.request_id = `kyx_logs_sandbox`.`request_id`) AS cs1,
                    (SELECT max(`request_at`) FROM `kyc_logs_sandbox` AS c WHERE c.customer_id = $cust_id AND c.request_id = `kyx_logs_sandbox`.`request_id`) AS reqAt,
                    (SELECT GROUP_CONCAT(DISTINCT `cs`) FROM `kyb_logs_sandbox` AS d WHERE d.customer_id = $cust_id AND d.request_id = `kyx_logs_sandbox`.`request_id`) AS kyb_cs1,
                    (SELECT max(`request_at`) FROM `kyb_logs_sandbox` AS e WHERE e.customer_id = $cust_id AND e.request_id = `kyx_logs_sandbox`.`request_id`) AS kyb_reqAt
                    FROM `$database`.`kyx_logs_sandbox`
                        WHERE customer_id = $cust_id" ;
                    if($request->duration == 'thismonth'){
                        $lateTransQry .= " AND DATE_FORMAT(request_at, '%Y-%m') = '".date('Y-m')."'";
                        $lateTransQry .= " GROUP BY request_id";
                        $lateTransQry .= " ORDER BY max_request_at DESC LIMIT 10";
                    }else{
                        $lateTransQry .= " AND request_at BETWEEN NOW() - INTERVAL 30 DAY AND NOW() GROUP BY `request_id` ORDER BY max_request_at DESC LIMIT 10 ";
                    }
            }
            
            $lateTransResult = DB::select($lateTransQry);

            $resp['lateTrans'] = array_map(fn($result) => (array) $result, $lateTransResult);

        //end
        return response()->json([
            'status' => 200,
            'response' => $resp
        ]);
    }
    public function subscriptionMail(Request $request){
        $cId = $request->kyx_id;
        $getUser = DB::table('kyx_master')->select('id','email','first_name')->where('id',$cId)->where('activation_status',1)->where('soft_delete',0)->first(); 
        if (!$getUser) {
            return response()->json([
                'status_code' => 201,
                'status' => 'error',
                'message' => 'User not found or inactive',
            ]);
        }

        $serviceId = $request->route('service');
        $serviceMap = [
            'aml' => 'IDMaml',
            'kyb' => 'IDMkyb',
            'trust' => 'IDMtrust',
            'social' => 'IDMsocial',
            'scan' => 'IDMscan',
            'kyc' => 'IDMkyc',
            'verify' => 'AgeVerify',
            'live' => 'IDMlive',
        ];
        $service = $serviceMap[$serviceId] ?? null;
       
        if($service){
            // Mail send for Subscribe Service.
            \Mail::to($getUser->email)->send(new \App\Mail\subscriptionMail($getUser->email,$service,$getUser->first_name));
            $response = [
                'status_code' => 200,
                'status' => 'success',
                'message' => 'Your Subscription Request Send successfully',
            ];
            return response()->json($response);
        }else{
            $response = [
                'status_code' => 201,
                'status' => 'error',
                'message' => 'Something Went to Wrong, Mail not Send.',
            ];
            return response()->json($response);
        }
    } 
   
}
