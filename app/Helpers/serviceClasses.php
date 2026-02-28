<?php
namespace App\Helpers;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class serviceClasses{

    public const serviceSt = [
        'kyc' => [
            'Match' => 'kyc-success',
            'No match' => 'kyc-warning',
            'Partial Match' => 'kyc-success',
            'Failed' => 'kyc-danger'
        ],
        'kyb' => [
            'Found' => 'kyb-success',
            'Not Found' => 'kyb-warning',
            'Failed' => 'kyb-danger'
        ],
        'aml' => [
            'Match' => 'aml-warning',
            'No match' => 'aml-success',
            'Partial Match' => 'aml-success',
            'Failed' => 'aml-danger',
            'Found' => 'aml-warning',
            'Not Found' => 'aml-success'
        ],
        'social' => [
            'Found' => 'social-success',
            'Not Found' => 'social-warning',
            'Failed' => 'social-danger'
        ],
        'trust' => [
            'Found' => 'trust-success',
            'Not Found' => 'trust-warning',
            'Failed' => 'trust-danger'
        ],
        'scan' => [
            'Success' => 'scan-success',
            'Started' => 'scan-started',
            'Pending' => 'scan-warning',
            'Failed' => 'scan-danger',
            'Expired' => 'scan-timed_out',
            'Error' => 'scan-error'
        ],
        'live' => [
            'Success' => 'live-success',
            'Started' => 'live-started',
            'Pending' => 'live-warning',
            'Failed' => 'live-danger',
            'Expired' => 'live-timed_out',
            'Error' => 'live-error'
        ],
        'verify' => [
            'Verified' => 'verify-success',
            'No Found' => 'verify-warning',
            'Failed' => 'verify-danger'
        ]
    ];

    public static function serviceCreditial(){
         $serviceCreditial = [
            'kyc' => [
                'url' => 'https://gw.idmerit.com/',
                'token' => '41cbe589-4d72-3653-b36b-9a52ac88ef61',
            ],
            'kyb' => [
                'sand_url' => 'https://kybdev.idmerit.com/v1.4/',
                'sand_token' => 'wO6OVBqYo9Ij43jcGKNrCjEDilS2BVynyUgVdD4dAhyIO6fGKAyH54ztIVCAKfkW7wOjMeszrUojUrLVlesTkEJp2hLpiQBjBGZ5T6qSPxsxnyCTQi6OnBPn2UjJCPqVmu6Ww4CNUvtyoOpa4chLPEJutSZRgcYwaBZotgzkvniPr6ocCyzNQXFwvlDoCTE7ZmYXDcKUqsQ5wzfgahi75SA3XRkFCiTUK6mdDgClI1e0IN1dkjKdi4Qgw1I',
                'prod_url' => 'https://kyb.idmerit.com/v1.4/',
                'prod_token' => 'hervb8YSL0iCMTmltbQFKWQNoHKGsY5tPY1gR6DkWGARUC2k7vcY6QnZZSH3eueWXHBSERLokACVoZsns68zeX5kJHaEYyCwG3SxSbxnzjG2lL1nLleml3ZMF9XrJHWEQ3lSCTsRRzj14arGWmYSaX2JCeKjDxICjeL6XzvhWVvTxha62auqtX0Ct67LRi35dHSVNeGEYd1zEbiy3QFO6XigSLVXkeGd5LWFA0VFcps9fZkqPUONpSI6IVo',
            ],
            'aml' => [
                'sand_url' => 'https://amldev2.idmerit.com/v1.4/',
                'sand_token' => 'bfBYDRV0jHIPZvwU5MwGRV09l1ZXCZEDO2CjqLCMLrSTsLBMSS6ZTIlauCfLsLyWKjC3SOFhOF9WJAXOlhSTNK3pZE9opFHWksyYEPuIWYR6DJ7i5PWQjiRcxgoTqXv043MH4VuzPk5oFYQrQ4PBgcwOtn5qCbIkQEbXTkkcVSjvSzoBSDmcwkYyn3qJxK5kZ41nZcPsESuiX3ikn66Ij4rokLmKHoJhfgy1Mb7NvUQutLfajNQVBugQ7Xl',
                'prod_url' => 'https://aml2.idmerit.com/v1.4/',
                'prod_token' => 'fmVh9cWdes34MNgMHQFyrNrE8IM1SZyMh6F9bTwKpvj9HxqcGbmbJC7dCpNqwo1DBRI8hobDHwieeZwcyfLX4KXz9nLMGNKwXWCkdTSODfpXAMrEaQk2vJcOx0NnXRa0sVkajV5ECC8XCJVKQYGJwJ9R2wxPGYCqW1H0UsSq6S9YY79aNLBfrIDH9hloz3bbMeu2luFaRQPqB6rsjg0tZkiE1rGl0lV5kfUInI5PCP7i9I7lE1qPtbJZhiF',
            ],
            'social' => [
                'sand_url' => 'https://idsocial-dev.idmerit.com/v2.1/service',
                'sand_token' => 'Mo9W0aRCLDO0T0DAYHSTGnyibeIKAKeXiR8I4pdYkIpqyQcRFV9AOklxhsBoMxr0S2NVhkknAd75Gij0gTCb3SmuNE1tohh5IxpIa6pCaKSEgynWLTdB9jnjXx416g0moWApp4f0w26IihcFbXyTXqjDeRFW9RfpZZKIClAm04zRHjCCu60ZJIocEgMen5ZdQMx4izFXlpopEBZlzS3bPO1nhsyOtgsOw566eoIJDhsb5KXNqnpWIkdcH8G',
                'prod_url' => 'https://idsocial.idmerit.com/v2.1/service',
                'prod_token' => 'PWry0FhE1P8dSG8uRArw8BAV89OrqWWSdO5xcNsS7UU0C7hlmypwUxA29D9GgSAPWKbTYYYBji0r2bpM0QGP5lFLD1oQMXxQ98IEsKDWHR4aqMOVaKDDi6ZeYVfdfFQWy1P9pIQAqTD9bLLcUnXjJiMuodTDZ6KFERVa8ssrS92OqGu6pwDOCubjScj4lQEsXmoBnTcwOV12Q9NXp92LB2Ir45wFUycXiShOAx8IsUlAs0qTPsD4AP2CF78',
            ],
            'trust' => [
                'sand_url' => 'https://itrust-dev.idmerit.com/v2.1/service',
                'sand_token' => 'xJvHgxcXHFMEHAsBFVSs678Vjloc4tupIDR7gY8jkZ2zLx3RToe48vSwN5gQ3JLqmi7JjrvZwUlWUuQh19x8TzRbZEZFChJlM3S083cupxHQscQAZEgubMVi6TNNHEPGEJZzQCdBR1UVj4eY66nHshP1yH5e3YYkTS2WgUXOLhWjGKZ9G3h6PsQgEnvhwAAAFPnEqrDtM9Bp3xbuJ7Z54Xpz8U1KX8RkkRnXXcHL2t1anb4VFDfaPXfk5PF',
            ],
            'scan' => [
                'sand_url' => 'https://sandbox.idmvalidate.com/',
                'sand_token' => [
                    'Authorization' => 'Basic ' . base64_encode('7b3da9efc5a246ee83ad5ed1967a2b01:36344c07370c416ca422238f6f9e151d'),
                    'Content-Type' => 'application/x-www-form-urlencoded'
                ],
                'prod_url' => 'https://prod.idmvalidate.com/',
                'prod_token' => [
                    'Authorization' => 'Basic ' . base64_encode('16bf9d66f76f4e869b0f801457f5480f:69f3bbf28f9c479bb231adf6a2c839b4'),
                    'Content-Type' => 'application/x-www-form-urlencoded'
                ],
            ],
            'live' => [
                'sand_url' => 'https://sandbox.idmvalidate.com/',
                'sand_token' => [
                    'Authorization' => 'Basic ' . base64_encode('4bf00246af7f4e02a4f053ba01f6d46a:4e0dec26506747bc8c4a6ae4dd25696e'),
                    'Content-Type' => 'application/x-www-form-urlencoded'
                ],
                'prod_url' => 'https://prod.idmvalidate.com/',
                'prod_token' => [
                    'Authorization' => 'Basic ' . base64_encode('16bf9d66f76f4e869b0f801457f5480f:69f3bbf28f9c479bb231adf6a2c839b4'),
                    'Content-Type' => 'application/x-www-form-urlencoded'
                ],
            ],
            'verify' => [
                'sand_url' => 'https://kyc-dev.idmerit.com/v2.9/verify?',
                'sand_token' => 'FsLJycLgkaBNjY6hqvY6QuvhYEOe57WF1e0iAx4r9yCpC2YYDo8ohl82kBkQLpI8ZaBcTeEf1kLWgBtkaipYJ4JUGBLg24UvKXiXOAyvLDYNfMXH1y4PPJBvdI1FGiTAhAaUU87Rh4aDwfTIlh6JUyJ4JVmLVqk70R2bnWBZsXM9R0pXisEamCwlZ3oh8VorO396Jw1yLCFpvlVNLV9pzu5OLbMmXW7XsfAlLfOi0BCSl2j468g4fkwlMnN',
                'prod_url' => 'https://kyc.idmerit.com/v2.9/verify?',
                'prod_token' => 'beHT3bbX9zlxxF8jJNWJh8SjP9W3lVP7ffSpAfwqLm3PgEZE3fNMI5jKlwi1IvYSIU6xzZtrq6n82w16lj4uznM2nn5cbcwd0WjNt2jyxPHYzc7wgzdOWGrwDVjH1tmL0QxarRuWB0rUK1mEEnxBN2VbLEU4vLWAxuUatAvaR9TO2bL1rnKCP4fddrbqdT6tfS8mJHbIZ73cFfSmVCqyXqLCXAiZhyTnbcjGVMH9BmbQ4I1xDjwxVLABVwf',
            ],
            'b2cprifill' => [
                'sand_url' => 'https://prefill-dev.idmerit.com/v1.0/',
                'sand_token' => 'd70350a3-40aa-47bc-9878-6e21b4154925',
            ],
        ];
        return $serviceCreditial;
    }

    public static function supParamKyc(){
        $supParamKyc = [
            'request_id' => ['required'],
            'country_code' => ['required', 'string', 'size:2', 'regex:/^[A-Z]{2}$/'],
            'source' => ['required'],
            'first_name' => ['required', 'string'],
            'last_name' => ['required', 'string'],
            'middle_name' => ['sometimes', 'string'],
            'age' => ['sometimes', 'numeric', 'between:1,120'],
            'gender' => ['sometimes', Rule::in(['male', 'female', 'M', 'F'])],
            'email' => ['sometimes', 'email'],
            'phone' => ['sometimes', 'regex:/^[0-9+\-]+$/'],
            'dob' => ['sometimes', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'yob' => ['sometimes', 'date_format:Y', 'after:1900'],
            'zip' => ['sometimes'],
            'city' => ['sometimes', 'string'],
            'state' => ['sometimes', 'string'],
            'id_num' => ['sometimes', 'regex:/^[A-Za-z0-9]+$/'],
            'marital_status' => ['sometimes', Rule::in(['single', 'married', 'divorced', 'widowed'])],
            'address' => ['sometimes', 'string'],
            'address1' => ['sometimes', 'string'],
            'address2' => ['sometimes', 'string'],
            'id_type' => ['sometimes', 'string'],
            'id_status' => ['sometimes', 'string']
        ];
        return $supParamKyc;
    } 

    public static function supParamVerify(){
        $supParamVerify = [
            'request_id' => ['required'],
            'country_code' => ['required', 'string', 'size:2', 'regex:/^([A-Z]){2}+$/'],
            'first_name' => ['sometimes', 'string'],
            'last_name' => ['sometimes', 'string'],
            'middle_name' => ['sometimes', 'min:1', 'string'],
            'yob' => ['sometimes', 'date_format:Y'],
            'dob' => ['sometimes', 'before:today'],
            'gender' => ['sometimes', 'string', Rule::in(['male', 'female', 'M', 'F'])],
            'id_num' => ['sometimes', 'digits:9'],
            'age' => ['sometimes', 'regex:/^([0-9]{1,2}|[0-9]{1,2}[\+|\-])$/'],
            'age_range' => ['sometimes', 'regex:/^([0-9]{1,2}[\,|\-][0-9]{1,2})$/'],
            'source' => ['sometimes'],
            'address' => ['sometimes', 'string'],
            'address1' => ['sometimes', 'string'],
            'address2' => ['sometimes', 'string'],
            'zip' => ['sometimes'],
            'city' => ['sometimes', 'string'],
            'state' => ['sometimes', 'string'],
            'id_type' => ['sometimes', 'string'],
            'marital_status' => ['sometimes', Rule::in(['single', 'married', 'divorced', 'widowed'])],
            'double_verify' => ['sometimes', 'nullable', Rule::in('true', 'false','TRUE','FALSE')],
        ];
        return $supParamVerify;
    } 
    
    public const supParamAml = [
        'verify_person' => ['request_id', 'first_name', 'last_name', 'middle_name','gender', 'dob', 'age', 'address', 'city','state', 'zip', 'country','name_type'],
        'info_person' => ['request_id', 'first_name', 'last_name', 'middle_name', 'dob', 'age', 'response_type', 'monitoring','name_type'],
        'verify_company' => ['request_id', 'company_name', 'name_type', 'address', 'city', 'state', 'zip', 'country'],
        'info_company' => ['request_id', 'company_name', 'name_type', 'response_type', 'monitoring', 'country']
    ];

    public const companySrc = ['1', '2', '3', '4', '5', '6'];
    public const companyDtl = ['1', '2', '3', '4', '5', '7'];
    public const officerSrc = ['1', '3', '4'];

    public static function supParamKyb($source, $kybType){
        $kybParams= [
            '1' => [
                'company_search' => [
                    'company_name' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
                'company_detail' => [
                    'company_number' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
                'officer_search' => [
                    'officer_name' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
            ],
            '2' => [
                'company_search' => [
                    'company_name' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
                'company_detail' => [
                    'company_number' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
            ],
            '3' => [
                'company_search' => [
                    'company_name' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
                'company_detail' => [
                    'company_name' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
                'officer_search' => [
                    'officer_name' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
            ],
            '4' => [
                'company_search' => [
                    'company_name' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
                'company_detail' => [
                    'company_number' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
                'officer_search' => [
                    'officer_id' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
            ],
            '5' => [
                'company_search' => [
                    'company_name' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
                'company_detail' => [
                    'company_number' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
            ],
            '6' => [
                'company_search' => [
                    'company_name' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
            ],
            '7' => [
                'company_detail' => [
                    'company_number' => 'M',
                    'state' => 'O',
                    'country_code' => 'M',
                    'source' => 'M',
                    'request_id' => 'M',
                ],
            ],
        ];
        return isset($kybParams[$source][$kybType]) ? $kybParams[$source][$kybType] : null;
    } 
    public static function allowedParamKyb($kyb_request_type){
        $allowedParamKyb = [
            'company_search' => ['company_name', 'state', 'country_code', 'source', 'request_id'],
            'company_detail' => ['company_name', 'company_number', 'state', 'country_code', 'source', 'request_id'],
            'officer_search' => ['officer_name', 'officer_id', 'state', 'country_code', 'source', 'request_id']
        ];
        return isset($kyb_request_type) ? $allowedParamKyb[$kyb_request_type] : null;
    } 
    

    public static function supParamSocial(){
        $supParamSocial = [
            'request_id' => ['required'],
            'email' => ['sometimes', 'nullable', 'email'],
            'phone' => ['sometimes', 'nullable', 'regex:/^[0-9+\-]+$/']
        ];
        return $supParamSocial;
    } 

    public static function supParamTrust(){
        $supParamTrust = [
            'request_id' => ['required'],
            'email' => ['sometimes', 'nullable', 'email'],
            'phone' => ['sometimes', 'nullable', 'regex:/^[0-9+\-]+$/'],
            'ip' => ['sometimes', 'nullable', 'ip']
        ];
        return $supParamTrust;
    } 
    public static function supParamScan(){
        $supParamScan = [
            'request_id' => ['required'],
            'first_name' => ['required'],
            'country' => ['required'],
            'mobile' => ['sometimes', 'regex:/^[0-9+\-]+$/'],
            'dateOfBirth' => ['sometimes', 'date_format:Y-m-d'],
            'callbackURL' => ['sometimes', 'url'],
            'redirectURL' => ['sometimes', 'url'],
        ];
        return $supParamScan;
    } 
    public static function supParamLive(){
        $supParamLive = [
            'request_id' => ['required'],
            'first_name' => ['required'],
            'country' => ['required'],
            'mobile' => ['sometimes', 'regex:/^[0-9+\-]+$/'],
            'dateOfBirth' => ['sometimes', 'date_format:Y-m-d'],
            'callbackURL' => ['sometimes', 'url'],
            'redirectURL' => ['sometimes', 'url'],
        ];
        return $supParamLive;
    } 

    public static function subscribeService($cId = ''){
        $subServiceList = DB::table('cust_serv_subs')->where('kyx_cust_id', $cId)->orderBy('service_name')->where('activation_status',1)->pluck('service_name')->toArray();
        return $subServiceList;
    }
    public static function countryList(){
        $country = DB::table('country_master')->select('country_name','iso_code')->where('activation_status', '1')->get()->toArray();
        return $country;
    }
}
?>