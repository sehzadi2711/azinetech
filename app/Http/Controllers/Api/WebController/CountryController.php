<?php

namespace App\Http\Controllers\Api\WebController;

use genRspKyc;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

class CountryController extends Controller {

    public function countries(Request $request) {
        $kyx_id = $request->kyx_id;

        $countries = DB::table('mastersheet')
            ->select('id','countryname','source','cs','countrycode','status','updatedsourceofdata')
            ->where('status','active')
            ->orderBy('countryname')
            ->orderBy('source')
            ->get()->all();

        $subsCountry = DB::table('subscribe_source')
            ->select('id','kyx_cust_id','subscribe_status','cs','subscribe_for')
            ->where([
                ['kyx_cust_id', $kyx_id],
                ['service', 'kyc'],
                ['subscribe_status', 1],
                ['subscribe_for', 0]
            ])
            ->orderBy('cs')
            ->get()->all();

        // generate token code demo
        // $paramGenToken = [
        //     'grant_type' => "client_credentials",
        // ];
        // $url = "https://gw.idmerit.com/";
        // $gentokenReq = Http::asForm()->withHeaders([
        //     'Authorization' => 'Basic ' . base64_encode('0Yzec66A1y1uaaD1d5YXZs7ra3ga:sRdVcAlmskmDZ_VZFGXq1qHv7tAa'),
        //     'Content-Type' => 'application/x-www-form-urlencoded'
        // ])->post($url . 'token', $paramGenToken); 

        // $genToken = json_decode($gentokenReq->getBody()->getContents(),true);

        // dd($genToken);

        return response()->json([
            'status' => 200,
            'countries' => $countries,
            'subsCountry' => $subsCountry
        ]);

    }

    public function searchCountry(Request $request) {

        $search = $request->search;

        $query = DB::table('mastersheet')
            ->select('id', 'countryname', 'source', 'cs', 'countrycode', 'status', 'updatedsourceofdata')
            ->where('status', 'active')
            ->orderBy('countryname', 'asc')
            ->orderBy('source', 'asc');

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
    public function submitCountry(Request $request) {
        $country = DB::table('mastersheet')
            ->select('id', 'cs', 'countrycode')
            ->where('cs', $request->countryID)
            ->first();
        
        return response()->json([
            'status' => $country ? 200 : 201,
            'message' => $country ? 'Welcome to KYC' : 'Country Not Selected'
        ]);
    }
    public function kycRequest(Request $request) {
        $kyx_id = $request->kyx_id;
        $countryId = $request->route('countryId');
        $resp = [];
        $getKycRequestData = DB::table('mastersheet')
            ->select('id','countryname','source','cs','countrycode','status','updatedsourceofdata','request_id','country_code','first_name','last_name','middle_name','age','dob','yob','gender','address','address1','address2','city','state','zip','id_num','id_type','id_type_desc','phone','email','marital_status','id_status','sample','sample_response')
            ->where([
                ['status', '=', 'active'],
                ['cs', '=', $countryId]
            ])
            ->first();
        
        $filteredData = collect($getKycRequestData)->filter(function ($value, $key) {
            return $value !== '-';
        })->all();

        $resp['getKycRequestData'] = $filteredData;
        $keyValuePairs = [];
        $resp['getKycRequestField'] = [];

        if(isset($filteredData['sample']) && $filteredData['sample'] !== null){
            $keyValuePairs = explode(";", trim($filteredData['sample']));
            foreach ($keyValuePairs as $pair) {
                if (empty(trim($pair))) {
                    continue;
                }
                $parts = explode(':', $pair, 2);
                if (count($parts) === 2) {
                    $key = trim($parts[0]);
                    $value = trim($parts[1]);
                    if (!empty($key)) { // Only add if key is not empty
                        $resp['getKycRequestField'][$key] = $value;
                    }
                }
            }
        }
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
            ->where([
                ['kyx_cust_id', $kyx_id],
                ['service', 'kyc'],
                ['subscribe_status', 1],
                ['subscribe_for', 0],
                ['cs', $countryId]
            ])
            ->first();

        $resp['subsCountrySource'] = $subsCountrySource;

        return response()->json([
            'status' => 200,
            'response' => $resp
        ]);
    }
    public function submitKycRequest(Request $request,$countryID) {
        // dd($request->all());
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');

        $segment = strtolower(preg_replace('/(\d+)/', '-$1', $countryID));

        $credentials = serviceClasses::serviceCreditial()['kyc'];

        $url = $credentials['url'];
        $token = $credentials['token'];

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->post($url . $segment. '/2.1?'. http_build_query($params));
        
        $post = $response->json();
        // dd($post);

        $curlReq = "";
        $curlReq .= "curl --location '{$url}' \\\n";
        $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
        $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

        foreach ($params as $key => $value) {
            $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
        }

        if($post['status'] == false && $post['status_code'] == 400){
            return response()->json([
                'status' => 400,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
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
            }
        }
        $tableName = $env_type == "Production" ? 'kyc_logs_production' : 'kyc_logs_sandbox';
        $kyc_log_id = DB::table($tableName)->select('id','kyc_log_id')->orderByDesc('id')->first();

        $kyc_log = [
            'kyc_log_id' => $kyc_log_id ? $kyc_log_id->kyc_log_id + 1 : 1,
            'trans_id' => $transaction_id,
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
        DB::table($kyc_table)->insert($kyc_log); 
        
        return response()->json([
            'status' => 200,
            'response' => $post,
            'curlRes' => $curlReq
        ]);
    }
    public function subscribeSource(Request $request){
        // dd($request->all());
        $countrySource = $request->countrySource;
        $subServiceData = DB::table('cust_serv_subs')->select('*')->where(['kyx_cust_id' => $request->cust_id, 'service_name' => 'kyc'])->first();
        try{
            if($countrySource){
                $sourceReq = [
                    'kyx_cust_id' => $request->kyx_id,
                    'cust_serv_id' => $subServiceData->id,
                    'source_index' => 1,
                    'username' => $subServiceData->username,
                    'service' => 'kyc',
                    'subscribe_status' => 0,
                    'cs' => $countrySource,
                    'subscribe_for' => 1,
                    'subscribe_req_at' =>  Carbon::now()->format('Y-m-d H:i:s')
                ];
                $query = DB::table('subscribe_source')->insert($sourceReq);
                return response()->json([
                    'status' => 'success',
                    'status_code' => 200,
                    'message' => "Subscription Request Sent Successfully.",
                ]);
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

//  kyc backend validation rules

    // isset($params['first_name']) ? $response['first_name'] = ['result' => genRspKyc::strComp2($params['first_name'], "CLFNAME")] : '';
    //     isset($params['middle_name']) ? $response['middle_name'] = ['result' => genRspKyc::strComp2($params['middle_name'], "CLMNAME")] : '';
    //     isset($params['last_name']) ? $response['last_name'] = ['result' => genRspKyc::strComp2($params['last_name'], "CLLNAME")] : '';
    //     isset($params['age']) ? $response['age'] = ['result' => genRspKyc::compAgeAadhaar($params['age'], "21")] : '';
    //     isset($params['yob']) ? $response['yob'] = ['result' => genRspKyc::strComp1($params['yob'], "1995")] : '';
    //     isset($params['gender']) ? $response['gender'] = ['result' => genRspKyc::compGender($params['gender'], "F")] : '';
    //     isset($params['address']) ? $response['address'] = ['result' => genRspKyc::strComp2($params['address'], "CLADDRESS 1")] : '';
    //     isset($params['address1']) ? $response['address1'] = ['result' => genRspKyc::strComp2($params['address1'], "CLADDRESS 1")] : '';
    //     isset($params['address2']) ? $response['address2'] = ['result' => genRspKyc::strComp2($params['address2'], "CLADDRESS 1")] : '';
    //     isset($params['city']) ? $response['city'] = ['result' => genRspKyc::strComp2($params['city'], "CLCITY")] : '';
    //     isset($params['state']) ? $response['state'] = ['result' => genRspKyc::strComp2($params['state'], "CLSTATE")] : '';
    //     isset($params['zip']) ? $response['zip'] = ['result' => genRspKyc::strComp1($params['zip'], "9999")] : '';
    //     isset($params['id_num']) ? $response['id_num'] = ['result' => genRspKyc::strComp1($params['id_num'], "88888888")] : '';
    //     isset($params['marital_status']) ? $response['marital_status'] = ['result' => genRspKyc::compMaritalStatus($params['marital_status'], "M")] : '';
    //     isset($params['dob']) ? $response['dob'] = ['result' => genRspKyc::compDob($params['dob'], "1995-08-01")] : '';
    //     isset($params['phone']) ? $response['phone'] = ['result' => genRspKyc::phoneUsCom($params['phone'], "8888888888")] : '';
    //     isset($params['email']) ? $response['email'] = ['result' => genRspKyc::strComp1($params['email'], "Test@test.com")] : '';