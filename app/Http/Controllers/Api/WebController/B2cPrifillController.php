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

class B2cPrifillController extends Controller {

    public function b2cCountries(Request $request) {
        $kyx_id = $request->kyx_id;

        $countries = DB::table('b2cprifill_mastersheet')
            ->select('id','countryname','source','cs','countrycode','status','updatedsourceofdata')
            ->where('status','active')
            ->orderBy('countryname')
            ->orderBy('source')
            ->get()->all();
        // dd($countries);
        return response()->json([
            'status' => 200,
            'countries' => $countries,
        ]);

    }
    public function searchB2cCountry(Request $request) {

        $search = $request->search;

        $query = DB::table('b2cprifill_mastersheet')
            ->select('id', 'countryname', 'source', 'cs', 'countrycode', 'status', 'updatedsourceofdata')
            ->where('status','active')
            ->orderBy('countryname')
            ->orderBy('source');

        if (!empty($search)) {
            $parts = explode('-', $search, 2);
            if (count($parts) === 2) {
                $query->where([
                    ['countryname', 'like', '%' . trim($parts[0]) . '%'],
                    ['source', 'like', '%' . trim($parts[1]) . '%']
                ]);
            } else {
                $query->where('countryname', 'like', '%' . trim($search) . '%');
            }
        } 
        $countries = $query->get()->toArray();
        
        return response()->json([
            'status' => 200,
            'response' => $countries
        ]);
    }
    public function b2cSubmitCountry(Request $request) {
        $countries = DB::table('b2cprifill_mastersheet')->select('id','cs','countrycode')->where('cs',$request->countryID)->first();
        return response()->json([
            'status' => $countries ? 200 : 201,
            'message' => $countries ? 'Welcome to B2C Prifill' : 'Country Not Selected'
        ]);
    }
    public function b2cPrifillReq(Request $request){
        $kyx_id = $request->kyx_id;
        $countryId = $request->route('countryId');
        $resp = [];
        $getAgeVRequestData = DB::table('b2cprifill_mastersheet')
            ->select('id','countryname','source','cs','countrycode','status','updatedsourceofdata','request_id','country_code','phone','sample','sample_response')
            ->where([
                ['status', '=', 'active'],
                ['cs', '=', $countryId]
            ])
            ->first();

        $filteredData = collect($getAgeVRequestData)->filter(function ($value, $key) {
            return $value !== '-';
        })->all();

        $resp['getB2cRequestData'] = $filteredData;

        $MendotaryField = [];
        $OptionalField = [];

        foreach ($filteredData as $key => $value) {
            if ($value === 'M') {
                $MendotaryField[$key] = $value;
            } elseif ($value === 'O') {
                $OptionalField[$key] = $value;
            }
        }
        $resp['MendotaryField'] = $MendotaryField;
        $resp['OptionalField'] = $OptionalField;

        return response()->json([
            'status' => 200,
            'response' => $resp
        ]);
    }
    public function submitB2CRequest(Request $request,$countryID) {
        // dd($request->all());
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');
        $params['country_code'] = str_replace('1', '', $countryID);
        // dd($params);
        $credentials = serviceClasses::serviceCreditial()['b2cprifill'];

        $url = $credentials['sand_url'];
        $token = $credentials['sand_token'];
        
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->post($url.'search',$params);

        $post = $response->json();
        // dd($post);

        $curlReq = "";
        $curlReq .= "curl --location '{$url}' \\\n";
        $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
        $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

        foreach ($params as $key => $value) {
            $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
        }
        if($post === null){
            return response()->json([
                'status' => 500,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        }
        if(isset($post['status_code']) && $post['status_code'] === 400){
            return response()->json([
                'status' => 400,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        }
        if(isset($post[0])){
            if(($post[0]['result']) === false && $post[0]['status_code'] == 400){
                return response()->json([
                    'status' => 400,
                    'response' => $post,
                    'curlRes' => $curlReq
                ]);
            }
        }
        // dd($post);
        $transaction_id = $post['trans_id'];
        $request_id = $post['request_id'];

        $messages = array_filter(array_map(function($item) {
            return Arr::get($item, 'data', null);
        }, $post));

        if(is_array($messages) && $messages[0] === "Record not found."){
            $transaction_status = "No Found";
            $transaction_class = "warning";
        }else if(is_array($messages) && $messages[0] === "Unable to connect feed."){
            $transaction_status = "Failed";
            $transaction_class = "danger";
        }else{
            $transaction_status = "Found";
            $transaction_class = "success";
        }

        $prifill_log = [
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' =>  $request->kyx_id,
            'request_id' => $request->request_id,
            'request' => http_build_query($params),
            'response' => json_encode($post),
            'cs' => substr_replace($countryID, '-', 2, 0),
            'trans_status' => $transaction_status,
            'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'request_type' => "single_verification",
        ];
        $kyx_log = [
            'request_id' => $request_id,
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' =>  $request->kyx_id,
            'service' => 'b2cprifill',
            'trans_status' => $transaction_class,
            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
        ];
        // dd($kyx_log);
        // $prifill_table = 'b2cprifill_logs_sandbox';
        // $kyx_table = 'kyx_logs_sandbox';

        // DB::table($kyx_table)->insert($kyx_log);
        // DB::table($prifill_table)->insert($prifill_log); 
        
        return response()->json([
            'status' => 200,
            'response' => $post,
            'curlRes' => $curlReq
        ]);
    }
    public function b2COnePlusOne(Request $request){
        // dd($request->all());
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');

        $params = array_filter($params, function ($value) {
            return $value !== null;
        });
        $params['source'] = implode(",", $request->source);
        // dd($params);
        $credentials = serviceClasses::serviceCreditial()['b2cprifill'];

        $url = $credentials['sand_url'];
        $token = $credentials['sand_token'];

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->post($url.'search',$params);

        $post = $response->json();
        // dd($post);
        $curlReq = "";
        $curlReq .= "curl --location '{$url}' \\\n";
        $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
        $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

        foreach ($params as $key => $value) {
            $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
        }
        if($post === null){
            return response()->json([
                'status' => 500,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        }
        if(isset($post['status_code']) && $post['status_code'] === 400){
            return response()->json([
                'status' => 400,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        }
        if(isset($post[0])){
            if(($post[0]['result']) === false && $post[0]['status_code'] == 400){
                return response()->json([
                    'status' => 400,
                    'response' => $post,
                    'curlRes' => $curlReq
                ]);
            }
        }
        // dd($post);
        $transaction_id = $post['trans_id'];
        $request_id = $post['request_id'];

        $messages = array_filter(array_map(function($item) {
            return Arr::get($item, 'data', null);
        }, $post));

        if(is_array($messages) && $messages[0] === "Record not found."){
            $transaction_status = "No Found";
            $transaction_class = "warning";
        }else if(is_array($messages) && $messages[0] === "Unable to connect feed."){
            $transaction_status = "Failed";
            $transaction_class = "danger";
        }else{
            $transaction_status = "Found";
            $transaction_class = "success";
        }
        
        $prifill_log = [
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' =>  $request->kyx_id,
            'request_id' => $request->request_id,
            'request' => http_build_query($params),
            'response' => json_encode($post),
            'cs' => '',
            'trans_status' => $transaction_status,
            'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'request_type' => "1+1_verification",
        ];
        $kyx_log = [
            'request_id' => $request_id,
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' =>  $request->kyx_id,
            'service' => 'b2cprifill',
            'trans_status' => $transaction_class,
            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
        ];
        // dd($kyx_log);
        // $prifill_table = 'b2cprifill_logs_sandbox';
        // $kyx_table = 'kyx_logs_sandbox';

        // DB::table($kyx_table)->insert($kyx_log);
        // DB::table($prifill_table)->insert($prifill_log); 
        
        return response()->json([
            'status' => 200,
            'response' => $post,
            'curlRes' => $curlReq
        ]);

    }
    public function b2CWaterFall(Request $request){
        // dd($request->all());
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');
        $params = array_filter($params, function ($value) {
            return $value !== null;
        });
       
        $credentials = serviceClasses::serviceCreditial()['b2cprifill'];
        $url = $credentials['sand_url'];
        $token = $credentials['sand_token'];

         $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->post($url.'search',$params);

        $post = $response->json();
        // dd($post);
        $curlReq = "";
        $curlReq .= "curl --location '{$url}' \\\n";
        $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
        $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

        foreach ($params as $key => $value) {
            $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
        }
        if($post === null){
            return response()->json([
                'status' => 500,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        }
        if(isset($post['status_code']) && $post['status_code'] === 400){
            return response()->json([
                'status' => 400,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        }
        if(isset($post[0])){
            if(($post[0]['result']) === false && $post[0]['status_code'] == 400){
                return response()->json([
                    'status' => 400,
                    'response' => $post,
                    'curlRes' => $curlReq
                ]);
            }
        }
        // dd($post);
        $transaction_id = $post['trans_id'];
        $request_id = $post['request_id'];

        $messages = array_filter(array_map(function($item) {
            return Arr::get($item, 'data', null);
        }, $post));

        if(is_array($messages) && $messages[0] === "Record not found."){
            $transaction_status = "No Found";
            $transaction_class = "warning";
        }else if(is_array($messages) && $messages[0] === "Unable to connect feed."){
            $transaction_status = "Failed";
            $transaction_class = "danger";
        }else{
            $transaction_status = "Found";
            $transaction_class = "success";
        }
        
        $prifill_log = [
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' =>  $request->kyx_id,
            'request_id' => $request->request_id,
            'request' => http_build_query($params),
            'response' => json_encode($post),
            'cs' => '',
            'trans_status' => $transaction_status,
            'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'request_type' => "waterfall_verification",
        ];
        $kyx_log = [
            'request_id' => $request_id,
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' =>  $request->kyx_id,
            'service' => 'b2cprifill',
            'trans_status' => $transaction_class,
            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
        ];
        // dd($kyx_log);
        // $prifill_table = 'b2cprifill_logs_sandbox';
        // $kyx_table = 'kyx_logs_sandbox';
        
        // DB::table($kyx_table)->insert($kyx_log);
        // DB::table($prifill_table)->insert($prifill_log); 

        return response()->json([
            'status' => 200,
            'response' => $post,
            'curlRes' => $curlReq
        ]);

    }
}
