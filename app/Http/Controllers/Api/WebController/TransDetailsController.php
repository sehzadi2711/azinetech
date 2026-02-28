<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use serviceClasses;
use genRptTransDetail;
use Illuminate\Http\Request;
use App\Mail\AuthenticationMail;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;

class TransDetailsController extends Controller
{
    public function detail($requestId,Request $request){
		$cId = $request->cust_id;
        $env_type = $request->env_type;
        $tableName =  ($env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
        $serviceList = DB::table($tableName)->select('id','request_id','trans_id','service')->where('request_id',$request->req_id)->orderBy('service')->get();
        
        $subServiceList = serviceClasses::subscribeService($cId);
        $disableservices = [];
        
        foreach($serviceList as $service){
            if(in_array($service->service, $subServiceList)){
                $disableservices[] = $service->service;
            }
        }
        $disableServices = array_values(array_unique($disableservices));
        
            if(!$requestId){
                return response()->json([
                    'status' => 201,
                    'response' => ['Something Went to Wrong']
                ]);
            }
        return response()->json([
            'status' => 200,
            'response' => $disableServices
        ]);
        
    }
    public function serviceDetailsTrans($service_key,Request $request){
        // dd($request->all());
        if(!$service_key){
            return response()->json([
                'status' => 201,
                'response' => ['Something Went to Wrong']
            ]);
        }
        $resp = [];
        $env_type = $request->env_type;
        $requestId = $request->req_id;
        $serviceKey = str_replace("idm_","",$service_key);
        $result = [];
        if($serviceKey == "scan"){
            $tableName =  ($env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
            $trans_id = DB::table($tableName)->select('id','trans_id','service','request_id')->where(['request_id' => $requestId,'service'=>'scan'])->first();
            if($trans_id){
                if($env_type === "Production"){
                    $token = "lNFgSpQrdePsRwX2UG6lMIMTR0v8PagXAc3GyeOb6Mo6MuSkkFM6tNsnyb95kE6T";
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $token,
                        'Content-Type' => 'application/json'
                    ])->get('https://prod.idmvalidate.com/verify/identifier/'.$trans_id->trans_id);
                }else{
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('7b3da9efc5a246ee83ad5ed1967a2b01:36344c07370c416ca422238f6f9e151d'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://sandbox.idmvalidate.com/token',$paramGenToken);
            
                    $genToken = json_decode($gentokenReq->getBody()->getContents(),true);
                    if($genToken){
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://sandbox.idmvalidate.com/verify/identifier/'.$trans_id->trans_id);
                    }
                }
                $result = $response->json();
                // dd($result);
                if(count($result) > 0){
                    if($result['status'] == "success"){
                        $trans_status = "success";
                    }else if($result['status'] == "started"){
                        $trans_status = "started";
                    }else if($result['status'] == "pending"){
                        $trans_status = "warning";
                    }else if($result['status'] == "failed"){
                        $trans_status = "danger";
                    }else if($result['status'] == "timed_out"){
                        $trans_status = "timed_out";
                    }else{
                        $trans_status = "error";
                    }
                    DB::table($tableName)->where('trans_id', $result['identifier'])->update(['trans_status' => $result['status']]);
                }
            }
        }else if($serviceKey == "live"){
            $tableName =  ($env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
            $trans_id = DB::table($tableName)->select('id','trans_id','service','request_id')->where(['request_id' => $requestId,'service'=>'live'])->first();
            if($trans_id){
                if($env_type === "Production"){
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('16bf9d66f76f4e869b0f801457f5480f:69f3bbf28f9c479bb231adf6a2c839b4'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://prod.idmvalidate.com/token',$paramGenToken);
            
                    $genToken = json_decode($gentokenReq->getBody()->getContents(),true);
                    if($genToken){
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://prod.idmvalidate.com/verify/identifier/'.$trans_id->trans_id);
                    }
                }else{
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('4bf00246af7f4e02a4f053ba01f6d46a:4e0dec26506747bc8c4a6ae4dd25696e'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://sandbox.idmvalidate.com/token',$paramGenToken);
            
                    $genToken = json_decode($gentokenReq->getBody()->getContents(),true);
                    if($genToken){
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://sandbox.idmvalidate.com/verify/identifier/'.$trans_id->trans_id);
                    }
                }
                $result = $response->json();
                // dd($result);
                if(count($result) > 0){
                    if($result['status'] == "success"){
                        $trans_status = "success";
                    }else if($result['status'] == "started"){
                        $trans_status = "started";
                    }else if($result['status'] == "pending"){
                        $trans_status = "warning";
                    }else if($result['status'] == "failed"){
                        $trans_status = "danger";
                    }else if($result['status'] == "timed_out"){
                        $trans_status = "timed_out";
                    }else{
                        $trans_status = "error";
                    }
                    DB::table($tableName)->where('trans_id', $result['identifier'])->update(['trans_status' => $result['status']]);
                }
            }
        }else if($serviceKey == "verify"){
            $tableName = ($env_type === "Production") ? "ageverify_logs_production" : "ageverify_logs_sandbox";
            $result = DB::table($tableName)->where(['request_id' => $requestId])->get();
        }else{
            $tableName = ($env_type === "Production" && $serviceKey != 'trust') ? $serviceKey."_logs_production" : (($serviceKey == 'trust') ? "trust_logs_sandbox" : $serviceKey."_logs_sandbox");
            $result = DB::table($tableName)->where(['request_id' => $requestId])->get();
        }
        // dd($result);

        return response()->json([
            'status' => 200,
            'response' => $result,
            'serviceName' => $serviceKey
        ]);
    }
} 
