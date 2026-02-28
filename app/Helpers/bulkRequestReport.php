<?php

namespace App\Helpers;

use DateTime;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use App\Helpers\serviceClasses;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class bulkRequestReport
{
    public const officerSrc = ['1', '3', '4'];
    public const companyDtl = ['1', '2', '3', '4', '5', '7'];
    public const companysrc = ['1', '2', '3', '4', '5', '6'];
    public const suppParam = [
        'search' => ['company_name', 'state', 'country_code', 'source', 'request_id'],
        'detail' => ['company_name', 'company_number', 'state', 'country_code', 'source', 'request_id'],
        'officer' => ['officer_name', 'officer_id', 'state', 'country_code', 'source', 'request_id']
    ];
    public const suppParamAML = [
        'verify_person' => ['request_id', 'first_name', 'last_name', 'name_type', 'middle_name','gender', 'dob', 'age', 'address', 'city','state', 'zip', 'country'],
        'verify_company' => ['request_id', 'company_name', 'name_type', 'address', 'city', 'state', 'zip', 'country'],
        'info_person' => ['request_id', 'first_name', 'last_name', 'name_type', 'middle_name', 'dob', 'age', 'response_type', 'monitoring'],
        'info_company' => ['request_id', 'company_name', 'name_type', 'response_type', 'monitoring', 'country']
    ];
    public static function kyc($csvData,$credential = [])
    {
        if(count($csvData) > 0){
            $newColumn1 = 'request';
            $newColumn2 = 'response';

            array_push($csvData[0], $newColumn1, $newColumn2);

            $formattedData = [];

            foreach (array_slice($csvData, 1) as $row) {
                $formattedRow = [];
                foreach ($csvData[0] as $index => $key) {
                    if (!empty($row[$index])) {
                        $formattedRow[$key] = $row[$index];
                    }
                }
                $formattedData[] = $formattedRow;
            }
            foreach($formattedData as &$data){
                $segment = strtolower($data['country_code']) . '-' . $data['source'];
                unset($data['id']);
                $cleanedData = array_filter($data, function ($value) {
                    return !empty($value);
                });
                $queryString = http_build_query($cleanedData);
                $data['request'] = $queryString;
                
                $credentials = serviceClasses::serviceCreditial()['kyc'];
                $url = $credentials['url']. $segment . "/2.1?" . $queryString;
                $token = $credentials['token'];
                
                $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                $post = $response->json();
                $data['response'] = json_encode($post);

                $data_response = json_decode($data['response'], true);
                $transaction_status = ''; 
                $transaction_class = '';

                $transaction_id = $data_response['transaction_id'];

                if($data_response['status'] == false && $data_response['status_code'] == 400){
                    $transaction_status = 'Failed';
                    $transaction_class = 'danger';
                }else if($data_response['status'] == true && $data_response['status_code'] == 200){
                    $status = Arr::get($data_response, 'data', []);
                    foreach ($status as $result) {
                        if (isset($result['result']) && $result['result'] === 'No Match') {
                            $transaction_status = 'No Match';
                            $transaction_class = 'warning';
                        }else{
                            $transaction_status = 'Match';
                            $transaction_class = 'success';
                        }
                    }
                }
                $tableName = $credential['env_type'] == "Production" ? 'kyc_logs_production' : 'kyc_logs_sandbox';
                $kyc_log_id = DB::table($tableName)->select('id','kyc_log_id')->orderByDesc('id')->first();

                $kyc_log = [
                    'kyc_log_id' => $kyc_log_id ? $kyc_log_id->kyc_log_id + 1 : 1,
                    'trans_id' => $transaction_id,
                    'wso2_username' => 'etoro_production@carbon.super',
                    'customer_id' => $credential['cust_id'],
                    'user_id' =>  $credential['kyx_id'],
                    'request_id' => $data['request_id'],
                    'request' => $queryString,
                    'response' => $data['response'],
                    'cs' => $data['country_code'].'-'.$data['source'],
                    'trans_status' => $transaction_status,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                $kyx_log = [
                    'request_id' => $data['request_id'],
                    'trans_id' => $transaction_id,
                    'customer_id' => $credential['cust_id'],
                    'user_id' =>  $credential['kyx_id'],
                    'service' => 'kyc',
                    'trans_status' => $transaction_class,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                $kyc_table = $credential['env_type'] === "Production" ? 'kyc_logs_production' : 'kyc_logs_sandbox';
                $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
        
                DB::table($kyx_table)->insert($kyx_log);
                DB::table($kyc_table)->insert($kyc_log); 
                
            } 
            return $formattedData;
        }
    }
    public static function kyb($csvData,$credential = [])
    {
        if(count($csvData) > 0){
            $newColumn1 = 'request';
            $newColumn2 = 'response';

            array_push($csvData[0], $newColumn1, $newColumn2);
            $formattedData = [];

            foreach (array_slice($csvData, 1) as $row) {
                $formattedRow = [];
                foreach ($csvData[0] as $index => $key) {
                    if (!empty($row[$index])) {
                        $formattedRow[$key] = $row[$index];
                    }
                }
                $formattedData[] = $formattedRow;
            }
            // dd($formattedData);
            foreach($formattedData as &$data){
                if(isset($data['request_type']) && $data['request_type'] == "company_search"){
                    if(isset($data['source']) && in_array($data['source'],self::companysrc)){
                        $filteredData = array_intersect_key($data, array_flip(self::suppParam['search']));
                        $queryString = http_build_query($filteredData);
                        $data['request'] = $queryString;
                        $credentials = serviceClasses::serviceCreditial()['kyb'];
                        if($credential['env_type'] == "Production"){
                            $url = $credentials['prod_url'] .'search?'. $queryString;
                            $token = $credentials['prod_token'];
                        }else{
                            $url = $credentials['sand_url'] .'search?'. $queryString;
                            $token = $credentials['sand_token'];
                        }
                        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                        $post = $response->json();
                        $data['response'] = json_encode($post);

                        $data_response = json_decode($data['response'], true);

                        $transaction_status = ''; 
                        $transaction_class = '';

                        if($data_response['status'] == false && $data_response['status_code'] == 400 || $data_response['status_code'] == 401){
                            $transaction_status = 'Failed';
                            $transaction_class = 'danger';
                        }else if($data_response['status'] == true && $data_response['status_code'] == 200){
                            $status = Arr::get($data_response, 'data', []);
                            if (isset($status) && is_array($status) && count($status) > 0) {
                                $transaction_status = 'Found';
                                $transaction_class = 'success';
                            }else if($status == "Record Not Found"){
                                $transaction_status = 'Not Found';
                                $transaction_class = 'warning';
                            }
                        }
                        
                        $transaction_id = $data_response['transaction_id'];

                        $tableName = $credential['env_type'] == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyb_log_id = DB::table($tableName)->select('id','kyb_log_id')->orderByDesc('id')->first();

                        $kyb_log = [
                            'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'request_id' => $data['request_id'],
                            'request' => $queryString,
                            'response' => $data['response'],
                            'cs' => $data['country_code'].'-'.$data['source'],
                            'trans_status' => $transaction_status,
                            'response_type' => 'company_search',
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'service' => 'kyb',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                
                        $kyb_table = $credential['env_type'] === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($kyb_table)->insert($kyb_log); 
                        DB::table($kyx_table)->insert($kyx_log);
                    }else{
                        //waterfall request 

                        $filteredData = array_intersect_key($data, array_flip(self::suppParam['search']));
                        $queryString = http_build_query($filteredData);
                        $data['request'] = $queryString;

                        $credentials = serviceClasses::serviceCreditial()['kyb'];
                        if($credential['env_type'] == "Production"){
                            $url = $credentials['prod_url'] .'search?'. $queryString;
                            $token = $credentials['prod_token'];
                        }else{
                            $url = $credentials['sand_url'] .'search?'. $queryString;
                            $token = $credentials['sand_token'];
                        }
                        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                        $post = $response->json();
                        $data['response'] = json_encode($post);

                        $data_response = json_decode($data['response'], true);

                        $transaction_status = ''; 
                        $transaction_class = '';

                        if($data_response['status'] == false && $data_response['status_code'] == 400 || $data_response['status_code'] == 401){
                            $transaction_status = 'Failed';
                            $transaction_class = 'danger';
                        }else if($data_response['status'] == true && $data_response['status_code'] == 200){
                            $status = Arr::get($data_response, 'data', []);
                            if (isset($status) && is_array($status) && count($status) > 0) {
                                $transaction_status = 'Found';
                                $transaction_class = 'success';
                            }else if($status == "Record Not Found"){
                                $transaction_status = 'Not Found';
                                $transaction_class = 'warning';
                            }
                        }
                        
                        $transaction_id = $data_response['transaction_id'];

                        $tableName = $credential['env_type'] == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyb_log_id = DB::table($tableName)->select('id','kyb_log_id')->orderByDesc('id')->first();

                        $kyb_log = [
                            'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'request_id' => $data['request_id'],
                            'request' => $queryString,
                            'response' => $data['response'],
                            'cs' => '',
                            'trans_status' => $transaction_status,
                            'response_type' => 'company_search',
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'service' => 'kyb',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                
                        $kyb_table = $credential['env_type'] === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($kyb_table)->insert($kyb_log); 
                        DB::table($kyx_table)->insert($kyx_log);
                    }
                }else if(isset($data['request_type']) && $data['request_type'] == "company_details"){
                    if(isset($data['source']) && in_array($data['source'],self::companyDtl)){
                        $filteredData = array_intersect_key($data, array_flip(self::suppParam['detail']));
                        $queryString = http_build_query($filteredData);
                        $data['request'] = $queryString;

                        $credentials = serviceClasses::serviceCreditial()['kyb'];
                        if($credential['env_type'] == "Production"){
                            $url = $credentials['prod_url'] .'details?'. $queryString;
                            $token = $credentials['prod_token'];
                        }else{
                            $url = $credentials['sand_url'] .'details?'. $queryString;
                            $token = $credentials['sand_token'];
                        }
                        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                        $post = $response->json();
                        $data['response'] = json_encode($post);

                        $data_response = json_decode($data['response'], true);

                        $transaction_status = ''; 
                        $transaction_class = '';

                        if($data_response['status'] == false && $data_response['status_code'] == 400 || $data_response['status_code'] == 401){
                            $transaction_status = 'Failed';
                            $transaction_class = 'danger';
                        }else if($data_response['status'] == true && $data_response['status_code'] == 200){
                            $status = Arr::get($data_response, 'data', []);
                            if (isset($status) && is_array($status) && count($status) > 0) {
                                $transaction_status = 'Found';
                                $transaction_class = 'success';
                            }else if($status == "Record Not Found"){
                                $transaction_status = 'Not Found';
                                $transaction_class = 'warning';
                            }
                        }
                        
                        $transaction_id = $data_response['transaction_id'];

                        $tableName = $credential['env_type'] == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyb_log_id = DB::table($tableName)->select('id','kyb_log_id')->orderByDesc('id')->first();

                        $kyb_log = [
                            'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'request_id' => $data['request_id'],
                            'request' => $queryString,
                            'response' => $data['response'],
                            'cs' => $data['country_code'].'-'.$data['source'],
                            'trans_status' => $transaction_status,
                            'response_type' => 'company_details',
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'service' => 'kyb',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                
                        $kyb_table = $credential['env_type'] === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($kyb_table)->insert($kyb_log); 
                        DB::table($kyx_table)->insert($kyx_log);
                    }else{
                        //waterfall request 
                        $filteredData = array_intersect_key($data, array_flip(self::suppParam['detail']));
                        $queryString = http_build_query($filteredData);
                        $data['request'] = $queryString;

                        $credentials = serviceClasses::serviceCreditial()['kyb'];
                        if($credential['env_type'] == "Production"){
                            $url = $credentials['prod_url'] .'details?'. $queryString;
                            $token = $credentials['prod_token'];
                        }else{
                            $url = $credentials['sand_url'] .'details?'. $queryString;
                            $token = $credentials['sand_token'];
                        }
                        
                        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                        $post = $response->json();
                        $data['response'] = json_encode($post);

                        $data_response = json_decode($data['response'], true);

                        $transaction_status = ''; 
                        $transaction_class = '';

                        if($data_response['status'] == false && $data_response['status_code'] == 400 || $data_response['status_code'] == 401){
                            $transaction_status = 'Failed';
                            $transaction_class = 'danger';
                        }else if($data_response['status'] == true && $data_response['status_code'] == 200){
                            $status = Arr::get($data_response, 'data', []);
                            if (isset($status) && is_array($status) && count($status) > 0) {
                                $transaction_status = 'Found';
                                $transaction_class = 'success';
                            }else if($status == "Record Not Found"){
                                $transaction_status = 'Not Found';
                                $transaction_class = 'warning';
                            }
                        }
                        
                        $transaction_id = $data_response['transaction_id'];

                        $tableName = $credential['env_type'] == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyb_log_id = DB::table($tableName)->select('id','kyb_log_id')->orderByDesc('id')->first();

                        $kyb_log = [
                            'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'request_id' => $data['request_id'],
                            'request' => $queryString,
                            'response' => $data['response'],
                            'cs' => $data['country_code'].'-'.$data['source'],
                            'trans_status' => $transaction_status,
                            'response_type' => 'company_details',
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'service' => 'kyb',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                
                        $kyb_table = $credential['env_type'] === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($kyb_table)->insert($kyb_log); 
                        DB::table($kyx_table)->insert($kyx_log);
                    }
                }else if(isset($data['request_type']) && $data['request_type'] == "office_search"){
                    if(isset($data['source']) && in_array($data['source'],self::officerSrc)){
                        $filteredData = array_intersect_key($data, array_flip(self::suppParam['officer']));
                        $queryString = http_build_query($filteredData);
                        $data['request'] = $queryString;
                        
                        $credentials = serviceClasses::serviceCreditial()['kyb'];
                        if($credential['env_type'] == "Production"){
                            $url = $credentials['prod_url'] .'officer/search?'. $queryString;
                            $token = $credentials['prod_token'];
                        }else{
                            $url = $credentials['sand_url'] .'officer/search?'. $queryString;
                            $token = $credentials['sand_token'];
                        }

                        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                        $post = $response->json();
                        $data['response'] = json_encode($post);

                        $data_response = json_decode($data['response'], true);

                        $transaction_status = ''; 
                        $transaction_class = '';

                        if($data_response['status'] == false && $data_response['status_code'] == 400 || $data_response['status_code'] == 401){
                            $transaction_status = 'Failed';
                            $transaction_class = 'danger';
                        }else if($data_response['status'] == true && $data_response['status_code'] == 200){
                            $status = Arr::get($data_response, 'data', []);
                            if (isset($status) && is_array($status) && count($status) > 0) {
                                $transaction_status = 'Found';
                                $transaction_class = 'success';
                            }else if($status == "Record Not Found"){
                                $transaction_status = 'Not Found';
                                $transaction_class = 'warning';
                            }
                        }
                        
                        $transaction_id = $data_response['transaction_id'];

                        $tableName = $credential['env_type'] == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyb_log_id = DB::table($tableName)->select('id','kyb_log_id')->orderByDesc('id')->first();

                        $kyb_log = [
                            'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'request_id' => $data['request_id'],
                            'request' => $queryString,
                            'response' => $data['response'],
                            'cs' => $data['country_code'].'-'.$data['source'],
                            'trans_status' => $transaction_status,
                            'response_type' => 'office_search',
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'service' => 'kyb',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                
                        $kyb_table = $credential['env_type'] === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($kyb_table)->insert($kyb_log); 
                        DB::table($kyx_table)->insert($kyx_log);
                    }else{
                        //waterfall request 
                        $filteredData = array_intersect_key($data, array_flip(self::suppParam['officer']));
                        $queryString = http_build_query($filteredData);
                        $data['request'] = $queryString;

                        $credentials = serviceClasses::serviceCreditial()['kyb'];
                        if($credential['env_type'] == "Production"){
                            $url = $credentials['prod_url'] .'officer/search?'. $queryString;
                            $token = $credentials['prod_token'];
                        }else{
                            $url = $credentials['sand_url'] .'officer/search?'. $queryString;
                            $token = $credentials['sand_token'];
                        }
                        
                        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                        $post = $response->json();
                        $data['response'] = json_encode($post);

                        $data_response = json_decode($data['response'], true);

                        $transaction_status = ''; 
                        $transaction_class = '';

                        if($data_response['status'] == false && $data_response['status_code'] == 400 || $data_response['status_code'] == 401){
                            $transaction_status = 'Failed';
                            $transaction_class = 'danger';
                        }else if($data_response['status'] == true && $data_response['status_code'] == 200){
                            $status = Arr::get($data_response, 'data', []);
                            if (isset($status) && is_array($status) && count($status) > 0) {
                                $transaction_status = 'Found';
                                $transaction_class = 'success';
                            }else if($status == "Record Not Found"){
                                $transaction_status = 'Not Found';
                                $transaction_class = 'warning';
                            }
                        }
                        
                        $transaction_id = $data_response['transaction_id'];

                        $tableName = $credential['env_type'] == "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyb_log_id = DB::table($tableName)->select('id','kyb_log_id')->orderByDesc('id')->first();

                        $kyb_log = [
                            'kyb_log_id' => $kyb_log_id ? $kyb_log_id->kyb_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'request_id' => $data['request_id'],
                            'request' => $queryString,
                            'response' => $data['response'],
                            'cs' => '',
                            'trans_status' => $transaction_status,
                            'response_type' => 'office_search',
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' => $credential['kyx_id'],
                            'service' => 'kyb',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                
                        $kyb_table = $credential['env_type'] === "Production" ? 'kyb_logs_production' : 'kyb_logs_sandbox';
                        $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($kyb_table)->insert($kyb_log); 
                        DB::table($kyx_table)->insert($kyx_log);
                    }
                }else{
                    //return invalid request status manage
                }
            } 
            return $formattedData;
        }
    }
    public static function aml($csvData,$credential = [])
    {
        if(count($csvData) > 0){
            $newColumn1 = 'request';
            $newColumn2 = 'response';

            array_push($csvData[0], $newColumn1, $newColumn2);
            $formattedData = [];

            foreach (array_slice($csvData, 1) as $row) {
                $formattedRow = [];
                foreach ($csvData[0] as $index => $key) {
                    if (!empty($row[$index])) {
                        $formattedRow[$key] = $row[$index];
                    }
                }
                $formattedData[] = $formattedRow;
            }
            // dd($formattedData);
            foreach($formattedData as &$data){
                if(isset($data['request_type']) && $data['request_type'] == "verify"){
                    if(isset($data['name_type']) && ($data['name_type'] == 'p' || $data['name_type'] == 'P')){

                        if (isset($data['dob']) && !empty($data['dob'])) {
                            $dob = new DateTime($data['dob']);
                            $data['dob'] = $dob->format('Y-m-d');
                        }
                        $filteredData = array_intersect_key($data, array_flip(self::suppParamAML['verify_person']));
                        $queryString = http_build_query($filteredData);
                        $data['request'] = $queryString;
                        
                        $credentials = serviceClasses::serviceCreditial()['aml'];
                        if($credential['env_type'] == 'Sandbox'){
                            $url = $credentials['sand_url'].'verify?'. $queryString;  
                            $token = $credentials['sand_token'];  
                        }else{
                            $url = $credentials['prod_url'].'verify?'. $queryString; 
                            $token = $credentials['prod_token'];
                        }

                        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                        $post = $response->json();
                        $data['response'] = json_encode($post);

                        $data_response = json_decode($data['response'], true);

                        $transaction_status = ''; 
                        $transaction_class = '';

                        if($data_response['status'] == false && $data_response['status_code'] == 400 || $data_response['status_code'] == 401){
                            $transaction_status = 'Fail';
                            $transaction_class = 'danger';
                        }else if($data_response['status'] == true && $data_response['status_code'] == 200){
                            $status = Arr::get($data_response, 'data', []);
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
                        }
                        
                        $transaction_id = $data_response['transaction_id'];

                        $tableName = $credential['env_type'] == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                        $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();

                        $aml_log = [
                            'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' =>  $credential['kyx_id'],
                            'request_id' => $data['request_id'],
                            'request' => $queryString,
                            'response' => $data['response'],
                            'country' => isset($data['country']) ? $data['country'] : '',
                            'trans_status' => $transaction_status,
                            'response_type' => 'person_verify',
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' =>  $credential['kyx_id'],
                            'service' => 'aml',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $aml_table = $credential['env_type'] === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                        $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($aml_table)->insert($aml_log); 
                        DB::table($kyx_table)->insert($kyx_log);

                    }else if(isset($data['name_type']) && ($data['name_type'] == 'c' || $data['name_type'] == 'C')){
                        
                        $filteredData = array_intersect_key($data, array_flip(self::suppParamAML['verify_company']));
                        $queryString = http_build_query($filteredData);
                        $data['request'] = $queryString;
                        
                        $credentials = serviceClasses::serviceCreditial()['aml'];
                        if($credential['env_type'] == 'Sandbox'){
                            $url = $credentials['sand_url'].'verify?'. $queryString;  
                            $token = $credentials['sand_token'];  
                        }else{
                            $url = $credentials['prod_url'].'verify?'. $queryString; 
                            $token = $credentials['prod_token'];
                        }
                        
                        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                        $post = $response->json();
                        $data['response'] = json_encode($post);

                        $data_response = json_decode($data['response'], true);

                        $transaction_status = ''; 
                        $transaction_class = '';

                        if($data_response['status'] == false && $data_response['status_code'] == 400 || $data_response['status_code'] == 401){
                            $transaction_status = 'Fail';
                            $transaction_class = 'danger';
                        }else if($data_response['status'] == true && $data_response['status_code'] == 200){
                            $status = Arr::get($data_response, 'data', []);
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
                        }
                        
                        $transaction_id = $data_response['transaction_id'];

                        $tableName = $credential['env_type'] == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                        $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();

                        $aml_log = [
                            'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' =>  $credential['kyx_id'],
                            'request_id' => $data['request_id'],
                            'request' => $queryString,
                            'response' => $data['response'],
                            'country' => isset($data['country']) ? $data['country'] : '',
                            'trans_status' => $transaction_status,
                            'response_type' => 'company_verify',
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' =>  $credential['kyx_id'],
                            'service' => 'aml',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $aml_table = $credential['env_type'] === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                        $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($aml_table)->insert($aml_log); 
                        DB::table($kyx_table)->insert($kyx_log);
                    }else{
                        // status return if name_type is not valid
                    }
                }else if(isset($data['request_type']) && $data['request_type'] == "info"){
                    if(isset($data['name_type']) && ($data['name_type'] == 'p' || $data['name_type'] == 'P')){

                        if (isset($data['dob']) && !empty($data['dob'])) {
                            $dob = new DateTime($data['dob']);
                            $data['dob'] = $dob->format('Y-m-d');
                        }
                        $data['monitoring'] = (isset($data['monitoring']) && $data['monitoring'] === "TRUE" ? 'true' : "false"); 
                        $filteredData = array_intersect_key($data, array_flip(self::suppParamAML['info_person']));
                        $queryString = http_build_query($filteredData);
                        $data['request'] = $queryString;
                       
                        $credentials = serviceClasses::serviceCreditial()['aml'];
                        if($credential['env_type'] == 'Sandbox'){
                            $url = $credentials['sand_url'].'info?'. $queryString;  
                            $token = $credentials['sand_token'];  
                        }else{
                            $url = $credentials['prod_url'].'info?'. $queryString; 
                            $token = $credentials['prod_token'];
                        }
                        
                        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                        $post = $response->json();
                        $data['response'] = json_encode($post);

                        $data_response = json_decode($data['response'], true);

                        $transaction_status = ''; 
                        $transaction_class = '';

                        if($data_response['status_code'] == 400 || $data_response['status_code'] == 401){
                            $transaction_status = 'Fail';
                            $transaction_class = 'danger';
                        }else if($data_response['status_code'] == 200){
                            $status = Arr::get($data_response, 'message', []);
                            if (isset($status) && $status ===  "person found.") {
                                $transaction_status = 'Found';
                                $transaction_class = 'warning';
                            }else if(isset($status) && $status ===  "No person found."){
                                $transaction_status = 'Not Found';
                                $transaction_class = 'success';
                            }
                        }
                        
                        $transaction_id = $data_response['transaction_id'];

                        $tableName = $credential['env_type'] == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                        $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();

                        $aml_log = [
                            'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' =>  $credential['kyx_id'],
                            'request_id' => $data['request_id'],
                            'request' => $queryString,
                            'response' => $data['response'],
                            'country' => isset($data['country']) ? $data['country'] : '',
                            'trans_status' => $transaction_status,
                            'response_type' => isset($data['response_type']) && $data['response_type'] == "pdf" || $data['response_type'] == "PDF" ? 'person_info_pdf' : 'person_info_json',
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' =>  $credential['kyx_id'],
                            'service' => 'aml',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $aml_table = $credential['env_type'] === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                        $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($aml_table)->insert($aml_log); 
                        DB::table($kyx_table)->insert($kyx_log);

                    }else if(isset($data['name_type']) && ($data['name_type'] == 'c' || $data['name_type'] == 'C')){
                        $data['monitoring'] = (isset($data['monitoring']) && $data['monitoring'] === "TRUE" ? 'true' : "false"); 

                        $filteredData = array_intersect_key($data, array_flip(self::suppParamAML['info_company']));
                        $queryString = http_build_query($filteredData);
                        $data['request'] = $queryString;
                        
                        $credentials = serviceClasses::serviceCreditial()['aml'];
                        if($credential['env_type'] == 'Sandbox'){
                            $url = $credentials['sand_url'].'info?'. $queryString;  
                            $token = $credentials['sand_token'];  
                        }else{
                            $url = $credentials['prod_url'].'info?'. $queryString; 
                            $token = $credentials['prod_token'];
                        }
                        
                        $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                        $post = $response->json();
                        $data['response'] = json_encode($post);

                        $data_response = json_decode($data['response'], true);

                        $transaction_status = ''; 
                        $transaction_class = '';

                        if($data_response['status_code'] == 400 || $data_response['status_code'] == 401){
                            $transaction_status = 'Fail';
                            $transaction_class = 'danger';
                        }else if($data_response['status_code'] == 200){
                            $status = Arr::get($data_response, 'message', []);
                            if (isset($status) && $status ===  "company found.") {
                                $transaction_status = 'Found';
                                $transaction_class = 'warning';
                            }else if(isset($status) && $status ===  "No company found."){
                                $transaction_status = 'Not Found';
                                $transaction_class = 'success';
                            }
                        }
                        
                        $transaction_id = $data_response['transaction_id'];

                        $tableName = $credential['env_type'] == "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                        $aml_log_id = DB::table($tableName)->select('id','aml_log_id')->orderByDesc('id')->first();

                        $aml_log = [
                            'aml_log_id' => $aml_log_id ? $aml_log_id->aml_log_id + 1 : 1,
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' =>  $credential['kyx_id'],
                            'request_id' => $data['request_id'],
                            'request' => $queryString,
                            'response' => $data['response'],
                            'country' => isset($data['country']) ? $data['country'] : '',
                            'trans_status' => $transaction_status,
                            'response_type' => isset($data['response_type']) && $data['response_type'] == "pdf" || $data['response_type'] == "PDF" ? 'company_info_pdf' : 'company_info_json',
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $kyx_log = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $transaction_id,
                            'customer_id' => $credential['cust_id'],
                            'user_id' =>  $credential['kyx_id'],
                            'service' => 'aml',
                            'trans_status' => $transaction_class,
                            'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                        ];
                        $aml_table = $credential['env_type'] === "Production" ? 'aml_logs_production' : 'aml_logs_sandbox';
                        $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                
                        DB::table($aml_table)->insert($aml_log); 
                        DB::table($kyx_table)->insert($kyx_log);
                    }
                }else{
                    //return invalid request status manage
                }
            } 
            return $formattedData;
        }
    }
    public static function scan($csvData,$credential = [])
    {
        if(count($csvData) > 0){
            $newColumn1 = 'request';
            $newColumn2 = 'response';

            array_push($csvData[0], $newColumn1, $newColumn2);

            $formattedData = [];

            foreach (array_slice($csvData, 1) as $row) {
                $formattedRow = [];
                foreach ($csvData[0] as $index => $key) {
                    if (!empty($row[$index])) {
                        $formattedRow[$key] = $row[$index];
                    }
                }
                $formattedData[] = $formattedRow;
            }
            // dd($formattedData);
            foreach($formattedData as &$data){
                $paramGenToken = [
                    'grant_type' => "client_credentials",
                    'scope' => "idmvalidate",
                ];
                $credentials = serviceClasses::serviceCreditial()['scan'];

                if($credential['env_type'] == "Production"){
                    $url = $credentials['prod_url'];
                    $token = $credentials['prod_token'];
                }else{
                    $url = $credentials['sand_url'];
                    $token = $credentials['sand_token'];
                }
                $gentokenReq = Http::asForm()->withHeaders([
                    'Authorization' => $token['Authorization'],
                    'Content-Type' => $token['Content-Type']
                ])->post($url . 'token', $paramGenToken); 

                $genToken = json_decode($gentokenReq->getBody()->getContents(),true);
                
                $cleanedData = array_filter($data, function ($value) {
                    return !empty($value);
                });
                if($genToken){
                    $queryString = http_build_query($cleanedData);
                    $data['request'] = $queryString;

                    unset($data['id']);

                    $token = $genToken['access_token'];
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $token,
                        'Content-Type' => 'application/json'
                    ])->post($url . 'verify',$cleanedData);

                    $post = json_decode($response->getBody()->getContents(),true);
                    $data['response'] = json_encode($post);
                    $data_response = json_decode($data['response'], true);

                    $transaction_status = ''; 
                    $transaction_class = '';

                    if($data_response['status'] == 400){
                        $transaction_status = 'Failed';
                        $transaction_class = 'danger';
                    }else if($data_response['status'] == 200){
                        $kyx_logs = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $data_response['uniqueID'],
                            'customer_id' => $credential['cust_id'],
                            'user_id' =>  $credential['kyx_id'],
                            'service' => 'scan',
                            'trans_status' => 'pending',
                            'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
                        ];
                        $kyx_table = $credential['env_type'] == "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                        DB::table($kyx_table)->insert($kyx_logs);
                    }
                }
            } 
            return $formattedData;
        }
    }
    public static function live($csvData,$credential = [])
    {
        if(count($csvData) > 0){
            $newColumn1 = 'request';
            $newColumn2 = 'response';

            array_push($csvData[0], $newColumn1, $newColumn2);

            $formattedData = [];

            foreach (array_slice($csvData, 1) as $row) {
                $formattedRow = [];
                foreach ($csvData[0] as $index => $key) {
                    if (!empty($row[$index])) {
                        $formattedRow[$key] = $row[$index];
                    }
                }
                $formattedData[] = $formattedRow;
            }
            foreach($formattedData as &$data){
                $paramGenToken = [
                    'grant_type' => "client_credentials",
                    'scope' => "idmvalidate",
                ];
                $credentials = serviceClasses::serviceCreditial()['live'];
            
                if($credential['env_type'] == "Production"){
                    $url = $credentials['prod_url'];
                    $token = $credentials['prod_token'];
                }else{
                    $url = $credentials['sand_url'];
                    $token = $credentials['sand_token'];
                }
                $gentokenReq = Http::asForm()->withHeaders([
                    'Authorization' => $token['Authorization'],
                    'Content-Type' => $token['Content-Type']
                ])->post($url . 'token', $paramGenToken); 

                $genToken = json_decode($gentokenReq->getBody()->getContents(),true);
                
                $cleanedData = array_filter($data, function ($value) {
                    return !empty($value);
                });
                if($genToken){
                    $queryString = http_build_query($cleanedData);
                    $data['request'] = $queryString;

                    unset($data['id']);
                    $token = $genToken['access_token'];

                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $token,
                        'Content-Type' => 'application/json'
                    ])->post($url . 'verify',$cleanedData);

                    $post = json_decode($response->getBody()->getContents(),true);
                    $data['response'] = json_encode($post);
                    $data_response = json_decode($data['response'], true);

                    $transaction_status = ''; 
                    $transaction_class = '';

                    if($data_response['status'] == 400){
                        $transaction_status = 'Failed';
                        $transaction_class = 'danger';
                    }else if($data_response['status'] == 200){
                        $kyx_logs = [
                            'request_id' => $data['request_id'],
                            'trans_id' => $data_response['uniqueID'],
                            'customer_id' => $credential['cust_id'],
                            'user_id' =>  $credential['kyx_id'],
                            'service' => 'live',
                            'trans_status' => 'pending',
                            'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
                        ];
                        $kyx_table = $credential['env_type'] == "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
                        DB::table($kyx_table)->insert($kyx_logs);
                    }
                }
            } 
            return $formattedData;
        }
    }
    public static function social($csvData,$credential = [])
    {
        if(count($csvData) > 0){
            $newColumn1 = 'request';
            $newColumn2 = 'response';

            array_push($csvData[0], $newColumn1, $newColumn2);

            $formattedData = [];

            foreach (array_slice($csvData, 1) as $row) {
                $formattedRow = [];
                foreach ($csvData[0] as $index => $key) {
                    if (!empty($row[$index])) {
                        $formattedRow[$key] = $row[$index];
                    }
                }
                $formattedData[] = $formattedRow;
            }
            foreach($formattedData as &$data){

                unset($data['id']);
                $cleanedData = array_filter($data, function ($value) {
                    return !empty($value);
                });
                if(isset($data['phone'])){
                    $data['phone'] = (string) $data['phone'];
                    if (strpos( $data['phone'], 'E') !== false) {
                         $data['phone'] = sprintf('%.0f',  $data['phone']);
                    }
                }
                $queryString = http_build_query($cleanedData);

                $data['request'] = $queryString;

                $credentials = serviceClasses::serviceCreditial()['social'];
                if($credential['env_type'] == "Production"){
                    $url = $credentials['prod_url'].'?'. $queryString; 
                    $token = $credentials['prod_token'];
                }else{
                    $url = $credentials['sand_url'].'?'. $queryString;  
                    $token = $credentials['sand_token']; 
                }
                
                $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                $post = $response->json();

                $data['response'] = json_encode($post);

                $data_response = json_decode($data['response'], true);
                $transaction_status = ''; 
                $transaction_class = '';

                if($data_response['status_code'] == 400){
                    $transaction_status = 'Fail';
                    $transaction_class = 'danger';
                }else if($data_response['status_code'] == 200){
                    $status = Arr::get($data_response, 'message', []);
                    if (isset($status) && $status === "Get data") {
                        $transaction_status = 'Found';
                        $transaction_class = 'success';
                    }
                }
                $transaction_id = $data_response['status_code'] == 400 ? '' : $data_response['transaction_id'];

                $tableName = $credential['env_type'] == "Production" ? 'social_logs_production' : 'social_logs_sandbox';
                $social_log_id = DB::table($tableName)->select('id','social_log_id')->orderByDesc('id')->first();

                $social_log = [
                    'social_log_id' => $social_log_id ? $social_log_id->social_log_id + 1 : 1,
                    'trans_id' => $transaction_id,
                    'customer_id' => $credential['cust_id'],
                    'user_id' =>  $credential['kyx_id'],
                    'request_id' => $data['request_id'],
                    'request' => $queryString,
                    'response' => $data['response'],
                    'trans_status' => $transaction_status,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                $kyx_log = [
                    'request_id' => $data['request_id'],
                    'trans_id' => $transaction_id,
                    'customer_id' => $credential['cust_id'],
                    'user_id' =>  $credential['kyx_id'],
                    'service' => 'social',
                    'trans_status' => $transaction_class,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                $social_table = $credential['env_type'] === "Production" ? 'social_logs_production' : 'social_logs_sandbox';
                $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
        
                DB::table($social_table)->insert($social_log); 
                DB::table($kyx_table)->insert($kyx_log);
            } 
            return $formattedData;
        }
    }
    public static function trust($csvData,$credential = [])
    {
        if(count($csvData) > 0){
            $newColumn1 = 'request';
            $newColumn2 = 'response';

            array_push($csvData[0], $newColumn1, $newColumn2);

            $formattedData = [];

            foreach (array_slice($csvData, 1) as $row) {
                $formattedRow = [];
                foreach ($csvData[0] as $index => $key) {
                    if (!empty($row[$index])) {
                        $formattedRow[$key] = $row[$index];
                    }
                }
                $formattedData[] = $formattedRow;
            }
            foreach($formattedData as &$data){

                unset($data['id']);
                $cleanedData = array_filter($data, function ($value) {
                    return !empty($value);
                });
                if(isset($data['phone'])){
                    $data['phone'] = (string) $data['phone'];
                    if (strpos( $data['phone'], 'E') !== false) {
                         $data['phone'] = sprintf('%.0f',  $data['phone']);
                    }
                }
                $queryString = http_build_query($cleanedData);

                $data['request'] = $queryString;
                
                $credentials = serviceClasses::serviceCreditial()['trust'];
                $url = $credentials['sand_url'].'?'.$queryString;  
                $token = $credentials['sand_token']; 
                
                $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                $post = $response->json();

                $data['response'] = json_encode($post);

                $data_response = json_decode($data['response'], true);

                $transaction_status = ''; 
                $transaction_class = '';

                if($data_response['status_code'] == 400 || $data_response['status_code'] == 401 || $data_response['status_code'] == 503){
                    $transaction_status = 'Fail';
                    $transaction_class = 'danger';
                }else if($data_response['status_code'] == 200){
                    $status = Arr::get($data_response, 'message', []);
                    if (isset($status) && $status === "Get data" || $status === "Data retrieved successfully.") {
                        $transaction_status = 'Found';
                        $transaction_class = 'success';
                    }
                }
                $transaction_id = $data_response['transaction_id'];

                $trust_log_id = DB::table('trust_logs_sandbox')->select('id','trust_log_id')->orderByDesc('id')->first();

                $trust_log = [
                    'trust_log_id' => $trust_log_id ? $trust_log_id->trust_log_id + 1 : 1,
                    'trans_id' => $transaction_id,
                    'customer_id' => $credential['cust_id'],
                    'user_id' =>  $credential['kyx_id'],
                    'request_id' => $data['request_id'],
                    'request' => $queryString,
                    'response' => $data['response'],
                    'trans_status' => $transaction_status,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                $kyx_log = [
                    'request_id' => $data['request_id'],
                    'trans_id' => $transaction_id,
                    'customer_id' => $credential['cust_id'],
                    'user_id' =>  $credential['kyx_id'],
                    'service' => 'trust',
                    'trans_status' => $transaction_class,
                    'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                ];
                DB::table('trust_logs_sandbox')->insert($trust_log);
                DB::table('kyx_logs_sandbox')->insert($kyx_log);

            } 
            return $formattedData;
        }
    }
    public static function verify($csvData,$credential = [])
    {
        if(count($csvData) > 0){
            $newColumn1 = 'request';
            $newColumn2 = 'response';

            array_push($csvData[0], $newColumn1, $newColumn2);
            $formattedData = [];

            foreach (array_slice($csvData, 1) as $row) {
                $formattedRow = [];
                foreach ($csvData[0] as $index => $key) {
                    if (!empty($row[$index])) {
                        $formattedRow[$key] = $row[$index];
                    }
                }
                $formattedData[] = $formattedRow;
            }
            // dd($formattedData);
            foreach($formattedData as &$data){
                // single source
                if(isset($data['source']) && strpos($data['source'], ',') === false){
                    unset($data['id']);
                    if (isset($data['dob']) && !empty($data['dob'])) {
                        $dob = DateTime::createFromFormat('d-m-y', $data['dob']);
                        $data['dob'] = $dob->format('Y-m-d');
                    }
                    $data['double_verify'] = (isset($data['double_verify']) && $data['double_verify'] === "TRUE" ? true : false); 
                    $queryString = http_build_query($data);
                    $data['request'] = $queryString;
                    
                    $credentials = serviceClasses::serviceCreditial()['verify'];
                    if($credential['env_type'] == 'Sandbox'){
                        $url = $credentials['sand_url']. $queryString;
                        $token = $credentials['sand_token'];
                    }else{
                        $url = $credentials['prod_url']. $queryString;
                        $token = $credentials['prod_token'];
                    }

                    $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                    $post = $response->json();
                    $data['response'] = json_encode($post);
                    $data_response = json_decode($data['response'], true);

                    $transaction_status = ''; 
                    $transaction_class = '';
                    
                    $transaction_id = $data_response['trans_id'];

                    if($data_response[0]['result'] == false && $data_response[0]['status_code'] == 400){
                        $transaction_status = 'Failed';
                        $transaction_class = 'danger';
                    }else if($data_response[0]['result'] == true && $data_response[0]['status_code'] == 200){
                        $messages = array_filter(array_map(function($item) {
                            return Arr::get($item, 'message', null);
                        }, $data_response));

                        $transaction_status = in_array("Verified Successfully", $messages) ? "Verified" : "No Found";
                        $transaction_class = in_array("Verified Successfully", $messages) ? "success" : "warning";
                        
                    }
                    $age_verify_log = [
                        'trans_id' => $transaction_id,
                        'customer_id' => $credential['cust_id'],
                        'user_id' =>  $credential['kyx_id'],
                        'request_id' => $data['request_id'],
                        'request' => $queryString,
                        'response' => $data['response'],
                        'cs' => $data['country_code'].'-'.$data['source'],
                        'trans_status' => $transaction_status,
                        'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
                        'request_type' => "single_verification",
                    ];
                    
                    $kyx_log = [
                        'request_id' => $data['request_id'],
                        'trans_id' => $transaction_id,
                        'customer_id' => $credential['cust_id'],
                        'user_id' =>  $credential['kyx_id'],
                        'service' => 'verify',
                        'trans_status' => $transaction_class,
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $ageverify_table = $credential['env_type'] === "Production" ? 'ageverify_logs_production' : 'ageverify_logs_sandbox';
                    $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
            
                    DB::table($kyx_table)->insert($kyx_log);
                    DB::table($ageverify_table)->insert($age_verify_log); 

                }else if(isset($data['source']) && strpos($data['source'], ',') !== false){
                    // oneplusone source
                    unset($data['id']);
                    if (isset($data['dob']) && !empty($data['dob'])) {
                        $dob = DateTime::createFromFormat('d-m-y', $data['dob']);
                        $data['dob'] = $dob->format('Y-m-d');
                    }
                    $data['double_verify'] = (isset($data['double_verify']) && $data['double_verify'] === "TRUE" ? true : false); 
                    $queryString = http_build_query($data);
                    $data['request'] = $queryString;
                    
                    $credentials = serviceClasses::serviceCreditial()['verify'];
                    if($credential['env_type'] == 'Sandbox'){
                        $url = $credentials['sand_url']. $queryString;
                        $token = $credentials['sand_token'];
                    }else{
                        $url = $credentials['prod_url']. $queryString;
                        $token = $credentials['prod_token'];
                    }
                    
                    $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                    $post = $response->json();
                    $data['response'] = json_encode($post);

                    $data_response = json_decode($data['response'], true);

                    $transaction_status = ''; 
                    $transaction_class = '';

                    $transaction_id = $data_response['trans_id'];

                    if($data_response[0]['result'] == false && $data_response[0]['status_code'] == 400){
                        $transaction_status = 'Failed';
                        $transaction_class = 'danger';
                    }else if($data_response[0]['result'] == true && $data_response[0]['status_code'] == 200){
                        $messages = array_filter(array_map(function($item) {
                            return Arr::get($item, 'message', null);
                        }, $data_response));

                        $transaction_status = in_array("Verified Successfully", $messages) ? "Verified" : "No Found";
                        $transaction_class = in_array("Verified Successfully", $messages) ? "success" : "warning";
                        
                    }
                    $age_verify_log = [
                        'trans_id' => $transaction_id,
                        'customer_id' => $credential['cust_id'],
                        'user_id' =>  $credential['kyx_id'],
                        'request_id' => $data['request_id'],
                        'request' => $queryString,
                        'response' => $data['response'],
                        'cs' => '',
                        'trans_status' => $transaction_status,
                        'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
                        'request_type' => "1+1_verification",
                    ];
                    
                    $kyx_log = [
                        'request_id' => $data['request_id'],
                        'trans_id' => $transaction_id,
                        'customer_id' => $credential['cust_id'],
                        'user_id' =>  $credential['kyx_id'],
                        'service' => 'verify',
                        'trans_status' => $transaction_class,
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $ageverify_table = $credential['env_type'] === "Production" ? 'ageverify_logs_production' : 'ageverify_logs_sandbox';
                    $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
            
                    DB::table($kyx_table)->insert($kyx_log);
                    DB::table($ageverify_table)->insert($age_verify_log); 
                }else{
                    // waterfall
                    unset($data['id']);
                    if (isset($data['dob']) && !empty($data['dob'])) {
                        $dob = DateTime::createFromFormat('d-m-y', $data['dob']);
                        $data['dob'] = $dob->format('Y-m-d');
                    }
                    $data['double_verify'] = (isset($data['double_verify']) && $data['double_verify'] === "TRUE" ? true : false); 
                    $queryString = http_build_query($data);
                    $data['request'] = $queryString;
                    
                    $credentials = serviceClasses::serviceCreditial()['verify'];
                    if($credential['env_type'] == 'Sandbox'){
                        $url = $credentials['sand_url']. $queryString;
                        $token = $credentials['sand_token'];
                    }else{
                        $url = $credentials['prod_url']. $queryString;
                        $token = $credentials['prod_token'];
                    }
                    
                    $response = Http::withHeaders(['Authorization' => 'Bearer '.$token])->post($url);
                    $post = $response->json();
                    $data['response'] = json_encode($post);

                    $data_response = json_decode($data['response'], true);
                    $transaction_status = ''; 
                    $transaction_class = '';

                    $transaction_id = $data_response['trans_id'];

                    if($data_response[0]['result'] == false && $data_response[0]['status_code'] == 400){
                        $transaction_status = 'Failed';
                        $transaction_class = 'danger';
                    }else if($data_response[0]['result'] == true && $data_response[0]['status_code'] == 200){
                        $messages = array_filter(array_map(function($item) {
                            return Arr::get($item, 'message', null);
                        }, $data_response));

                        $transaction_status = in_array("Verified Successfully", $messages) ? "Verified" : "No Found";
                        $transaction_class = in_array("Verified Successfully", $messages) ? "success" : "warning";
                        
                    }
                    $age_verify_log = [
                        'trans_id' => $transaction_id,
                        'customer_id' => $credential['cust_id'],
                        'user_id' =>  $credential['kyx_id'],
                        'request_id' => $data['request_id'],
                        'request' => $queryString,
                        'response' => $data['response'],
                        'cs' => '',
                        'trans_status' => $transaction_status,
                        'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
                        'request_type' => "waterfall_verification",
                    ];
                    
                    $kyx_log = [
                        'request_id' => $data['request_id'],
                        'trans_id' => $transaction_id,
                        'customer_id' => $credential['cust_id'],
                        'user_id' =>  $credential['kyx_id'],
                        'service' => 'verify',
                        'trans_status' => $transaction_class,
                        'request_at' =>Carbon::now()->format('Y-m-d H:i:s')
                    ];
                    $ageverify_table = $credential['env_type'] === "Production" ? 'ageverify_logs_production' : 'ageverify_logs_sandbox';
                    $kyx_table = $credential['env_type'] === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
            
                    DB::table($kyx_table)->insert($kyx_log);
                    DB::table($ageverify_table)->insert($age_verify_log); 
                }
            } 
            return $formattedData;
        }
    }
}
