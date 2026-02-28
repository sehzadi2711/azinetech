<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

class KybRequestController extends Controller {

    public function countryNameList(Request $request){
        $source = $request->RequestSource;
        if($source != "waterfall"){
            $country = DB::table('source_master_1 as sm')
            ->select('sm.source_name','sm.country_code','cm.country_name','cm.iso_code')
            ->leftJoin('country_master as cm', 'sm.country_code','cm.iso_code')
            ->where('sm.activation_status','1')
            ->where('sm.source_name', $source)
            ->orderBy('cm.country_name')
            ->get()->toArray();
        }else{
            $country = serviceClasses::countryList();
        }

        return response()->json([
            'status' => 200,
            'response' => $country,
        ]);
    }

    public function companySearchKyb(Request $request)
    {
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');
        $params = array_filter($params, function ($value) {
            return !is_null($value);
        });
        if ($request->source == "waterfall") {
            unset($params['source']);
        } else {
            $params['source'] = $request->source;
        }
        $credentials = serviceClasses::serviceCreditial()['kyb'];
        if ($env_type == "Production") {
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
        } else {
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
        }

        try {
            $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])->post($url . 'search', $params);
            $post = $response->json();
            $curlReq = "";
            $curlReq .= "curl --location '{$url}' \\\n";
            $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
            $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

            foreach ($params as $key => $value) {
                $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
            }

            if ($post['status'] == false && $post['status_code'] == 401 || $post['status_code'] == 400) {
                return response()->json([
                    'status' => 400,
                    'response' => $post,
                    'curlRes' => $curlReq
                ]);
            }

            $transaction_id = $post['transaction_id'];
            $request_id = $post['request_id'];
            $countryID = $request->country_code . '-' . $request->source;

            $status = Arr::get($post, 'data', []);
            $transaction_status = 'Fail';
            $transaction_class = 'danger';

            if (isset($status) && is_array($status) && count($status) > 0) {
                $transaction_status = 'Found';
                $transaction_class = 'success';
            } else if ($status == "Record Not Found") {
                $transaction_status = 'Not Found';
                $transaction_class = 'warning';
            }

            $tableName = $env_type == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
            $kyb_log_id = DB::table($tableName)->select('id', 'kyb_log_id')->orderByDesc('id')->first();

            $kyb_log = [
                'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'request_id' => $request_id,
                'request' => http_build_query($params),
                'response' => json_encode($post),
                'cs' => $request->source == "waterfall" ? '' : $countryID,
                'trans_status' => $transaction_status,
                'response_type' => 'company_search',
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $kyx_log = [
                'request_id' => $request_id,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'service' => 'kyb',
                'trans_status' => $transaction_class,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];

            $kyb_table = $env_type === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
            $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

            DB::table($kyb_table)->insert($kyb_log);
            DB::table($kyx_table)->insert($kyx_log);

            return response()->json([
                'status' => 200,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ]);
        }
    }

    public function companyDetailsKyb(Request $request)
    {
        // dd($request->all());
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');
        $params = array_filter($params, function ($value) {
            return !is_null($value);
        });
        if ($request->source == "waterfall") {
            unset($params['source']);
        } else {
            $params['source'] = $request->source;
        }
        $credentials = serviceClasses::serviceCreditial()['kyb'];
        if ($env_type == "Production") {
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
        } else {
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
        }
        try {
            $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])->post($url . 'details', $params);
            $post = $response->json();
            
            $curlReq = "";
            $curlReq .= "curl --location '{$url}' \\\n";
            $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
            $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

            foreach ($params as $key => $value) {
                $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
            }
            if ($post['status'] == false && $post['status_code'] == 401 || $post['status_code'] == 400) {
                return response()->json([
                    'status' => 400,
                    'response' => $post,
                    'curlRes' => $curlReq
                ]);
            }

            $transaction_id = $post['transaction_id'];
            $request_id = $post['request_id'];
            $countryID = $request->country_code . '-' . $request->source;

            $status = Arr::get($post, 'data', []);
            $transaction_status = 'Fail';
            $transaction_class = 'danger';

            if (isset($status) && is_array($status) && count($status) > 0) {
                $transaction_status = 'Found';
                $transaction_class = 'success';
            } else if ($status == "Record Not Found") {
                $transaction_status = 'Not Found';
                $transaction_class = 'warning';
            }

            $tableName = $env_type == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
            $kyb_log_id = DB::table($tableName)->select('id', 'kyb_log_id')->orderByDesc('id')->first();

            $kyb_log = [
                'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'request_id' => $request_id,
                'request' => http_build_query($params),
                'response' => json_encode($post),
                'cs' => $request->source == "waterfall" ? '' : $countryID,
                'trans_status' => $transaction_status,
                'response_type' => 'company_details',
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $kyx_log = [
                'request_id' => $request_id,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'service' => 'kyb',
                'trans_status' => $transaction_class,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];

            $kyb_table = $env_type === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
            $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

            DB::table($kyb_table)->insert($kyb_log);
            DB::table($kyx_table)->insert($kyx_log);
            
            return response()->json([
                'status' => 200,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ]);
        }
    }

    public function officerDetailsKyb(Request $request)
    {
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');
        $params = array_filter($params, function ($value) {
            return !is_null($value);
        });
        if ($request->source == "waterfall") {
            unset($params['source']);
        } else {
            $params['source'] = $request->source;
        }
        $credentials = serviceClasses::serviceCreditial()['kyb'];
        if ($env_type == "Production") {
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
        } else {
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
        }

        try {
            $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])->post($url . 'officer/search', $params);
            $post = $response->json();

            $curlReq = "";
            $curlReq .= "curl --location '{$url}' \\\n";
            $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
            $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

            foreach ($params as $key => $value) {
                $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
            }

            if ($post['status'] == false && $post['status_code'] == 401 || $post['status_code'] == 400) {
                return response()->json([
                    'status' => 400,
                    'response' => $post,
                    'curlRes' => $curlReq
                ]);
            }

            $transaction_id = $post['transaction_id'];
            $request_id = $post['request_id'];
            $countryID = $request->country_code . '-' . $request->source;
            $status = Arr::get($post, 'data', []);
            $transaction_status = 'Fail';
            $transaction_class = 'danger';

            if (isset($status) && is_array($status) && count($status) > 0) {
                $transaction_status = 'Found';
                $transaction_class = 'success';
            } else if ($status == "Record Not Found") {
                $transaction_status = 'Not Found';
                $transaction_class = 'warning';
            }

            $tableName = $env_type == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
            $kyb_log_id = DB::table($tableName)->select('id', 'kyb_log_id')->orderByDesc('id')->first();

            $kyb_log = [
                'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'request_id' => $request_id,
                'request' => http_build_query($params),
                'response' => json_encode($post),
                'cs' => $request->source == "waterfall" ? '' : $countryID,
                'trans_status' => $transaction_status,
                'response_type' => 'office_search',
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $kyx_log = [
                'request_id' => $request_id,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'service' => 'kyb',
                'trans_status' => $transaction_class,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];

            $kyb_table = $env_type === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
            $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

            DB::table($kyb_table)->insert($kyb_log);
            DB::table($kyx_table)->insert($kyx_log);

            return response()->json([
                'status' => 200,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ]);
        }
    }

    public function companyDetailsViewKyb(Request $request)
    {
        $params = $request->except('kyx_id', 'cust_id', 'env_type', 'current_status', 'branch', 'address', 'country', 'reg_number');

        $params['company_name'] = isset($request->company_name) != "" ? $request->company_name : null;
        $params['country_code'] = isset($request->country) != "" ? $request->country : null;
        $params['state'] = isset($request->state) != "" ? $request->state : null;
        $params['company_number'] = isset($request->reg_number) != "" ? $request->reg_number : null;
        $params['request_id'] = isset($request->request_id) != "" ? $request->request_id : '0001TestDev';
        $params['source'] = isset($request->source) != "" ? $request->source : null;
        $params = array_filter($params, function ($value) {
            return !is_null($value);
        });
        $env_type = $request->env_type;

        $credentials = serviceClasses::serviceCreditial()['kyb'];
        if ($env_type == "Production") {
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
        } else {
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
        }

        $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])->post($url . 'details', $params);
        $post = $response->json();

        $curlReq = "";
        $curlReq .= "curl --location '{$url}' \\\n";
        $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
        $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

        foreach ($params as $key => $value) {
            $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
        }

        if ($post['status'] == false && $post['status_code'] == 401 || $post['status_code'] == 400) {
            return response()->json([
                'status' => 400,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        }

        $transaction_id = $post['transaction_id'];
        $request_id = $post['request_id'];
        $countryID = $request->country_code . '-' . $request->source;

        $status = Arr::get($post, 'data', []);
        $transaction_status = 'Fail';
        $transaction_class = 'danger';

        if (isset($status) && is_array($status) && count($status) > 0) {
            $transaction_status = 'Found';
            $transaction_class = 'success';
        } else if ($status == "Record Not Found") {
            $transaction_status = 'Not Found';
            $transaction_class = 'warning';
        }

        $tableName = $env_type == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
        $kyb_log_id = DB::table($tableName)->select('id','kyb_log_id')->orderByDesc('id')->first();

        $kyb_log = [
            'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' => $request->kyx_id,
            'request_id' => $request_id,
            'request' => http_build_query($params),
            'response' => json_encode($post),
            'cs' => $countryID,
            'trans_status' => $transaction_status,
            'response_type' => 'company_details',
            'request_at' => Carbon::now()->format('Y-m-d H:i:s')
        ];
        $kyx_log = [
            'request_id' => $request_id,
            'trans_id' => $transaction_id,
            'customer_id' => $request->cust_id,
            'user_id' => $request->kyx_id,
            'service' => 'kyb',
            'trans_status' => $transaction_class,
            'request_at' => Carbon::now()->format('Y-m-d H:i:s')
        ];

        $kyb_table = $env_type === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
        $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

        DB::table($kyb_table)->insert($kyb_log);
        DB::table($kyx_table)->insert($kyx_log);

        return response()->json([
            'status' => 200,
            'response' => $post,
            'curlRes' => $curlReq
        ]);
    }

    public function officerDetailsViewKyb(Request $request)
    {
        if (isset($request->type) && $request->type === "cDetailsTypeClick") {
            $params = $request->except('kyx_id', 'cust_id', 'env_type', 'company_name', 'company_number', 'id', 'position', 'name', 'type');
            $params['request_id'] = isset($request->request_id) != "" ? $request->request_id : '0001TestDev';
            $params['country_code'] = isset($request->country_code) != "" ? $request->country_code : null;
            $params['officer_name'] = isset($request->name) != "" ? $request->name : null;
            $params['source'] = isset($request->source) != "" ? $request->source : null;
            $params['state'] = isset($request->state) != "" ? $request->state : null;
        } else {
            $data = $request->all();
            $companyDetails = $data[0];
            $additionalDetails = [
                "kyx_id" => $data['kyx_id'],
                "cust_id" => $data['cust_id'],
                "env_type" => $data['env_type'],
                "id" => $data['id'],
                "name" => $data['name'],
                "position" => $data['position'],
                "request_id" => $data['request_id']
            ];
            $combinedData = array_merge($companyDetails, $additionalDetails);
            $params = [];
            $params['request_id'] = $combinedData['request_id'];
            $params['country_code'] = $combinedData['country'];
            $params['officer_name'] = $combinedData['name'];
            $params['source'] = $combinedData['source'];
            $params['state'] = $combinedData['state'];
        }
        $params = array_filter($params, function ($value) {
            return !is_null($value);
        });
        $env_type = $request->env_type;

        $credentials = serviceClasses::serviceCreditial()['kyb'];
        if ($env_type == "Production") {
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
        } else {
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
        }

        try {
            $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])->post($url . 'officer/search', $params);
            $post = $response->json();

            $curlReq = "";
            $curlReq .= "curl --location '{$url}' \\\n";
            $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
            $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

            foreach ($params as $key => $value) {
                $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
            }

            if ($post['status'] == false && $post['status_code'] == 401 || $post['status_code'] == 400) {
                return response()->json([
                    'status' => 400,
                    'response' => $post,
                    'curlRes' => $curlReq
                ]);
            }

            $transaction_id = $post['transaction_id'];
            $request_id = $post['request_id'];
            $countryID = $request->country_code . '-' . $request->source;
            $status = Arr::get($post, 'data', []);
            $transaction_status = 'Fail';
            $transaction_class = 'danger';

            if (isset($status) && is_array($status) && count($status) > 0) {
                $transaction_status = 'Found';
                $transaction_class = 'success';
            } else if ($status == "Record Not Found") {
                $transaction_status = 'Not Found';
                $transaction_class = 'warning';
            }
            $tableName = $env_type == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
            $kyb_log_id = DB::table($tableName)->select('id', 'kyb_log_id')->orderByDesc('id')->first();

            $kyb_log = [
                'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'request_id' => $request_id,
                'request' => http_build_query($params),
                'response' => json_encode($post),
                'cs' => $countryID,
                'trans_status' => $transaction_status,
                'response_type' => 'office_search',
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $kyx_log = [
                'request_id' => $request_id,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'service' => 'kyb',
                'trans_status' => $transaction_class,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];

            $kyb_table = $env_type === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
            $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

            DB::table($kyb_table)->insert($kyb_log);
            DB::table($kyx_table)->insert($kyx_log);

            return response()->json([
                'status' => 200,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ]);
        }
    }

    public function officerCompanyDetailsViewKyb(Request $request)
    {
        $data = $request->all();
        $keysToRetain = ['kyx_id', 'cust_id', 'env_type', 'name', 'position', 'officer_id', 'actd_company', 'actd_regnumber', 'country', 'state', 'source', 'request_id'];
        $dataes = array_intersect_key($data, array_flip($keysToRetain));
        $params = [];

        if (isset($data[0]['source'])) {
            $params['source'] = $data[0]['source'];
        }

        $params['request_id'] = $dataes['request_id'];
        $params['country_code'] = $dataes['country'];
        $params['company_name'] = $dataes['actd_company'];
        $params['company_number'] = $dataes['actd_regnumber'];
        $params['state'] = $dataes['state'];
        $params = array_filter($params, function ($value) {
            return !is_null($value);
        });
        $env_type = $request->env_type;

        $credentials = serviceClasses::serviceCreditial()['kyb'];
        if ($env_type == "Production") {
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
        } else {
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
        }
        try {
            $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])->post($url . 'details', $params);
            $post = $response->json();

            $curlReq = "";
            $curlReq .= "curl --location '{$url}' \\\n";
            $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
            $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

            foreach ($params as $key => $value) {
                $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
            }

            if ($post['status'] == false && $post['status_code'] == 401 || $post['status_code'] == 400) {
                return response()->json([
                    'status' => 400,
                    'response' => $post,
                    'curlRes' => $curlReq
                ]);
            }

            $transaction_id = $post['transaction_id'];
            $request_id = $post['request_id'];
            $countryID = $params['country_code'] . '-' . $params['source'];
            $status = Arr::get($post, 'data', []);
            $transaction_status = 'Fail';
            $transaction_class = 'danger';

            if (isset($status) && is_array($status) && count($status) > 0) {
                $transaction_status = 'Found';
                $transaction_class = 'success';
            } else if ($status == "Record Not Found") {
                $transaction_status = 'Not Found';
                $transaction_class = 'warning';
            }
            $tableName = $env_type == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
            $kyb_log_id = DB::table($tableName)->select('id', 'kyb_log_id')->orderByDesc('id')->first();

            $kyb_log = [
                'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'request_id' => $request_id,
                'request' => http_build_query($params),
                'response' => json_encode($post),
                'cs' => $countryID,
                'trans_status' => $transaction_status,
                'response_type' => 'company_details',
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $kyx_log = [
                'request_id' => $request_id,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'service' => 'kyb',
                'trans_status' => $transaction_class,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];

            $kyb_table = $env_type === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
            $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

            DB::table($kyb_table)->insert($kyb_log);
            DB::table($kyx_table)->insert($kyx_log);

            return response()->json([
                'status' => 200,
                'response' => $post,
                'curlRes' => $curlReq
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ]);
        }
    }
}
