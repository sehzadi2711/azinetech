<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

class AmlRequestController extends Controller
{

    public function countryNameList(Request $request)
    {
        $cId = $request->cust_id;
        $subService = serviceClasses::subscribeService($cId);
        $country = serviceClasses::countryList();

        return response()->json([
            'status' => 200,
            'response' => $country,
            'subService' => $subService,
        ]);
    }

    public function personVerifyAml(Request $request)
    {
        try {
            $env_type = $request->env_type;
            $params = $request->except('kyx_id', 'cust_id', 'env_type');
            $params = array_filter($params, function ($value) {
                return !is_null($value);
            });

            if (isset($request->dob['startDate'])) {
                $params['dob'] = date('Y-m-d', strtotime($request->dob['startDate'] . ' +1 day'));
            }

            $credentials = serviceClasses::serviceCreditial()['aml'];
            if ($env_type == "Production") {
                $url = $credentials['prod_url'];
                $token = $credentials['prod_token'];
            } else {
                $url = $credentials['sand_url'];
                $token = $credentials['sand_token'];
            }

            $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])->post($url . 'verify', $params);
            $post = $response->json();

            // Prepare CURL request string for debugging
            $curlReq = "curl --location '{$url}' \\\n";
            $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
            $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

            foreach ($params as $key => $value) {
                $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
            }

            if ($post == null || $post == '') {
                return response()->json([
                    'status' => 500,
                    'response' => $post,
                    'curlReq' => $curlReq
                ]);
            }

            // Check for errors in the response
            if (!@$post['status'] || in_array(@$post['status_code'], [401, 400])) {
                return response()->json([
                    'status' => 401,
                    'response' => $post,
                    'curlReq' => $curlReq
                ]);
            }

            // Extract transaction details from the response
            $transaction_id = @$post['transaction_id'];
            $request_id = @$post['request_id'];

            // Determine the transaction status and class
            $transaction_status = 'Failed';
            $transaction_class = 'danger';

            // Iterate over the status data and determine the final transaction status
            $status = Arr::get(@$post, 'data', []);
            foreach ($status as $result) {
                if (isset($result['result']) && $result['result'] === 'No Match') {
                    $transaction_status = 'No Match';
                    $transaction_class = 'success';
                    break;
                } else {
                    $transaction_status = 'Match';
                    $transaction_class = 'warning';
                }
            }

            $tableName = $env_type == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
            $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();

            // Prepare AML and KYX log entries
            $aml_log = [
                'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'request_id' => $request_id,
                'request' => http_build_query($params),
                'response' => json_encode($post),
                'country' => $request->country,
                'trans_status' => $transaction_status,
                'response_type' => 'person_verify',
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];

            $kyx_log = [
                'request_id' => $request_id,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'service' => 'aml',
                'trans_status' => $transaction_class,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];

            // Define the table names based on the environment
            $aml_table = $env_type === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
            $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

            // Insert logs into the appropriate tables
            DB::table($aml_table)->insert($aml_log);
            DB::table($kyx_table)->insert($kyx_log);

            // Return the response with status and other information
            return response()->json([
                'status' => 200,
                'response' => $post,
                'curlReq' => $curlReq
            ]);
        } catch (\Exception $e) {
            // Return error response if an exception occurs
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred: ' . $e->getMessage()
            ]);
        }
    }

    public function companyVerifyAml(Request $request)
    {
        try {
            $env_type = $request->env_type;
            $params = $request->except('kyx_id', 'cust_id', 'env_type');
            $params = array_filter($params, function ($value) {
                return !is_null($value);
            });

            $credentials = serviceClasses::serviceCreditial()['aml'];
            if ($env_type == "Production") {
                $url = $credentials['prod_url'];
                $token = $credentials['prod_token'];
            } else {
                $url = $credentials['sand_url'];
                $token = $credentials['sand_token'];
            }

            $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])->post($url . 'verify', $params);
            $post = $response->json();

            $curlReq = "";
            $curlReq .= "curl --location '{$url}' \\\n";
            $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
            $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

            foreach ($params as $key => $value) {
                $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
            }
            if ($post == null || $post == '') {
                return response()->json([
                    'status' => 500,
                    'response' => $post,
                    'curlReq' => $curlReq
                ]);
            }
            // Handle response and log results
            if ($post['status_code'] === 401) {
                return response()->json([
                    'status' => 401,
                    'response' => $post,
                    'curlReq' => $curlReq
                ]);
            }

            $transaction_id = $post['transaction_id'];
            $request_id = $post['request_id'];

            $status = Arr::get($post, 'data', []);
            $transaction_status = 'Failed';
            $transaction_class = 'danger';

            foreach ($status as $result) {
                if (isset($result['result']) && $result['result'] === 'No Match') {
                    $transaction_status = 'No Match';
                    $transaction_class = 'success';
                    break;
                } else {
                    $transaction_status = 'Match';
                    $transaction_class = 'warning';
                }
            }
            $tableName = $env_type == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
            $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();

            $aml_log = [
                'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'request_id' => $request_id,
                'request' => http_build_query($params),
                'response' => json_encode($post),
                'country' => $request->country,
                'trans_status' => $transaction_status,
                'response_type' => 'company_verify',
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $kyx_log = [
                'request_id' => $request_id,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'service' => 'aml',
                'trans_status' => $transaction_class,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $aml_table = $env_type === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
            $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

            DB::table($aml_table)->insert($aml_log);
            DB::table($kyx_table)->insert($kyx_log);

            return response()->json([
                'status' => 200,
                'response' => $post,
                'curlReq' => $curlReq
            ]);
        } catch (\Exception $e) {
            // Return error response if an exception occurs
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred: ' . $e->getMessage()
            ]);
        }
    }

    public function personInfoAml(Request $request)
    {
        try {
            $env_type = $request->env_type;
            $params = $request->except('kyx_id', 'cust_id', 'env_type');
            $params = array_filter($params, function ($value) {
                return !is_null($value);
            });
            $params['monitoring'] = isset($request->monitoring) == 1 ? 'true' : 'false';

            if (isset($request->dob['startDate'])) {
                $params['dob'] = date('Y-m-d', strtotime($request->dob['startDate'] . ' +1 day'));
            }

            $credentials = serviceClasses::serviceCreditial()['aml'];
            if ($env_type == "Production") {
                $url = $credentials['prod_url'];
                $token = $credentials['prod_token'];
            } else {
                $url = $credentials['sand_url'];
                $token = $credentials['sand_token'];
            }

            $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])->post($url . 'info', $params);
            $post = $response->json();

            $curlReq = "";
            $curlReq .= "curl --location '{$url}' \\\n";
            $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
            $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

            foreach ($params as $key => $value) {
                $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
            }
            if ($post == null || $post == '') {
                return response()->json([
                    'status' => 500,
                    'response' => $post,
                    'curlReq' => $curlReq
                ]);
            }
            // Check for errors in the response

            if ($post['status_code'] === 401 || $post['status_code'] === 400) {
                return response()->json([
                    'status' => $post['status_code'],
                    'response' => $post,
                    'curlReq' => $curlReq
                ]);
            }

            // extra code
            if ($request->response_type == "json") {
                $response_type = "person_info_json";
                // $jsonContent = storage_path('app/public/info_person_json.json');
                // $content = file_get_contents($jsonContent);
                // $post = json_decode($content, true);
            } elseif ($request->response_type == "PDF") {
                $response_type = "person_info_pdf";
                // $jsonContent = storage_path('app/public/info_person_pdf.json');
                // $content = file_get_contents($jsonContent);
                // $post = json_decode($content, true);
            }
            // dd($post);

            $transaction_id = $post['transaction_id'];
            $request_id = $post['request_id'];

            $status = Arr::get($post, 'message', []);
            $transaction_status = 'Failed';
            $transaction_class = 'danger';

            if (isset($status) && $status ===  "person found.") {
                $transaction_status = 'Found';
                $transaction_class = 'warning';
            } else if (isset($status) && $status ===  "No person found.") {
                $transaction_status = 'Not Found';
                $transaction_class = 'success';
            }
            $tableName = $env_type == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
            $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();

            $aml_log = [
                'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'request_id' => $request_id,
                'request' => http_build_query($params),
                'response' => json_encode($post),
                'country' => $request->country,
                'trans_status' => $transaction_status,
                'response_type' => $response_type,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $kyx_log = [
                'request_id' => $request_id,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'service' => 'aml',
                'trans_status' => $transaction_class,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $aml_table = $env_type === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
            $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

            DB::table($aml_table)->insert($aml_log);
            DB::table($kyx_table)->insert($kyx_log);

            return response()->json([
                'status' => 200,
                'response' => $post,
                'curlReq' => $curlReq
            ]);
        } catch (\Exception $e) {
            // Return error response if an exception occurs
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred: ' . $e->getMessage()
            ]);
        }
    }

    public function companyInfoAml(Request $request)
    {
        try {
            // Extract parameters and set up API request
            $env_type = $request->env_type;
            $params = $request->except('kyx_id', 'cust_id', 'env_type');
            $params = array_filter($params, function ($value) {
                return !is_null($value);
            });
            $params['monitoring'] = isset($request->monitoring) == 1 ? 'true' : 'false';

            $credentials = serviceClasses::serviceCreditial()['aml'];
            if ($env_type == "Production") {
                $url = $credentials['prod_url'];
                $token = $credentials['prod_token'];
            } else {
                $url = $credentials['sand_url'];
                $token = $credentials['sand_token'];
            }

            $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])->post($url . 'info', $params);
            $post = $response->json();

            $curlReq = "";
            $curlReq .= "curl --location '{$url}' \\\n";
            $curlReq .= "    --header 'Content-Type: application/x-www-form-urlencoded' \\\n";
            $curlReq .= "    --header 'Authorization: Bearer {$token}' \\\n";

            foreach ($params as $key => $value) {
                $curlReq .= "    --data-urlencode '{$key}={$value}' \\\n";
            }
            if ($post == null || $post == '') {
                return response()->json([
                    'status' => 500,
                    'response' => $post,
                    'curlReq' => $curlReq
                ]);
            }
            // extra code
            if ($request->response_type == "json") {
                $response_type = "company_info_json";
                // $jsonContent = storage_path('app/public/info_company_json.json');
                // $content = file_get_contents($jsonContent);
                // $post = json_decode($content, true);
            } elseif ($request->response_type == "PDF") {
                $response_type = "company_info_pdf";
                // $jsonContent = storage_path('app/public/info_company_pdf.json');
                // $content = file_get_contents($jsonContent);
                // $post = json_decode($content, true);
            }

            // dd($post);
            if ($post['status_code'] === 401 || $post['status_code'] === 400) {
                return response()->json([
                    'status' => 401,
                    'response' => $post,
                    'curlReq' => $curlReq
                ]);
            }

            $transaction_id = $post['transaction_id'];
            $request_id = $post['request_id'];

            $status = Arr::get($post, 'message', []);
            $transaction_status = 'Failed';
            $transaction_class = 'danger';

            if (isset($status) && $status ==  "company found.") {
                $transaction_status = 'Found';
                $transaction_class = 'warning';
            } else if (isset($status) && $status ==  "No company found.") {
                $transaction_status = 'Not Found';
                $transaction_class = 'success';
            }
            $tableName = $env_type == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
            $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();

            $aml_log = [
                'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'request_id' => $request_id,
                'request' => http_build_query($params),
                'response' => json_encode($post),
                'country' => $request->country,
                'trans_status' => $transaction_status,
                'response_type' => $response_type,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $kyx_log = [
                'request_id' => $request_id,
                'trans_id' => $transaction_id,
                'customer_id' => $request->cust_id,
                'user_id' => $request->kyx_id,
                'service' => 'aml',
                'trans_status' => $transaction_class,
                'request_at' => Carbon::now()->format('Y-m-d H:i:s')
            ];
            $aml_table = $env_type === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
            $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';

            DB::table($aml_table)->insert($aml_log);
            DB::table($kyx_table)->insert($kyx_log);

            return response()->json([
                'status' => 200,
                'response' => $post,
                'curlReq' => $curlReq
            ]);
        } catch (\Exception $e) {
            // Return error response if an exception occurs
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred: ' . $e->getMessage()
            ]);
        }
    }
}
