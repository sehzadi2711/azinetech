<?php

namespace App\Http\Controllers\Api\WebController;

use DateTime;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class KyxRequestController extends Controller {

    public function sourceListKyc(Request $request){
        // dd($request->all());
        if($request->service == 'kyc'){
            $sourceList = DB::table('mastersheet')
                ->select('id','source','cs','countrycode','status')
                ->where('status','active')
                ->where('countrycode',$request->country_code)
                ->orderBy('source','asc')
                ->get()->toArray();
        }else{
            if(!isset($request->country_code) == ""){
                $sourceList = DB::table('ageverify_mastersheet')
                ->select('id','source','cs','countrycode','status')
                ->where('status','active')
                ->where('countrycode',$request->country_code)
                ->orderBy('source','asc')
                ->get()->toArray();
            }else{
                $sourceList = [];
            }
           
        }
        
        return response()->json([
            'status' => 200,
            'response' => $sourceList
        ]);
    }
    public function sourceParamsKyc(Request $request){
        // dd($request->all());
        $countryId = $request->country_code;
        $sourceList = $request->sourceValue;
        $service = $request->service;
        $countrySourceList = [];

        foreach ($sourceList as $source) {
            $countrySourceList[] = $countryId.$source;
        }
        $resp = [
            'getKycRequestData' => [],
            'MendotaryField' => [],
            'OptionalField' => []
        ];
        $kycData = [
            'MendotaryData' => [],
            'OptionalData' => []
        ];
        foreach($countrySourceList as $countrySource){
            // dd($countrySource);
            if($service == 'kyc'){
                $getKycRequestData = DB::table('mastersheet')
                    ->select('id','countryname','source','cs','countrycode','status','updatedsourceofdata','request_id','country_code','first_name','last_name','middle_name','age','dob','yob','gender','address','address1','address2','city','state','zip','id_num','id_type','id_type_desc','phone','email','marital_status','id_status','sample','sample_response')
                    ->where('status','=','active')
                    ->where('cs','=',$countrySource)
                    ->first();
            }else{
                $getKycRequestData = DB::table('ageverify_mastersheet')
                    ->select('id','countryname','source','cs','countrycode','status','updatedsourceofdata','request_id','country_code','first_name','last_name','middle_name','age','dob','yob','gender','address','address1','address2','city','state','zip','id_num','id_type','phone','email','marital_status','double_verify','sample','sample_response')
                    ->where('status','=','active')
                    ->where('cs','=',$countrySource)
                    ->first();
            }
            
            if ($getKycRequestData) {
                $filteredData = collect($getKycRequestData)->filter(function ($value, $key) {
                    return $value !== '-';
                })->all();

                $resp['getKycRequestData'][] = $filteredData;

                $MendotaryField = [];
                $OptionalField = [];
                foreach ($filteredData as $key => $value) {
                    if ($value === 'M') {
                        $MendotaryField[$key] = $value;
                    } elseif ($value === 'O') {
                        $OptionalField[$key] = $value;
                    }
                }
                $kycData['MendotaryData'][] = $MendotaryField;
                $kycData['OptionalData'][] = $OptionalField;
            }
        }

        $kycData['MendotaryData'] = collect($kycData['MendotaryData'])->collapse()->toArray();
        $kycData['OptionalData'] = collect($kycData['OptionalData'])->collapse()->toArray();
        
        $mergeArrayField = array_merge($kycData['OptionalData'],$kycData['MendotaryData']);

        foreach ($mergeArrayField as $field => $value) {
            if ($value === 'M') {
                $resp['MendotaryField'][$field] = $field;
            } elseif ($value === 'O') {
                $resp['OptionalField'][$field] = $field;
            }
        }
        $resp['MendotaryField'] = array_keys($resp['MendotaryField']);
        $resp['OptionalField'] = array_keys($resp['OptionalField']);

        // dd($resp);
        return response()->json([
            'status' => 200,
            'response' => $resp
        ]);
    }
    public function sourceParamsKyb(Request $request){
        // dd($request->all());
        $kybType = $request->kyb_tab;
        $sourceList = $request->sourceValue;

        $paramsList = [];
        
        $resp = [
            'KybMendotaryField' => [],
            'KybOptionalField' => []
        ];
        $kybData = [
            'MendotaryData' => [],
            'OptionalData' => []
        ];
        foreach ($sourceList as $source) {
            $paramsList = serviceClasses::supParamKyb($source, $kybType);

            $MendotaryField = [];
            $OptionalField = [];
            foreach ($paramsList as $key => $value) {
                if ($value === 'M') {
                    $MendotaryField[$key] = $value;
                } elseif ($value === 'O') {
                    $OptionalField[$key] = $value;
                }
            }
            $kybData['MendotaryData'][] = $MendotaryField;
            $kybData['OptionalData'][] = $OptionalField;
        }
        $kybData['MendotaryData'] = collect($kybData['MendotaryData'])->collapse()->toArray();
        $kybData['OptionalData'] = collect($kybData['OptionalData'])->collapse()->toArray();   
        $mergeArrayField = array_merge($kybData['OptionalData'],$kybData['MendotaryData']);

        foreach ($mergeArrayField as $field => $value) {
            if ($value === 'M') {
                $resp['KybMendotaryField'][$field] = $field;
            } elseif ($value === 'O') {
                $resp['KybOptionalField'][$field] = $field;
            }
        }
        $resp['KybMendotaryField'] = array_keys($resp['KybMendotaryField']);
        $resp['KybOptionalField'] = array_keys($resp['KybOptionalField']);

        // dd($resp);
        return response()->json([
            'status' => 200,
            'response' => $resp
        ]);
    }
    public function submitService(Request $request){
        // dd($request->all());
        $reqParams = $request->all();

        // $reqService = ['aml','live','scan','social','trust'];
        $reqService = $reqParams['service'];

        $amlres = [];
        $socialres = [];
        $trustres = [];
        $scanres = [];
        $liveres = [];
        $kycres = [];
        $verifyres = [];
        $kybres = [];

        if(in_array('KYB',$reqService)){
            $kybres = [];
            $allowedParams = serviceClasses::allowedParamKyb($reqParams['kyb_request_type']);
            $allowed_Params = array_flip(array_values($allowedParams));

            $filteredParams = array_intersect_key($reqParams, $allowed_Params);

            $filtered_Params = array_filter($filteredParams, function($value) {
                return !is_null($value); 
            });

            if (isset($reqParams['country'])) {
                $filtered_Params['country_code'] = $reqParams['country'];
                unset($filtered_Params['country']);
            }
            if(isset($filtered_Params['source'])){
                foreach($filtered_Params['source'] as $indSource){
                    $countrySource = strtolower($filtered_Params['country_code']). '-'.$indSource;
                    $filtered_Params['source'] = $indSource;

                    $credentials = serviceClasses::serviceCreditial()['kyb'];
                    if($reqParams['env_type'] == 'Sandbox'){
                        $url = $credentials['sand_url'];
                        $token = $credentials['sand_token'];
                    }else{
                        $url = $credentials['prod_url'];
                        $token = $credentials['prod_token'];
                    }
                    $kybEndPoint = $reqParams['kyb_request_type'] === "company_search" ? "search" : ($reqParams['kyb_request_type'] === "company_detail" ? "details" : "officer/search");
                    $data = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $token,
                    ])->post($url.$kybEndPoint. '?'. http_build_query($filtered_Params));

                    $post = $data->json();
                    $post['countrySource'] = strtoupper($countrySource);
                    $post['response_type'] = $kybEndPoint;
                    
                    if($post['status'] == true && $post['status_code'] == 200){
                        $transaction_id = $post['transaction_id'];
                        $request_id = $post['request_id'];
                        $status = Arr::get($post, 'data', []);
                        $transaction_status = 'Fail';
                        $transaction_class = 'danger';                                                                                                                                                   
                       
                        if (isset($status) && is_array($status) && count($status) > 0) {
                            $transaction_status = 'Found';
                            $transaction_class = 'success';
                        }else if($status == "Record Not Found"){
                            $transaction_status = 'Not Found';
                            $transaction_class = 'warning';
                        }
                        $tableName = $reqParams['env_type'] == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyb_log_id = DB::table($tableName)->select('id','kyb_log_id')->orderByDesc('id')->first();

                        $kyb_log = [
                            'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $reqParams['cust_id'],
                            'user_id' => $reqParams['kyx_id'],
                            'request_id' => $request_id,
                            'request' => http_build_query($filtered_Params),
                            'response' => json_encode($post),
                            'cs' => strtoupper($post['countrySource']),
                            'trans_status' => $transaction_status,
                            'response_type' => $reqParams['kyb_request_type'] === "company_search" ? "company_search" : ($reqParams['kyb_request_type'] === "company_detail" ? "company_details" : "office_search"),
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $request_id,
                            'trans_id' => $transaction_id,
                            'customer_id' => $reqParams['cust_id'],
                            'user_id' => $reqParams['kyx_id'],
                            'service' => 'kyb',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                
                        $kyb_table = $reqParams['env_type'] === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($kyb_table)->insert($kyb_log); 
                        DB::table($kyx_table)->insert($kyx_log);
                    }
                    $kybres[] = $post;
                }
            }
        }
        if(in_array('VERIFY',$reqService)){
            $verifyres = [];
            $allowedParams = serviceClasses::supParamVerify();
            $allowed_Params = array_flip(array_keys($allowedParams));
            $filteredParams = array_intersect_key($reqParams, $allowed_Params);
            $filtered_Params = array_filter($filteredParams, function($value) {
                return !is_null($value); 
            });
            if (isset($reqParams['country'])) {
                $filtered_Params['country_code'] = $reqParams['country'];
                unset($filtered_Params['country']);
            }
            if(isset($filtered_Params['source'])){
                foreach($filtered_Params['source'] as $indSource){
                    $filtered_Params['source'] = $indSource;
                    $filtered_Params['double_verify'] = isset($request->double_verify) && $request->double_verify === "true";
                    // dd($filtered_Params);

                    $credentials = serviceClasses::serviceCreditial()['verify'];
                    if($reqParams['env_type'] == 'Sandbox'){
                        $url = $credentials['sand_url'];
                        $token = $credentials['sand_token'];
                    }else{
                        $url = $credentials['prod_url'];
                        $token = $credentials['prod_token'];
                    }
                    $data = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $token,
                    ])->post($url.http_build_query($filtered_Params));

                    $post = $data->json();
                    $post['countrySource'] = $filtered_Params['country_code'].'-'.$filtered_Params['source'];
                    // dd($post);
                    if(isset($post['status_code']) && $post['status_code'] === 200){
                        $transaction_id = $post['trans_id'];
                        $request_id = $post['request_id'];
                        
                        $messages = array_filter(array_map(function($item) {
                            return Arr::get($item, 'message', null);
                        }, $post));

                        $transaction_status = in_array("Verified Successfully", $messages) ? "Verified" : "No Found";
                        $transaction_class = in_array("Verified Successfully", $messages) ? "success" : "warning";

                        $age_verify_log = [
                            'trans_id' => $transaction_id,
                            'customer_id' => $reqParams['cust_id'],
                            'user_id' =>  $reqParams['kyx_id'],
                            'request_id' => $reqParams['request_id'],
                            'request' => http_build_query($filtered_Params),
                            'response' => json_encode($post),
                            'cs' => $post['countrySource'],
                            'trans_status' => $transaction_status,
                            'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
                            'request_type' => "single_verification",
                        ];
                        
                        $kyx_log = [
                            'request_id' => $request_id,
                            'trans_id' => $transaction_id,
                            'customer_id' => $reqParams['cust_id'],
                            'user_id' =>  $reqParams['kyx_id'],
                            'service' => 'verify',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $ageverify_table = $reqParams['env_type'] === "Production" ? 'ageverify_logs_production' : 'ageverify_logs_sandbox';
                        $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($kyx_table)->insert($kyx_log);
                        DB::table($ageverify_table)->insert($age_verify_log); 
                    }else if(isset($post[0])){
                        if(($post[0]['result']) == true && $post[0]['status_code'] == 200){
                            $transaction_id = $post['trans_id'];
                            $request_id = $post['request_id'];
                            
                            $messages = array_filter(array_map(function($item) {
                                return Arr::get($item, 'message', null);
                            }, $post[0]));

                            $transaction_status = in_array("Verified Successfully", $messages) ? "Verified" : "No Found";
                            $transaction_class = in_array("Verified Successfully", $messages) ? "success" : "warning";

                            $age_verify_log = [
                                'trans_id' => $transaction_id,
                                'customer_id' => $reqParams['cust_id'],
                                'user_id' =>  $reqParams['kyx_id'],
                                'request_id' => $reqParams['request_id'],
                                'request' => http_build_query($filtered_Params),
                                'response' => json_encode($post),
                                'cs' => $post['countrySource'],
                                'trans_status' => $transaction_status,
                                'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
                                'request_type' => "single_verification",
                            ];
                            
                            $kyx_log = [
                                'request_id' => $request_id,
                                'trans_id' => $transaction_id,
                                'customer_id' => $reqParams['cust_id'],
                                'user_id' =>  $reqParams['kyx_id'],
                                'service' => 'verify',
                                'trans_status' => $transaction_class,
                                'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                            ];
                            $ageverify_table = $reqParams['env_type'] === "Production" ? 'ageverify_logs_production' : 'ageverify_logs_sandbox';
                            $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                    
                            DB::table($kyx_table)->insert($kyx_log);
                            DB::table($ageverify_table)->insert($age_verify_log); 
                        }
                    }
                    $verifyres[] = $post;

                }
            }
        }
        if(in_array('KYC',$reqService)){
            $kycres = [];
            $allowedParams = serviceClasses::supParamKyc();
            $allowed_Params = array_flip(array_keys($allowedParams));
            $filteredParams = array_intersect_key($reqParams, $allowed_Params);
            $filtered_Params = array_filter($filteredParams, function($value) {
                return !is_null($value); 
            });
            if (isset($reqParams['country'])) {
                $filtered_Params['country_code'] = $reqParams['country'];
                unset($filtered_Params['country']);
            }
            // dd($filtered_Params);
            if(isset($filtered_Params['source'])){
                foreach($filtered_Params['source'] as $indSource){
                    $countrySource = strtolower($filtered_Params['country_code']). '-'.$indSource;
                    $credentials = serviceClasses::serviceCreditial()['kyc'];
                    $url = $credentials['url'];
                    $token = $credentials['token'];
                    $data = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $token,
                    ])->post($url . $countrySource. '/2.1?'. http_build_query($filtered_Params));
                    $post = $data->json();
                    $post['countrySource'] = $countrySource;

                     // add transactions logs in table
                    if($post['status'] == true && $post['status_code'] == 200){
                        $transaction_id = $post['transaction_id'];
                        $request_id = $post['request_id'];
                        $status = Arr::get($post, 'data', []);
                        $transaction_status = 'Match';
                        $transaction_class = 'success';

                        foreach ($status as $result) {
                            if (isset($result['result']) && $result['result'] === 'No Match') {
                                $transaction_status = 'No Match';
                                $transaction_class = 'warning';
                            }
                        }
                        $tableName = $reqParams['env_type'] == "Production" ? 'kyc_logs_production' : 'kyc_logs_sandbox';
                        $kyc_log_id = DB::table($tableName)->select('id','kyc_log_id')->orderByDesc('id')->first();
                
                        $kyc_log = [
                            'kyc_log_id' => $kyc_log_id ? $kyc_log_id->kyc_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'wso2_username' => 'etoro_production@carbon.super',
                            'customer_id' => $reqParams['cust_id'],
                            'user_id' =>  $reqParams['kyx_id'],
                            'request_id' => $request_id,
                            'request' => http_build_query($filtered_Params),
                            'response' => json_encode($post),
                            'cs' => $filtered_Params['country_code']. '-'.$indSource,
                            'trans_status' => $transaction_status,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        
                        $kyx_log = [
                            'request_id' => $request_id,
                            'trans_id' => $transaction_id,
                            'customer_id' => $reqParams['cust_id'],
                            'user_id' =>  $reqParams['kyx_id'],
                            'service' => 'kyc',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                
                        $kyc_table = $reqParams['env_type'] === "Production" ? 'kyc_logs_production' : 'kyc_logs_sandbox';
                        $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($kyx_table)->insert($kyx_log);
                        DB::table($kyc_table)->insert($kyc_log); 
                    }
                    $kycres[] = $post;
                }
            }
        }
        if(in_array('AML',$reqService)){
            if($request->aml_Key == "verifyTab" && $request->name_type == "p"){
                $allowedParams = serviceClasses::supParamAml['verify_person'];
                $allowed_Params = array_flip($allowedParams);

                $filteredParams = array_intersect_key($reqParams, $allowed_Params);
                
                $filtered_Params = array_filter($filteredParams, function($value) {
                    if (is_array($value)) {
                        return !empty(array_filter($value, function($subValue) {
                            return !is_null($subValue) && $subValue !== "";
                        }));
                    }
                    return !is_null($value) && $value !== "";
                });

                // $filtered_Params['dob'] = isset($request->dob['startDate']) && !empty($request->dob['startDate']) ? (new DateTime($request->dob['startDate']))->format('Y-m-d') : '';
                if (isset($request->dob['startDate']) && !empty($request->dob['startDate'])) {
                    $filtered_Params['dob'] = (new DateTime($request->dob['startDate']))->format('Y-m-d');
                } else {
                    unset($filtered_Params['dob']);
                }
                
                if($reqParams['env_type'] == 'Sandbox'){
                    $credentials = serviceClasses::serviceCreditial()['aml'];
                    $url = $credentials['sand_url'];  
                    $token = $credentials['sand_token'];  
                }else{
                    $credentials = serviceClasses::serviceCreditial()['aml'];
                    $url = $credentials['prod_url']; 
                    $token = $credentials['prod_token'];
                }
                $data = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                ])->post($url . 'verify', $filtered_Params);
                $amlres['person_verify_res'] = json_decode($data->getBody()->getContents());

                if($amlres['person_verify_res']->status == true && $amlres['person_verify_res']->status_code == 200){
                    $transaction_id = $amlres['person_verify_res']->transaction_id;
                    $request_id = $amlres['person_verify_res']->request_id;
            
                    $status = Arr::get($amlres['person_verify_res'], 'data', []);
                    $transaction_status = 'Fail';
                    $transaction_class = 'danger';
            
                    foreach ($status as $result) {
                        if (isset($result['result']) && $result['result'] === 'No Match') {
                            $transaction_status = 'No Match';
                            $transaction_class = 'success';
                            break;
                        }else{
                            $transaction_status = 'Match';
                            $transaction_class = 'warning';
                        }
                    }
                    $tableName = $reqParams['env_type'] == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();
        
                    $aml_log = [
                        'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'request_id' => $request_id,
                        'request' => http_build_query($filtered_Params),
                        'response' => json_encode($amlres['person_verify_res']),
                        'country' => isset($filtered_Params['country']) ? $filtered_Params['country'] : '',
                        'trans_status' => $transaction_status,
                        'response_type' => 'person_verify',
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $kyx_log = [
                        'request_id' => $request_id,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'service' => 'aml',
                        'trans_status' => $transaction_class,
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $aml_table = $reqParams['env_type'] === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
            
                    DB::table($aml_table)->insert($aml_log); 
                    DB::table($kyx_table)->insert($kyx_log);
                }
            }else if($request->aml_Key == "verifyTab" && $request->name_type == "c"){
                $allowedParams = serviceClasses::supParamAml['verify_company'];
                $allowed_Params = array_flip($allowedParams);

                $filteredParams = array_intersect_key($reqParams, $allowed_Params);

                $filtered_Params = array_filter($filteredParams, function($value) {
                    return !is_null($value); 
                });
                if($reqParams['env_type'] == 'Sandbox'){
                    $credentials = serviceClasses::serviceCreditial()['aml'];
                    $url = $credentials['sand_url'];  
                    $token = $credentials['sand_token'];  
                }else{
                    $credentials = serviceClasses::serviceCreditial()['aml'];
                    $url = $credentials['prod_url']; 
                    $token = $credentials['prod_token'];
                }
                $data = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                ])->post($url . 'verify', $filtered_Params);
                $amlres['company_verify_res'] = json_decode($data->getBody()->getContents());
                
                if($amlres['company_verify_res']->status == true && $amlres['company_verify_res']->status_code == 200){
                    $transaction_id = $amlres['company_verify_res']->transaction_id;
                    $request_id = $amlres['company_verify_res']->request_id;
            
                    $status = Arr::get($amlres['company_verify_res'], 'data', []);
                    $transaction_status = 'Failed';
                    $transaction_class = 'danger';

                    foreach ($status as $result) {
                        if (isset($result['result']) && $result['result'] === 'No Match') {
                            $transaction_status = 'No Match';
                            $transaction_class = 'success';
                            break;
                        }else{
                            $transaction_status = 'Match';
                            $transaction_class = 'warning';
                        }
                    }
                    $tableName = $reqParams['env_type'] == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();
    
                    $aml_log = [
                        'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'request_id' => $request_id,
                        'request' => http_build_query($filtered_Params),
                        'response' => json_encode($amlres['person_verify_res']),
                        'country' => isset($filtered_Params['country']) ? $filtered_Params['country'] : '',
                        'trans_status' => $transaction_status,
                        'response_type' => 'company_verify',
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $kyx_log = [
                        'request_id' => $request_id,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'service' => 'aml',
                        'trans_status' => $transaction_class,
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $aml_table = $env_type === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
            
                    DB::table($aml_table)->insert($aml_log); 
                    DB::table($kyx_table)->insert($kyx_log);
                }
            }else if($request->aml_Key == "infoTab" && $request->name_type == "p"){
                $allowedParams = serviceClasses::supParamAml['info_person'];
                $allowed_Params = array_flip($allowedParams);

                $filteredParams = array_intersect_key($reqParams, $allowed_Params);

                $filtered_Params = array_filter($filteredParams, function($value) {
                    if (is_array($value)) {
                        return !empty(array_filter($value, function($subValue) {
                            return !is_null($subValue) && $subValue !== "";
                        }));
                    }
                    return !is_null($value) && $value !== "";
                });
                if (isset($request->dob['startDate']) && !empty($request->dob['startDate'])) {
                    $filtered_Params['dob'] = (new DateTime($request->dob['startDate']))->format('Y-m-d');
                } else {
                    unset($filtered_Params['dob']);
                }

                $filtered_Params['monitoring'] = isset($request->monitoring) && !empty($request->monitoring) ? "true" : 'false';

                if($reqParams['env_type'] == 'Sandbox'){
                    $credentials = serviceClasses::serviceCreditial()['aml'];
                    $url = $credentials['sand_url'];  
                    $token = $credentials['sand_token'];  
                }else{
                    $credentials = serviceClasses::serviceCreditial()['aml'];
                    $url = $credentials['prod_url']; 
                    $token = $credentials['prod_token'];
                }
                $data = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                ])->post($url . 'info', $filtered_Params);

                if($filtered_Params['response_type'] == "json"){
                    $amlres['person_info_res'] = json_decode($data->getBody()->getContents());
                }else if($filtered_Params['response_type'] == "PDF"){
                    $amlres['person_info_res_pdf'] = json_decode($data->getBody()->getContents());
                }
                if(isset($amlres['person_info_res_pdf']) && ($amlres['person_info_res_pdf']->status == true && $amlres['person_info_res_pdf']->status_code == 200)){
                    $transaction_id = $amlres['person_info_res_pdf']->transaction_id;
                    $request_id = $amlres['person_info_res_pdf']->request_id;
            
                    $status = Arr::get($amlres['person_info_res_pdf'], 'message', []);
                    $transaction_status = 'Failed';
                    $transaction_class = 'danger';

                    if (isset($status) && $status ===  "person found.") {
                        $transaction_status = 'Found';
                        $transaction_class = 'warning';
                    }else if(isset($status) && $status ===  "No person found."){
                        $transaction_status = 'Not Found';
                        $transaction_class = 'success';
                    }
                    $tableName = $reqParams['env_type'] == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();
    
                    $aml_log = [
                        'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'request_id' => $request_id,
                        'request' => http_build_query($filtered_Params),
                        'response' => json_encode($amlres['person_info_res_pdf']),
                        'country' => isset($filtered_Params['country']) ? $filtered_Params['country'] : '',
                        'trans_status' => $transaction_status,
                        'response_type' => 'person_info_pdf',
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $kyx_log = [
                        'request_id' => $request_id,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'service' => 'aml',
                        'trans_status' => $transaction_class,
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $aml_table = $reqParams['env_type'] === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
            
                    DB::table($aml_table)->insert($aml_log); 
                    DB::table($kyx_table)->insert($kyx_log);

                }
                if(isset($amlres['person_info_res']) && ($amlres['person_info_res']->status == true && $amlres['person_info_res']->status_code == 200)){
                    $transaction_id = $amlres['person_info_res']->transaction_id;
                    $request_id = $amlres['person_info_res']->request_id;
            
                    $status = Arr::get($amlres['person_info_res'], 'message', []);
                    $transaction_status = 'Failed';
                    $transaction_class = 'danger';

                    if (isset($status) && $status ===  "person found.") {
                        $transaction_status = 'Found';
                        $transaction_class = 'warning';
                    }else if(isset($status) && $status ===  "No person found."){
                        $transaction_status = 'Not Found';
                        $transaction_class = 'success';
                    }
                    $tableName = $reqParams['env_type'] == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();
    
                    $aml_log = [
                        'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'request_id' => $request_id,
                        'request' => http_build_query($filtered_Params),
                        'response' => json_encode($amlres['person_info_res']),
                        'country' => isset($filtered_Params['country']) ? $filtered_Params['country'] : '',
                        'trans_status' => $transaction_status,
                        'response_type' => 'person_info_json',
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $kyx_log = [
                        'request_id' => $request_id,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'service' => 'aml',
                        'trans_status' => $transaction_class,
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $aml_table = $reqParams['env_type'] === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
            
                    DB::table($aml_table)->insert($aml_log); 
                    DB::table($kyx_table)->insert($kyx_log);

                }
            }else if($request->aml_Key == "infoTab" && $request->name_type == "c"){
                $allowedParams = serviceClasses::supParamAml['info_company'];
                $allowed_Params = array_flip($allowedParams);

                $filteredParams = array_intersect_key($reqParams, $allowed_Params);

                $filtered_Params = array_filter($filteredParams, function($value) {
                    return !is_null($value); 
                });
                $filtered_Params['monitoring'] = isset($request->monitoring) && !empty($request->monitoring) ? "true" : 'false';

                if($reqParams['env_type'] == 'Sandbox'){
                    $credentials = serviceClasses::serviceCreditial()['aml'];
                    $url = $credentials['sand_url'];  
                    $token = $credentials['sand_token'];  
                }else{
                    $credentials = serviceClasses::serviceCreditial()['aml'];
                    $url = $credentials['prod_url']; 
                    $token = $credentials['prod_token'];
                }
                $data = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                ])->post($url . 'info', $filtered_Params);
                
                if($filtered_Params['response_type'] == "json"){
                    $amlres['company_info_res'] = json_decode($data->getBody()->getContents());
                }else if($filtered_Params['response_type'] == "PDF"){
                    $amlres['company_info_res_pdf'] = json_decode($data->getBody()->getContents());
                }
                if(isset($amlres['company_info_res_pdf']) && $amlres['company_info_res_pdf']->status == true && $amlres['company_info_res_pdf']->status_code == 200){
                    $transaction_id = $amlres['company_info_res_pdf']->transaction_id;
                    $request_id = $amlres['company_info_res_pdf']->request_id;
            
                    $status = Arr::get($amlres['company_info_res_pdf'], 'message', []);
                    $transaction_status = 'Failed';
                    $transaction_class = 'danger';

                    if (isset($status) && $status ==  "company found.") {
                        $transaction_status = 'Found';
                        $transaction_class = 'warning';
                    }else if(isset($status) && $status ==  "No company found."){
                        $transaction_status = 'Not Found';
                        $transaction_class = 'success';
                    }
                    $tableName = $reqParams['env_type'] == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();
    
                    $aml_log = [
                        'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'request_id' => $request_id,
                        'request' => http_build_query($filtered_Params),
                        'response' => json_encode($amlres['company_info_res_pdf']),
                        'country' => isset($filtered_Params['country']) ? $filtered_Params['country'] : '',
                        'trans_status' => $transaction_status,
                        'response_type' => 'company_info_pdf',
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $kyx_log = [
                        'request_id' => $request_id,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'service' => 'aml',
                        'trans_status' => $transaction_class,
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $aml_table = $reqParams['env_type'] === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
            
                    DB::table($aml_table)->insert($aml_log); 
                    DB::table($kyx_table)->insert($kyx_log);

                }
                if(isset($amlres['company_info_res']) && $amlres['company_info_res']->status == true && $amlres['company_info_res']->status_code == 200){
                    $transaction_id = $amlres['company_info_res']->transaction_id;
                    $request_id = $amlres['company_info_res']->request_id;
            
                    $status = Arr::get($amlres['company_info_res'], 'message', []);
                    $transaction_status = 'Failed';
                    $transaction_class = 'danger';

                    if (isset($status) && $status ==  "company found.") {
                        $transaction_status = 'Found';
                        $transaction_class = 'warning';
                    }else if(isset($status) && $status ==  "No company found."){
                        $transaction_status = 'Not Found';
                        $transaction_class = 'success';
                    }
                    $tableName = $reqParams['env_type'] == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();
    
                    $aml_log = [
                        'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'request_id' => $request_id,
                        'request' => http_build_query($filtered_Params),
                        'response' => json_encode($amlres['company_info_res']),
                        'country' => isset($filtered_Params['country']) ? $filtered_Params['country'] : '',
                        'trans_status' => $transaction_status,
                        'response_type' => 'company_info_json',
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $kyx_log = [
                        'request_id' => $request_id,
                        'trans_id' => $transaction_id,
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'service' => 'aml',
                        'trans_status' => $transaction_class,
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $aml_table = $reqParams['env_type'] === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                    $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
            
                    DB::table($aml_table)->insert($aml_log); 
                    DB::table($kyx_table)->insert($kyx_log);

                }
            }
        }
        if(in_array('SOCIAL',$reqService)){
            $socialres = [];
            $allowedParams = serviceClasses::supParamSocial();
            $allowed_Params = array_flip(array_keys($allowedParams));
            $filteredParams = array_intersect_key($reqParams, $allowed_Params);

            $filtered_Params = array_filter($filteredParams, function($value) {
                return !is_null($value); 
            });
            $credentials = serviceClasses::serviceCreditial()['social'];
            if($reqParams['env_type'] == 'Sandbox'){
                $url = $credentials['sand_url'];  
                $token = $credentials['sand_token'];  
            }else{
                $url = $credentials['prod_url']; 
                $token = $credentials['prod_token'];
            }
            $data = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
            ])->post($url, $filtered_Params);
            $post = $data->json();
            $socialres = $post;
            // add social transaction in table
            if($post['status'] == true && $post['status_code'] == 200){
                $transaction_id = $post['transaction_id'];
                $request_id = $post['request_id'];

                $status = Arr::get($post, 'message', []);
                $transaction_status = 'Fail';
                $transaction_class = 'danger';

                if (isset($status) && $status === "Get data") {
                    $transaction_status = 'Found';
                    $transaction_class = 'success';
                }

                $tableName = $reqParams['env_type'] == "Production" ? 'social_logs_production' : 'social_logs_sandbox';
                $social_log_id = DB::table($tableName)->select('id','social_log_id')->orderByDesc('id')->first();
                
                $social_log = [
                    'social_log_id' => $social_log_id ? $social_log_id->social_log_id + 1 : 1,
                    'trans_id' => $transaction_id,
                    'customer_id' => $reqParams['cust_id'],
                    'user_id' => $reqParams['kyx_id'],
                    'request_id' => $request_id,
                    'request' => http_build_query($filtered_Params),
                    'response' => json_encode($post),
                    'trans_status' => $transaction_status,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                $kyx_log = [
                    'request_id' => $request_id,
                    'trans_id' => $transaction_id,
                    'customer_id' => $reqParams['cust_id'],
                    'user_id' => $reqParams['kyx_id'],
                    'service' => 'social',
                    'trans_status' => $transaction_class,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                $social_table = $reqParams['env_type'] === "Production" ? 'social_logs_production' : 'social_logs_sandbox';
                $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

                DB::table($social_table)->insert($social_log); 
                DB::table($kyx_table)->insert($kyx_log);

            }   
        }
        if(in_array('TRUST',$reqService)){
            $trustres = [];
            $allowedParams = serviceClasses::supParamTrust();
            $allowed_Params = array_flip(array_keys($allowedParams));
            $filteredParams = array_intersect_key($reqParams, $allowed_Params);

            $filtered_Params = array_filter($filteredParams, function($value) {
                return !is_null($value); 
            });
            $credentials = serviceClasses::serviceCreditial()['trust'];
            $url = $credentials['sand_url'];  
            $token = $credentials['sand_token'];  
            
            $data = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
            ])->post($url, $filtered_Params);
            $post = $data->json();
            $trustres = $post;
            // dd($post);
            if($post['result'] == true && $post['status_code'] == 200){
                $transaction_id = $post['transaction_id'];
                $request_id = $post['request_id'];

                $status = Arr::get($post, 'message', []);
                $transaction_status = 'Fail';
                $transaction_class = 'danger';

                if (isset($status) && $status === "Get data" || $status === "Data retrieved successfully.") {
                    $transaction_status = 'Found';
                    $transaction_class = 'success';
                }
                $trust_log_id = DB::table('trust_logs_sandbox')->select('id','trust_log_id')->orderByDesc('id')->first();

                $trust_log = [
                    'trust_log_id' => $trust_log_id ? $trust_log_id->trust_log_id + 1 : 1,
                    'trans_id' => $transaction_id,
                    'customer_id' => $reqParams['cust_id'],
                    'user_id' => $reqParams['kyx_id'],
                    'request_id' => $request_id,
                    'request' => http_build_query($filtered_Params),
                    'response' => json_encode($post),
                    'trans_status' => $transaction_status,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                $kyx_log = [
                    'request_id' => $request_id,
                    'trans_id' => $transaction_id,
                    'customer_id' => $reqParams['cust_id'],
                    'user_id' => $reqParams['kyx_id'],
                    'service' => 'social',
                    'trans_status' => $transaction_class,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                DB::table('trust_logs_sandbox')->insert($trust_log);
                DB::table('kyx_logs_sandbox')->insert($kyx_log);
            } 
        }
        if(in_array('SCAN',$reqService)){
            $allowedParams = serviceClasses::supParamScan();
            $allowed_Params = array_flip(array_keys($allowedParams));
            $filteredParams = array_intersect_key($reqParams, $allowed_Params);

            $filtered_Params['dob'] = isset($filtered_Params['dob']) != "" ? $request->dob['startDate'] : '';

            $filtered_Params = array_filter($filteredParams, function($value) {
                if (is_array($value)) {
                    return !empty(array_filter($value, function($subValue) {
                        return !is_null($subValue) && $subValue !== "";
                    }));
                }
                return !is_null($value) && $value !== "";
            });
            if (isset($filtered_Params['request_id'])) {
                $filtered_Params['requestID'] = $filtered_Params['request_id'];
                unset($filtered_Params['request_id']);
            }
            if (isset($filtered_Params['first_name'])) {
                $filtered_Params['name'] = $filtered_Params['first_name'];
                unset($filtered_Params['first_name']);
            }
            $paramGenToken = [
                'grant_type' => "client_credentials",
                'scope' => "idmvalidate",
            ];
            $credentials = serviceClasses::serviceCreditial()['scan'];
            if($reqParams['env_type'] == 'Sandbox'){
                $url = $credentials['sand_url'];
                $token = $credentials['sand_token'];
            }else{
                $url = $credentials['prod_url'];
                $token = $credentials['prod_token'];
            }
            $gentokenReq = Http::asForm()->withHeaders([
                'Authorization' => $token['Authorization'],
                'Content-Type' => $token['Content-Type']
            ])->post($url . 'token', $paramGenToken); 
            $genToken = json_decode($gentokenReq->getBody()->getContents(),true);
            if($genToken){
                $token = $genToken['access_token'];
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type' => 'application/json'
                ])->post($url . 'verify',$filtered_Params);
                $post = $response->json();

                $scanres = $post;
                if($post['status'] == "in_progress"){
                    $kyx_logs = [
                        'request_id' => $reqParams['request_id'],
                        'trans_id' => $post['uniqueID'],
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'service' => 'scan',
                        'trans_status' => 'pending',
                        'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
                    ];
                    $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                    DB::table($kyx_table)->insert($kyx_logs);
                }
            }
        }
        if(in_array('LIVE',$reqService)){
            $allowedParams = serviceClasses::supParamLive();
            $allowed_Params = array_flip(array_keys($allowedParams));
            $filteredParams = array_intersect_key($reqParams, $allowed_Params);

            $filtered_Params['dob'] = isset($filtered_Params['dob']) != "" ? $request->dob['startDate'] : '';

            $filtered_Params = array_filter($filteredParams, function($value) {
                if (is_array($value)) {
                    return !empty(array_filter($value, function($subValue) {
                        return !is_null($subValue) && $subValue !== "";
                    }));
                }
                return !is_null($value) && $value !== "";
            });
            if (isset($filtered_Params['request_id'])) {
                $filtered_Params['requestID'] = $filtered_Params['request_id'];
                unset($filtered_Params['request_id']); 
            }
            if (isset($filtered_Params['first_name'])) {
                $filtered_Params['name'] = $filtered_Params['first_name'];
                unset($filtered_Params['first_name']);
            }
            $paramGenToken = [
                'grant_type' => "client_credentials",
                'scope' => "idmvalidate",
            ];
            $credentials = serviceClasses::serviceCreditial()['live'];
            if($reqParams['env_type'] == 'Sandbox'){
                $url = $credentials['sand_url'];
                $token = $credentials['sand_token'];
            }else{
                $url = $credentials['prod_url'];
                $token = $credentials['prod_token'];
            }
            $gentokenReq = Http::asForm()->withHeaders([
                'Authorization' => $token['Authorization'],
                'Content-Type' => $token['Content-Type']
            ])->post($url . 'token', $paramGenToken); 
            $genToken = json_decode($gentokenReq->getBody()->getContents(),true);

            if($genToken){
                $token = $genToken['access_token'];
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type' => 'application/json'
                ])->post($url . 'verify',$filtered_Params);
                $post = $response->json();
                // dd($post);
                $liveres = $post;
                if($post['status'] == "in_progress"){
                    $kyx_logs = [
                        'request_id' => $reqParams['request_id'],
                        'trans_id' => $post['uniqueID'],
                        'customer_id' => $reqParams['cust_id'],
                        'user_id' => $reqParams['kyx_id'],
                        'service' => 'live',
                        'trans_status' => 'pending',
                        'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
                    ];
                    $kyx_table = $reqParams['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                    DB::table($kyx_table)->insert($kyx_logs);
                }
            }
        }
        return response()->json([
            'status_code' => 200,
            'response' => [
                'aml_res' => $amlres,
                'social_res' => $socialres,
                'trust_res' => $trustres,
                'scan_res' => $scanres,
                'live_res' => $liveres,
                'kyc_res' => $kycres,
                'verify_res' => $verifyres,
                'kyb_res' => $kybres,
            ]
        ]);
    }
}
