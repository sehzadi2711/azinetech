<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Helpers\bulkRequestReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BulkImportReportGenerate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bulkimport-report-generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This is used for a generate a pending Bulk Import file reports';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $pendExlSheet = DB::table('bulk_request')->select('id', 'service', 'file_name', 'status','cust_id','kyx_id','env_type')->where('status', '1')->get();
        foreach ($pendExlSheet as $pendExl) {
            $filePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);
            $credential = [
                'cust_id' => $pendExl->cust_id,
                'kyx_id' => $pendExl->kyx_id,
                'env_type' => $pendExl->env_type,
            ];
            if (file_exists($filePath)) {
                $handle = fopen($filePath, 'r');
                if ($handle !== false) {
                    $csvData = [];
                    while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                        $csvData[] = $data;
                    }
                    fclose($handle);
                    if($pendExl->service == 'KYC'){
                        $data = bulkRequestReport::kyc($csvData,$credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);
                        
                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id","country_code","source","request_id","first_name","last_name","middle_name",
                            "age","gender","city","state","zip","address","address1","address2","phone",
                            "yob","dob","id_num","id_type","email","marital_status", "id_status","request","response"
                        ];
                        fputcsv($output, $headers);

                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['country_code']) ? $row['country_code'] : '',
                                isset($row['source']) ? $row['source'] : '',
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['first_name']) ? $row['first_name'] : '',
                                isset($row['last_name']) ? $row['last_name'] : '',
                                isset($row['middle_name']) ? $row['middle_name'] : '',
                                isset($row['age']) ? $row['age'] : '',
                                isset($row['gender']) ? $row['gender'] : '',
                                isset($row['city']) ? $row['city'] : '',
                                isset($row['state']) ? $row['state'] : '',
                                isset($row['zip']) ? $row['zip'] : '',
                                isset($row['address']) ? $row['address'] : '',
                                isset($row['address1']) ? $row['address1'] : '',
                                isset($row['address2']) ? $row['address2'] : '',
                                isset($row['phone']) ? $row['phone'] : '',
                                isset($row['yob']) ? $row['yob'] : '',
                                isset($row['dob']) ? $row['dob'] : '',
                                isset($row['id_num']) ? $row['id_num'] : '',
                                isset($row['id_type']) ? $row['id_type'] : '',
                                isset($row['email']) ? $row['email'] : '',
                                isset($row['marital_status']) ? $row['marital_status'] : '',
                                isset($row['id_status']) ? $row['id_status'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);

                    }else if($pendExl->service == 'KYB'){
                        $data = bulkRequestReport::kyb($csvData,$credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);
                        
                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id","request_type","request_id","company_name","country_code","source","state","officer_name",
                            "officer_id","company_number","request","response"
                        ];
                        fputcsv($output, $headers);
                        
                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['request_type']) ? $row['request_type'] : '',
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['company_name']) ? $row['company_name'] : '',
                                isset($row['country_code']) ? $row['country_code'] : '',
                                isset($row['source']) ? $row['source'] : '',
                                isset($row['state']) ? $row['state'] : '',
                                isset($row['officer_name']) ? $row['officer_name'] : '',
                                isset($row['officer_id']) ? $row['officer_id'] : '',
                                isset($row['company_number']) ? $row['company_number'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    }else if($pendExl->service == 'AML'){
                        $data = bulkRequestReport::aml($csvData,$credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);
                        
                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id","request_type","request_id","first_name","last_name","middle_name","name_type","gender","city","state","zip",
                            "address","dob","age","country","company_name","response_type","monitoring","request","response"
                        ];
                        fputcsv($output, $headers);
                        
                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['request_type']) ? $row['request_type'] : '',
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['first_name']) ? $row['first_name'] : '',
                                isset($row['last_name']) ? $row['last_name'] : '',
                                isset($row['middle_name']) ? $row['middle_name'] : '',
                                isset($row['name_type']) ? $row['name_type'] : '',
                                isset($row['gender']) ? $row['gender'] : '',
                                isset($row['city']) ? $row['city'] : '',
                                isset($row['state']) ? $row['state'] : '',
                                isset($row['zip']) ? $row['zip'] : '',
                                isset($row['address']) ? $row['address'] : '',
                                isset($row['dob']) ? $row['dob'] : '',
                                isset($row['age']) ? $row['age'] : '',
                                isset($row['country']) ? $row['country'] : '',
                                isset($row['company_name']) ? $row['company_name'] : '',
                                isset($row['response_type']) ? $row['response_type'] : '',
                                isset($row['monitoring']) ? $row['monitoring'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    }else if($pendExl->service == 'SCAN'){
                        $data = bulkRequestReport::scan($csvData,$credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);
                        
                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id","requestID","mobile","name","country","dateOfBirth","callbackURL","redirectURL","request","response"
                        ];
                        fputcsv($output, $headers);
                        
                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['requestID']) ? $row['requestID'] : '',
                                isset($row['mobile']) ? $row['mobile'] : '',
                                isset($row['name']) ? $row['name'] : '',
                                isset($row['country']) ? $row['country'] : '',
                                isset($row['dateOfBirth']) ? $row['dateOfBirth'] : '',
                                isset($row['callbackURL']) ? $row['callbackURL'] : '',
                                isset($row['redirectURL']) ? $row['redirectURL'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    }else if($pendExl->service == 'LIVE'){
                        $data = bulkRequestReport::live($csvData,$credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);
                        
                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id","requestID","mobile","name","country","dateOfBirth","callbackURL","redirectURL","request","response"
                        ];
                        fputcsv($output, $headers);
                        
                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['requestID']) ? $row['requestID'] : '',
                                isset($row['mobile']) ? $row['mobile'] : '',
                                isset($row['name']) ? $row['name'] : '',
                                isset($row['country']) ? $row['country'] : '',
                                isset($row['dateOfBirth']) ? $row['dateOfBirth'] : '',
                                isset($row['callbackURL']) ? $row['callbackURL'] : '',
                                isset($row['redirectURL']) ? $row['redirectURL'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    }else if($pendExl->service == 'SOCIAL'){
                        $data = bulkRequestReport::social($csvData,$credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);
                        
                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id","request_id","email","phone","request","response"
                        ];
                        fputcsv($output, $headers);
                        
                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['email']) ? $row['email'] : '',
                                isset($row['phone']) ? $row['phone'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    }else if($pendExl->service == 'TRUST'){
                        $data = bulkRequestReport::trust($csvData,$credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);
                        
                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id","request_id","email","phone","ip","request","response"
                        ];
                        fputcsv($output, $headers);
                        
                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['email']) ? $row['email'] : '',
                                isset($row['phone']) ? $row['phone'] : '',
                                isset($row['ip']) ? $row['ip'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    }else if($pendExl->service == 'VERIFY'){
                        $data = bulkRequestReport::verify($csvData,$credential);
                        $updatedfilePath = storage_path('app/public/bulkReqCsv/' . $pendExl->file_name);
                        
                        $output = fopen($updatedfilePath, 'w');

                        $headers = [
                            "id","country_code","source","request_id","first_name","last_name","middle_name","age","age_range",
                            "dob","yob","gender","address","address1","address2","city","state","zip","id_num","id_type","phone",
                            "email","marital_status", "double_verify","request","response"
                        ];
                        fputcsv($output, $headers);

                        $id = 1;
                        foreach ($data as $key => $row) {
                            $csvRow = [
                                $id++,
                                isset($row['country_code']) ? $row['country_code'] : '',
                                isset($row['source']) ? $row['source'] : '',
                                isset($row['request_id']) ? $row['request_id'] : '',
                                isset($row['first_name']) ? $row['first_name'] : '',
                                isset($row['last_name']) ? $row['last_name'] : '',
                                isset($row['middle_name']) ? $row['middle_name'] : '',
                                isset($row['age']) ? $row['age'] : '',
                                isset($row['age_range']) ? $row['age_range'] : '',
                                isset($row['dob']) ? $row['dob'] : '',
                                isset($row['yob']) ? $row['yob'] : '',
                                isset($row['gender']) ? $row['gender'] : '',
                                isset($row['address']) ? $row['address'] : '',
                                isset($row['address1']) ? $row['address1'] : '',
                                isset($row['address2']) ? $row['address2'] : '',
                                isset($row['city']) ? $row['city'] : '',
                                isset($row['state']) ? $row['state'] : '',
                                isset($row['zip']) ? $row['zip'] : '',
                                isset($row['id_num']) ? $row['id_num'] : '',
                                isset($row['id_type']) ? $row['id_type'] : '',
                                isset($row['phone']) ? $row['phone'] : '',
                                isset($row['email']) ? $row['email'] : '',
                                isset($row['marital_status']) ? $row['marital_status'] : '',
                                isset($row['double_verify']) ? $row['double_verify'] : '',
                                isset($row['request']) ? $row['request'] : '',
                                isset($row['response']) ? $row['response'] : ''
                            ];
                            fputcsv($output, $csvRow);
                        }
                        fclose($output);
                        DB::table('bulk_request')->where('id', $pendExl->id)->update(['status' => 0]);
                    }
                } else {
                    echo "Failed to open the file: " . $filePath;
                }
            } else {
                echo "File not found: " . $filePath;
            }
        }
    }
}
