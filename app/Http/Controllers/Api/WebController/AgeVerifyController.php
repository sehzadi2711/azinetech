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

class AgeVerifyController extends Controller {

    public function ageVerifyCountries(Request $request) {
        $kyx_id = $request->kyx_id;

        $countries = DB::table('ageverify_mastersheet')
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
    public function searchAgeVerifyCountry(Request $request) {

        $search = $request->search;

        $query = DB::table('ageverify_mastersheet')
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
    public function ageVerifySubmitCountry(Request $request) {
        $countries = DB::table('ageverify_mastersheet')->select('id','cs','countrycode')->where('cs',$request->countryID)->first();
        return response()->json([
            'status' => $countries ? 200 : 201,
            'message' => $countries ? 'Welcome to Age Verify' : 'Country Not Selected'
        ]);
    }
    public function ageVerifyReq(Request $request){
        $kyx_id = $request->kyx_id;
        $countryId = $request->route('countryId');
        $resp = [];
        $getAgeVRequestData = DB::table('ageverify_mastersheet')
            ->select('id','countryname','source','cs','countrycode','status','updatedsourceofdata','request_id','country_code','first_name','last_name','middle_name','age','dob','yob','gender','address','address1','address2','city','state','zip','id_num','id_type','phone','email','marital_status','double_verify','sample','sample_response')
            ->where([
                ['status', '=', 'active'],
                ['cs', '=', $countryId]
            ])
            ->first();

        $filteredData = collect($getAgeVRequestData)->filter(function ($value, $key) {
            return $value !== '-';
        })->all();

        $resp['getAgeVRequestData'] = $filteredData;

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
    public function submitAgeVerifyRequest(Request $request,$countryID) {
        // dd($request->all());
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');
        $params['country_code'] = str_replace('1', '', $countryID);
        $segment = strtolower(preg_replace('/(\d+)/', '-$1', $countryID));
        $params['double_verify'] = isset($request->double_verify) && $request->double_verify === "true";
        // dd($params);
        $credentials = serviceClasses::serviceCreditial()['verify'];

        if($env_type == "Production"){
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
        }else{
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
        }
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->post($url.http_build_query($params));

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
        
        $transaction_id = $post['trans_id'];
        $request_id = $post['request_id'];
        
        $messages = array_filter(array_map(function($item) {
            return Arr::get($item, 'message', null);
        }, $post));

        $transaction_status = in_array("Verified Successfully", $messages) ? "Verified" : "No Found";
        $transaction_class = in_array("Verified Successfully", $messages) ? "success" : "warning";

        $age_verify_log = [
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
            'service' => 'verify',
            'trans_status' => $transaction_class,
            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
        ];
        $ageverify_table = $env_type === "Production" ? 'ageverify_logs_production' : 'ageverify_logs_sandbox';
        $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

        DB::table($kyx_table)->insert($kyx_log);
        DB::table($ageverify_table)->insert($age_verify_log); 
        
        return response()->json([
            'status' => 200,
            'response' => $post,
            'curlRes' => $curlReq
        ]);
    }
    public function ageVerifyOnePlusOne(Request $request){
        // dd($request->all());
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');

        $params = array_filter($params, function ($value) {
            return $value !== null;
        });
        $params['source'] = implode(",", $request->source);
        if (isset($request->dob) && !empty($request->dob)) {
            $params['dob'] = (new DateTime($request->dob))->format('Y-m-d');
        } 
        // dd($params);
        $credentials = serviceClasses::serviceCreditial()['verify'];

        if($env_type == "Production"){
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
        }else{
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
        }
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->post($url.http_build_query($params));
        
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
       
        $transaction_id = $post['trans_id'];
        $request_id = $post['request_id'];

        $messages = array_filter(array_map(function($item) {
            return Arr::get($item, 'message', null);
        }, $post));
        
        $transaction_status = in_array("Verified Successfully", $messages) ? "Verified" : "No Found";
        $transaction_class = in_array("Verified Successfully", $messages) ? "success" : "warning";
        
        $age_verify_log = [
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
            'service' => 'verify',
            'trans_status' => $transaction_class,
            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
        ];
        $ageverify_table = $env_type === "Production" ? 'ageverify_logs_production' : 'ageverify_logs_sandbox';
        $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

        DB::table($kyx_table)->insert($kyx_log);
        DB::table($ageverify_table)->insert($age_verify_log); 

        return response()->json([
            'status' => 200,
            'response' => $post,
            'curlRes' => $curlReq
        ]);

    }
    public function ageVerifyWaterFall(Request $request){
        // dd($request->all());
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');
        $params = array_filter($params, function ($value) {
            return $value !== null;
        });
        if (isset($request->dob) && !empty($request->dob)) {
            $params['dob'] = (new DateTime($request->dob))->format('Y-m-d');
        } 
        $credentials = serviceClasses::serviceCreditial()['verify'];
        if($env_type == "Production"){
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
        }else{
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
        }
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->post($url.http_build_query($params));
        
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
        
        $transaction_id = $post['trans_id'];
        $request_id = $post['request_id'];

        $messages = array_filter(array_map(function($item) {
            return Arr::get($item, 'message', null);
        }, $post));

        $transaction_status = in_array("Verified Successfully", $messages) ? "Verified" : "No Found";
        $transaction_class = in_array("Verified Successfully", $messages) ? "success" : "warning";
        
        $age_verify_log = [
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
            'service' => 'verify',
            'trans_status' => $transaction_class,
            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
        ];
        $ageverify_table = $env_type === "Production" ? 'ageverify_logs_production' : 'ageverify_logs_sandbox';
        $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

        DB::table($kyx_table)->insert($kyx_log);
        DB::table($ageverify_table)->insert($age_verify_log); 

        return response()->json([
            'status' => 200,
            'response' => $post,
            'curlRes' => $curlReq
        ]);

    }
}
