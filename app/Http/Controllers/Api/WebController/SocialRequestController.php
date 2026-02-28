<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class SocialRequestController extends Controller {

    public function serviceApiSocial(Request $request) {
        // dd($request->all());
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');
        $params = array_filter($params, function($value) {
            return !is_null($value); 
        });
        $credentials = serviceClasses::serviceCreditial()['social'];
        if($env_type == "Production"){
            $url = $credentials['prod_url']; 
            $token = $credentials['prod_token'];
        }else{
            $url = $credentials['sand_url'];  
            $token = $credentials['sand_token']; 
        }

        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url, $params);
        $post = $response->json();
        // dd($post);
        $curlReq = "";
        $curlReq .= "curl --location '{$url}' \\\n";
        $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
        $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

        foreach ($params as $key => $value) {
            $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
        }
        if($post['status_code'] == 503){
            return response()->json([
                'status' => 503,
                'response' => $post,
                'curlReq' => $curlReq
            ]);
        }
        if($post['status'] == false && $post['status_code'] == 400){
            return response()->json([
                'status' => 400,
                'response' => $post,
                'curlReq' => $curlReq
            ]);
        }
       
        $transaction_id = $post['transaction_id'];
        $request_id = $post['request_id'];

        $status = Arr::get($post, 'message', []);
        $transaction_status = 'Fail';
        $transaction_class = 'danger';

        if (isset($status) && $status === "Get data") {
            $transaction_status = 'Found';
            $transaction_class = 'success';
        }
        $tableName = $env_type == "Production" ? 'social_logs_production' : 'social_logs_sandbox';
        $social_log_id = DB::table($tableName)->select('id','social_log_id')->orderByDesc('id')->first();
        
        $social_log = [
            'social_log_id' => $social_log_id ? $social_log_id->social_log_id + 1 : 1,
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' => $request->kyx_id,
            'request_id' => $request_id,
            'request' => http_build_query($params),
            'response' => json_encode($post),
            'trans_status' => $transaction_status,
            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
        ];
        $kyx_log = [
            'request_id' => $request_id,
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' => $request->kyx_id,
            'service' => 'social',
            'trans_status' => $transaction_class,
            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
        ];
        $social_table = $env_type === "Production" ? 'social_logs_production' : 'social_logs_sandbox';
        $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

        DB::table($social_table)->insert($social_log); 
        DB::table($kyx_table)->insert($kyx_log);
        // dd($post);
        return response()->json([
            'status' => 200,
            'response' => $post,
            'curlReq' => $curlReq
        ]);

    }
}
