<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

class CountryController extends Controller {

    public function countries(Request $request) {
        $kyx_id = $request->kyx_id;

        $countries = DB::table('mastersheet')
        ->select(
            DB::raw('MAX(id) as id'), 
            'countryname',
            'countrycode',
            DB::raw('MAX(source) as source'), 
            DB::raw('MAX(cs) as cs'), 
            DB::raw('MAX(status) as status'), 
            DB::raw('MAX(updatedsourceofdata) as updatedsourceofdata') 
        )
        ->where('status', '=', 'active')
        ->where('service', '=', 'KYC')
        ->groupBy('countryname', 'countrycode') 
        ->orderBy('countryname', 'asc')
        ->orderBy('source', 'asc')
        ->get()
        ->toArray();

        // $countries = DB::table('mastersheet')
        //     ->select('id','countryname','source','cs','countrycode','status','updatedsourceofdata')
        //     ->where('status','=','active')
        //     ->where('service','=','KYC')
        //     ->orderBy('countryname','asc')
        //     ->orderBy('source','asc')
        //     ->get()->toArray();

        $subsCountry = DB::table('subscribe_source')
            ->select('id','kyx_cust_id','subscribe_status','cs','subscribe_for')
            ->where('kyx_cust_id',$kyx_id)
            ->where('service','kyc')
            ->where('subscribe_status',1)
            ->where('subscribe_for',0)
            ->orderBy('cs','asc')
            ->get()->toArray();
        // dd($countries);
        return response()->json([
            'status' => 200,
            'countries' => $countries,
            'subsCountry' => $subsCountry
        ]);

    }

    public function searchCountry(Request $request) {

        $search = $request->search;

        if(isset($search)) {
            $parts = explode('-', $search);
            
            $query = DB::table('mastersheet')
                ->select('id', 'countryname', 'source', 'cs', 'countrycode', 'status', 'updatedsourceofdata')
                ->where('status', '=', 'active')
                ->where('service','=','KYC');
        
            if(isset($parts[1])) {
                $countryName = trim($parts[0]); 
                $source = trim($parts[1]);
                $query->where('countryname', 'like', '%'.$countryName.'%')->where('source', 'like', '%'.$source.'%');
            } else {
                $query->where('countryname', 'like', '%'.$search.'%');
            }
            $countries = $query->orderBy('countryname','asc')->orderBy('source','asc')->get()->toArray();
        } else {
            $countries = DB::table('mastersheet')
                ->select('id','countryname','source','cs','countrycode','status','updatedsourceofdata')
                ->where('status','=','active')
                ->orderBy('countryname','asc')
                ->orderBy('source','asc')
                ->where('service','=','KYC')
                ->get()
                ->toArray();
        }
        return response()->json([
            'status' => 200,
            'response' => $countries
        ]);
    }
    public function submitCountry(Request $request) {
        $countryID = $request->countryID;
        $countries = DB::table('mastersheet')->select('id','cs','countrycode')->where('cs','=',$countryID)->first();
        if(isset($countries)){
            return response()->json([
                'status' => 200,
                'message' => 'Welcome to KYC',
            ]);
        }else{
            return response()->json([
                'status' => 201,
                'message' => 'Country Not Selected',
            ]);
        }
    }
    public function kycRequest(Request $request) {
        $kyx_id = $request->kyx_id;
        $countryId = $request->route('countryId');
        $resp = [];
        $getKycRequestData = DB::table('mastersheet')
            ->select('id','countryname','source','cs','countrycode','status','updatedsourceofdata','request_id','country_code','first_name','last_name','middle_name','age','dob','yob','gender','address','address1','address2','city','state','zip','id_num','id_type','id_type_desc','phone','email','marital_status','id_status','sample','sample_response')
            ->where('status','=','active')
            ->where('service','=','KYC')
            ->where('cs','=',$countryId)
            ->first();

        $filteredData = collect($getKycRequestData)->filter(function ($value, $key) {
            return $value !== '-';
        })->all();
        $resp['getKycRequestData'] = $filteredData;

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

        $subsCountrySource = DB::table('subscribe_source')
            ->select('id','kyx_cust_id','subscribe_status','cs','subscribe_for')
            ->where('kyx_cust_id',$kyx_id)
            ->where('service','kyc')
            ->where('subscribe_status',1)
            ->where('subscribe_for',0)
            ->where('cs',$countryId)
            ->first();

        $resp['subsCountrySource'] = $subsCountrySource;
            
        return response()->json([
            'status' => 200,
            'response' => $resp
        ]);
    }
    public function submitKycRequest(Request $request,$countryID) {
        
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');

        $segment = strtolower(preg_replace('/(\d+)/', '-$1', $countryID));

        $token = "41cbe589-4d72-3653-b36b-9a52ac88ef61";
        $url = "https://gw.idmerit.com/".$segment."/2.1?" . http_build_query($params);

        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
        
        $post = $response->json();

        if($post['status'] == false && $post['status_code'] == 400){
            return response()->json([
                'status' => 400,
                'response' => $post
            ]);
        }
        $curlReq = "";
        $curlReq .= "curl --location '{$url}' \\\n";
        $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
        $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

        foreach ($params as $key => $value) {
            $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
        }

        $transaction_id = $post['transaction_id'];
        $request_id = $post['request_id'];
        $status = Arr::get($post, 'data', []);
        $transaction_status = 'Match';
        $transaction_class = 'success';

        foreach ($status as $result) {
            if (isset($result['result']) && $result['result'] === 'No Match') {
                $transaction_status = 'No Match';
                $transaction_class = 'warning';
                break;
            }
        }

        $cronToken = "dec1215c-7099-4475-aeb0-fd2d7f65a956";
        $cronUrl = "https://sandbox2.idmerit.com/kyx/getTrans?last_id=592511";

        $cronData = Http::withHeaders(['Authorization' => 'Bearer '.$cronToken])->post($cronUrl);
        $cronRes = $cronData->json();
        foreach($cronRes['data'] as $item){
            $sql = DB::table('kyc_logs_sandbox')->select('kyc_log_id','trans_id')->where('trans_id',$item['trans_id'])->first();
            if($sql){
                $kyc_log = [
                    'kyc_log_id' => $item['id'],
                    'trans_id' => $item['trans_id'],
                    'wso2_username' => 'etoro_production@carbon.super',
                    'customer_id' => $request->cust_id,
                    'user_id' =>  $request->kyx_id,
                    'request_id' => $request_id,
                    'request' => http_build_query($params),
                    'response' => json_encode($post),
                    'cs' => substr_replace($countryID, '-', 2, 0),
                    'trans_status' => $transaction_status,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                DB::table('kyc_logs_sandbox')->where('trans_id',$item['trans_id'])->update($kyc_log);
            }else{
                $kyc_log = [
                    'kyc_log_id' => $item['id'],
                    'trans_id' => $item['trans_id'],
                    'wso2_username' => 'etoro_production@carbon.super',
                    'customer_id' => $request->cust_id,
                    'user_id' =>  $request->kyx_id,
                    'request_id' => $request_id,
                    'request' => http_build_query($params),
                    'response' => json_encode($post),
                    'cs' => substr_replace($countryID, '-', 2, 0),
                    'trans_status' => $transaction_status,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                DB::table('kyc_logs_sandbox')->insert($kyc_log); 
            }
        }
        
        $kyx_log = [
            'request_id' => $request_id,
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' =>  $request->kyx_id,
            'service' => 'kyc',
            'trans_status' => $transaction_class,
            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
        ];
        $kyc_table = $env_type === "Production" ? 'kyc_logs_production' : 'kyc_logs_sandbox';
        $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

        DB::table($kyx_table)->insert($kyx_log);
        
        return response()->json([
            'status' => 200,
            'response' => $post,
            'curlRes' => $curlReq
        ]);
    }
    public function subscribeSource(Request $request){
        $countrySource = $request->countrySource;
        try{
            if($countrySource){
                $sourceReq = [
                    'kyx_cust_id' => $request->kyx_id,
                    'cust_serv_id' => 1,
                    'source_index' => 1,
                    'username' => 'shally',
                    'service' => 'kyc',
                    'subscribe_status' => 0,
                    'cs' => $countrySource,
                    'subscribe_for' => 1,
                    'subscribe_req_at' =>  Carbon::now()->format('Y-m-d H:i:s')
                ];
                $query = DB::table('subscribe_source')->insert($sourceReq);
                if($query){
                    return response()->json([
                        'status' => 'success',
                        'status_code' => 200,
                        'message' => "Subscription Request Sent Successfully.",
                    ]);
                }
            }
        }catch(\Exception $e){
            return response()->json([
                'status' => 'error',
                'status_code' => 201,
                'message' => "Something Went to Wrong."
            ]);
        }
        
    }
}
