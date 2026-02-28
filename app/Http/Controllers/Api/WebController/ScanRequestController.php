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

class ScanRequestController extends Controller {

    public function scanRequest(Request $request) {
        // dd($request->all());
        $env_type = $request->env_type;
        $params = $request->except('kyx_id', 'cust_id', 'env_type');
        $formattedDob = '';
        if(isset($request->dob['startDate'])){
            $dob = $request->dob['startDate'];
            $formattedDob = Carbon::parse($dob)->format('Ymd');
        }
        $params = [
            'mobile' => $request->phone,
            'name' => $request->first_name,
            'country' => $request->country_code,
            'requestID' => $request->request_id,
            'dateOfBirth' => $formattedDob,
            'callbackURL' => $request->callback_url,
            'redirectURL' => $request->redirect_url,
        ];
        // dd($params);
        $paramGenToken = [
            'grant_type' => "client_credentials",
            'scope' => "idmvalidate",
        ];
        $credentials = serviceClasses::serviceCreditial()['scan'];
            if($env_type == 'Sandbox'){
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
                ])->post($url . 'verify',$params);
                $getFinalRes = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type' => 'application/json'
                ])->get($url.'verify/identifier/' . $response['uniqueID']);
            }
        
        $post = json_decode($getFinalRes->getBody()->getContents(),true);
        // dd($post);
        
        if($post['status'] == false && $post['status_code'] == 400){
            return response()->json([
                'status' => 400,
                'response' => $post,
                'url' => $url
            ]);
        }
        
        $kyx_logs = [
            'request_id' => $request->request_id,
            'trans_id' => $post['identifier'],
            'customer_id' => $request->cust_id,
            'user_id' => $request->kyx_id,
            'service' => 'scan',
            'trans_status' => 'pending',
            'request_at' => Carbon::now()->format('Y-m-d H:i:s'),
        ];
        $kyx_table = $env_type === "Production" ? 'kyx_logs_production' : 'kyx_logs_sandbox';
        DB::table($kyx_table)->insert($kyx_logs);

        return response()->json([
            'status' => 200,
            'response' => $post,
        ]);

    }
}

// static demo response

    // $post = [
        //     "identifier"=> "e4f75e3d-a64d-4012-8e58-c9236c6250bc",
        //     "name"=> "N/A",
        //     "mobile"=> "+918460823665",
        //     "country"=> "United States",
        //     "countryCode"=> "USA",
        //     "dateOfBirth"=> "2025-01-01",
        //     "requestedTime"=> "2025-01-22T06:15:02.738+00:00",
        //     "validatedTime"=> "2025-01-22T06:29:33.677+00:00",
        //     "status"=> "failed",
        //     "documentType"=> "Driving License",
        //     "faceMatches"=> [0],
        //     "livenessDTO"=> [
        //         "probability"=> 0,
        //         "live"=> "REAL"
        //     ],
        //     "documentScore"=> "100",
        //     "riskFactor"=> "100",
        //     "nameScore"=> "100.0",
        //     "latitude"=> 23.024657,
        //     "longitude"=> 72.5029208,
        //     "userAgent"=> "Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/132.0.0.0 Mobile Safari/537.36",
        //     "dobScore"=> "33.33000183105469",
        //     "qrCode"=> "iVBORw0KGgoAAAANSUhEUgAAAZAAAAGQAQAAAACoxAthAAACBUlEQVR42u3cO27DMAyAYQYdMvYIOUqOZh/NR/ERMmYIosZ6kkrrokCoDP21FGr9dSIoUaIt4c9DIP+arFLHx/abq5y3H7PISU/K+IRAhpASovNG5Jgn298r+ciP3CGQUeSaQvTxh+iXQ82lj3FIJAb8GQJ5A0mRfE+59LRNlvrPIJA3kxbWbQKBDCV63bfZ9loT7M5WAQJxIKpKik+d74qkyU5hBYE4EDPUdvS2PZCz7d4xFATiQMqCnkdKoyJTqOt+d9oEgfiTOB7Be5HpVgujMo6a5BiHQPxJqZJyvV62oymXxnPPi63kIRB/UjLnZcup8XSzZds+knOVBIF4k1ILtdVd6gm8ua8sMQ6B+BPzVKrk2yZAVLY1WwUIZBCZS04NqXhXe1N9wQ6B+JN2/WPi1dwFlSujRTcdQSB+JD0l9oqy24HWWyIIZBSxS33OqfGoU01sYQWB+BJ1ja5vJeen4r3PyRCIH2ntbzGSSyU/BduBBIGMJKuUo84ar12fkTn3hEBGkN3ujlwlhbIJOPzeEAKBvID0vXAhXVFOmqRKXiVYCMSbqM5h8/pPmkiN5O9floRAfEj3Vlo79zQdSLpFEwIZSMp7Fs9nSquYiyEIZBxZn86Uljw5/fxqOQTiQcy63zqQVCTf8ucPIJBRxFRJ6iMH7YsHIewVVhDIywkfE4P4ki+sfmFfS/jEuwAAAABJRU5ErkJggg==",
        //     "forgeryStatus"=> "N/A",
        //     "forgeryResult"=> null,
        //     "statusInfo"=> "",
        //     "failureReason"=> "Date of birth score is low, Face match score is low, Risk score is high",
        //     "showScannedImages"=> true,
        //     "alternateText"=> null,
        //     "alternateTextScore"=> "N/A",
        //     "customProperties"=> null,
        //     "validations"=> [
        //         [
        //         "entry"=> "Eye Color",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "Zip",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "First Name",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "Middle Name",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "Gender",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "City",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "Compliance Type",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "Document Number",
        //         "match"=> true,
        //         "confidence"=> 90
        //         ],
        //         [
        //         "entry"=> "Jurisdiction-specific vehicle class",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "State",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "Issue Date",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "Street",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "Expiry Date",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "Birth Date",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ],
        //         [
        //         "entry"=> "Last Name",
        //         "match"=> true,
        //         "confidence"=> 100
        //         ]
        //     ],
        //     "imageHistory"=> [
        //         [
        //         "id"=> 214572,
        //         "identifier"=> "e4f75e3d-a64d-4012-8e58-c9236c6250bc",
        //         "uploadedTime"=> "2025-01-22T06:28:57.394+00:00",
        //         "url"=> "https://idm-images-dev.s3.us-west-2.amazonaws.com/e4f75e3d-a64d-4012-8e58-c9236c6250bc/214572_face?X-Amz-Algorithm=AWS4-HMAC-SHA256&X-Amz-Date=20250122T064458Z&X-Amz-SignedHeaders=host&X-Amz-Expires=3599&X-Amz-Credential=AKIAYIPRYRSJ4DB7THTQ%2F20250122%2Fus-west-2%2Fs3%2Faws4_request&X-Amz-Signature=818d405ebc2afa282013f363badaa71a9f6d08bebf2ca78c62e0d7e750c20e61",
        //         "processName"=> "face"
        //         ],
        //         [
        //         "id"=> 214575,
        //         "identifier"=> "e4f75e3d-a64d-4012-8e58-c9236c6250bc",
        //         "uploadedTime"=> "2025-01-22T06:29:22.129+00:00",
        //         "url"=> "https://idm-images-dev.s3.us-west-2.amazonaws.com/e4f75e3d-a64d-4012-8e58-c9236c6250bc/214575_input_cropped?X-Amz-Algorithm=AWS4-HMAC-SHA256&X-Amz-Date=20250122T064458Z&X-Amz-SignedHeaders=host&X-Amz-Expires=3600&X-Amz-Credential=AKIAYIPRYRSJ4DB7THTQ%2F20250122%2Fus-west-2%2Fs3%2Faws4_request&X-Amz-Signature=195384895bbe5d4bbcbec241d1bc982f768a73692ce71fcda5e3b45b3f56c220",
        //         "processName"=> "input_cropped"
        //         ]
        //     ],
        //     "tempFaceScores"=> null,
        //     "tenantName"=> "QATEST",
        //     "tenantLogo"=> "data:image/png;base64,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",
        //     "forgeryDetection"=> false,
        //     "requestID"=> "0001TestDev",
        //     "callbackURL"=> "http://localurl.idmerit.com:8053/idmScanCallBack/index.php",
        //     "redirectURL"=> "http://localurl.idmerit.com:8053/idmScanCallBack/index.php",
        //     "token"=> "Expired",
        //     "lastModifiedTime"=> "2025-01-22T06:29:33.678+00:00",
        //     "barcodeOutput"=> null,
        //     "ocrParseOutput"=> null,
        //     "showOtherInfo"=> false,
        //     "mrzCheckDigitResult"=> null,
        //     "agentVerificationDTO"=> null,
        //     "skipLiveness"=> false,
        //     "liveVideoCompositionDTO"=> null,
        //     "showComposedVideo"=> true,
        //     "otherDetails"=> null,
        //     "userVerificationHistoryList"=> null,
        //     "ocrOutputParsed"=> [
        //         "state"=> "Colorado",
        //         "document_type"=> "Driver License",
        //         "document_number"=> "13-217-0670",
        //         "date_of_expiry"=> "2018-05-20",
        //         "date_of_issue"=> "2013-05-08",
        //         "date_of_birth"=> "1950-05-20",
        //         "weight"=> "145",
        //         "eye_color"=> "BRO",
        //         "sex"=> "M",
        //         "name"=> "KIRTIKUMAR AMBALAL",
        //         "surname"=> "PATEL",
        //         "address"=> "3719 AUGUSTA LN\nPUEBLO, CO 81001"
        //     ],
        //     "ocrOutputParsedBack"=> null,
        //     "activeHeartAPI"=> true,
        //     "liveVideo"=> false
    // ];

    //     [ 
    //     "requestID" => "5794TestReq"
    //     "callbackURL" => "http://localurl.idmerit.com:8053/idmScanCallBack/index.php"
    //     "uniqueID" => "dc79a9c0-baba-498e-91e6-be2ec2f58632"
    //     "status" => "in_progress"
    //     "documentType" => null
    //     "barcodeType" => null
    //     "skipBarcode" => false
    //     "skipLiveness" => false
    //     "enableCardBackCapture" => false
    //     "qrCode" => "iVBORw0KGgoAAAANSUhEUgAAAZAAAAGQAQAAAACoxAthAAACE0lEQVR42u3cO5LCMAyAYTFbUHIEjrJHg6PtUXKElBRMtCSyFMWwrxlsiv1dEeIvlcaWhIPon4dA/jUZJMbb/MW+3LnKUfUi75Mc9LzOOUAgXYiH6Plt9nv9kJh1u9jZHRsTBNKLXCxElxvzx52Ocrqm4LWHiYU1BNKZDCV4x/mbtMBCIC8kmrf6o26XXgikJ8k3ZrJclH3f73yTKkAgDUiqkozEmvqbwgoCaUAejEyWWT+3oSCQp5JhrYXKp1vwylwl+b4/2oVX8hBID+LBextD3uo9kn1AIN2ItZHECyNrda6z7GFLJIslqhBIe+JJ521N1Wh1liqpjuTcgYdA2hIt3c3c6lw68PGw5SKloxBIW6Ias0okb1udZYGt9n0IpDHxWkjWVmf5Ychnqab0AAJpT9ZW58mrpCiZ5qU3ynq/gEDak6pK8q1eJLb60R622fchkKZkbSNtekoWyTkdzVUSBNKabPf9soxa0O7zD0K5pwSBdCFqtdDcRooMNI4j1akCBNKDTHFy2AsjbyNNudtZ/5YEgbQhmzHcdTd9tfWOKATSg1Rn4Wx3H8sralIdaFcIpBNJJ4ctA52iwVSIx/ijlyUhkDYkv/4TSYCfM4o4h0BeRnwZrZOA4+bkMATSm0juKflRj6U3vxZWEEhrsnkrTeNPDu5PyX3xsiQE8nxSV0kSPaUH9ZNCIB0IfyYGaUs+AceTkpVFfj3vAAAAAElFTkSuQmCC"
    //     "redirectURL" => "http://localurl.idmerit.com:8053/idmScanCallBack/index.php"
    //     "verificationLink" => "https://devapp.idmvalidate.com/aVpPOSsf"
    //     "country" => "US"
    //     "countryCode" => null
    //     "liveVideo" => false
    //   ]
        
