<?php

namespace App\Helpers;

use DateTime;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class bulkRequestParams
{
    public static function kyc($csvData)
    {
        $errors = [];
        $kycArr = [
            'id' => 'required',
            'request_id' => 'required',
            'country_code' => 'required',
            'source' => 'required',
            'first_name' => 'required',
            'last_name' => 'required',
            'middle_name' => 'optional',
            'age' => 'optional',
            'gender' => 'optional',
            'city' => 'optional',
            'state' => 'optional',
            'zip' => 'optional',
            'address' => 'optional',
            'address1' => 'optional',
            'address2' => 'optional',
            'phone' => 'optional',
            'yob' => 'optional',
            'dob' => 'optional',
            'id_num' => 'optional',
            'id_type' => 'optional',
            'email' => 'optional',
            'marital_status' => 'optional',
            'id_status' => 'optional'
        ];

        $fields = array_keys($kycArr);

        $notAllowParams = array_filter(array_diff($csvData[0], $fields));
        if (!empty($notAllowParams)) {
             $errors[] = "Row 0: " . implode(', ', $notAllowParams) . " is not an allowed parameter.";
        }
        if(count($csvData) > 1){
            $rules = [
                'id' => ['required'],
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
                'id_num' => ['sometimes', 'regex:/^[A-Za-z0-9]+$/'],
                'marital_status' => ['sometimes', Rule::in(['single', 'married', 'divorced', 'widowed'])]
            ];

            foreach ($csvData as $index => $row) {
                if ($index === 0) continue;
    
                if (count($csvData[0]) === count($row)) {
                    $data = array_combine($csvData[0], $row);
                } else {
                    $errors[] = "Row $index: The number of columns does not match the header.";
                    continue;
                }
    
                $validator = Validator::make($data, $rules);
                if ($validator->fails()) {
                    foreach ($validator->errors()->all() as $error) {
                        $errors[] = "Row $index: $error";
                    }
                }
            }
        }
        return $errors;
    }
    public static function kyb($csvData)
    {
        $errors = [];

        $fields = [
            "id",
            "request_type",
            "company_name",
            "state",
            "country_code",
            "source",
            "request_id",
            "company_number",
            "officer_name",
            "officer_id",
        ];

        if (count($csvData) > 1) {
            $notAllowParams = array_filter(array_diff($csvData[0], $fields));
            if (!empty($notAllowParams)) {
                 $errors[] = "Row 0: " . implode(', ', $notAllowParams) . " is not an allowed parameter.";
            }

            foreach ($csvData as $index => $row) {
                if ($index === 0) continue;

                $data = array_combine($csvData[0], $row);
                $rules = [
                    'country_code' => ['required', 'string', 'min:2', 'max:2', 'regex:/^[A-Z]{2}$/'],
                    'request_id' => ['required'],
                ];

                if (array_key_exists('source', $data) && empty($data['source'])) {
                    $rules['source'] = ['required'];
                }

                $reqType = $data['request_type'] ?? null;
                if ($reqType === 'company_details') {
                    if (isset($data['source']) && in_array(8, explode(",", $data['source']))) {
                        $rules['company_number'] = ['required', 'min:12', 'max:13'];
                        $rules['company_name'] = ['nullable'];
                    } else {
                        $rules['company_name'] = 'required_without:company_number';
                        $rules['company_number'] = 'required_without:company_name';
                    }
                } elseif ($reqType === 'company_search') {
                    $rules['company_name'] = 'required';
                } elseif ($reqType === 'office_search') {
                    $rules['officer_name'] = 'required';
                }

                $validator = Validator::make($data, $rules);
                if ($validator->fails()) {
                    $errors[] = "Row $index: " . implode(', ', $validator->errors()->all());
                }
            }
        }
        return $errors;
    }
    public static function aml($csvData)
    {
        $errors = [];
        $fields = [
            "id",
            "request_type",
            "name_type",
            "request_id",
            "company_name",
            "country",
            "response_type",
            "monitoring",
            "address",
            "city",
            "state",
            "zip",
            "first_name",
            "middle_name",
            "last_name",
            "dob",
            "age",
            "gender"
        ];
        $notAllowParams = array_filter(array_diff($csvData[0], $fields));
        if (!empty($notAllowParams)) {
            $errors[] = "Row 0: " . implode(', ', $notAllowParams) . " is not an allowed parameter.";
        }
        if (count($csvData) > 1) {
            $rules = [];
            foreach ($csvData as $index => $row) {
                if ($index === 0) continue;

                if (count($csvData[0]) === count($row)) {
                    $data = array_combine($csvData[0], $row);
                } else {
                    $errors[] = "Row $index: The number of columns does not match the header.";
                    continue;
                }

                $requestType = $data['request_type'] ?? null;
                $nameType = $data['name_type'] ?? null;

                // New rules based on name_type and request_type
                if (in_array(strtoupper($nameType), ['C'])) {
                    if ($requestType === 'info') {
                        $rules = [
                            'name_type' => ['required', Rule::in('P', 'C', 'p', 'c')],
                            'request_id' => ['required'],
                            'company_name' => ['required'],
                            'country' => ['sometimes', 'string', 'size:2', 'regex:/^([A-Z]){2}+$/'],
                            'response_type' => ['sometimes', Rule::in('pdf', 'PDF', 'json', 'JSON')],
                            'monitoring' => ['sometimes','nullable', Rule::in('true', 'false','TRUE','FALSE')],
                        ];
                    } elseif ($requestType === 'verify') {
                        $rules = [
                            'name_type' => ['required', Rule::in('P', 'C', 'p', 'c')],
                            'request_id' => ['required'],
                            'company_name' => ['required'],
                            'address' => ['sometimes'],
                            'city' => ['sometimes', 'string', 'min:2'],
                            'state' => ['sometimes', 'string', 'min:2'],
                            'zip' => ['sometimes'],
                            'country' => ['sometimes', 'string', 'size:2', 'regex:/^([A-Z]){2}+$/'],
                        ];
                    }
                } elseif (in_array(strtoupper($nameType), ['P'])) {
                    if ($requestType === 'info') {
                        $rules = [
                            'name_type' => ['required', Rule::in('P', 'C', 'p', 'c')],
                            'request_id' => ['required'],
                            'first_name' => ['required'],
                            'middle_name' => ['sometimes'],
                            'last_name' => ['required'],
                            'dob' => ['sometimes', 'date_format:Y-m-d', 'after:1900-01-01'],
                            'age' => ['sometimes', 'string', 'size:2', 'regex:/^([0-9]){2}+$/'],
                            'country' => ['sometimes', 'string', 'size:2', 'regex:/^([A-Z]){2}+$/'],
                            'response_type' => ['sometimes', Rule::in('pdf', 'PDF', 'json', 'JSON')],
                            'monitoring' => ['sometimes','nullable', Rule::in('true', 'false','TRUE','FALSE')],
                        ];
                    } elseif ($requestType === 'verify') {
                        $rules = [
                            'name_type' => ['required', Rule::in('P', 'C', 'p', 'c')],
                            'request_id' => ['required'],
                            'first_name' => ['required'],
                            'middle_name' => ['sometimes'],
                            'last_name' => ['required'],
                            'gender' => ['sometimes', 'string', Rule::in(['m', 'f', 'M', 'F', 'MALE', 'FEMALE', 'male', 'female'])],
                            'dob' => ['sometimes', 'after:1900-01-01'],
                            'age' => ['sometimes', 'string', 'size:2', 'regex:/^([0-9]){2}+$/'],
                            'address' => ['sometimes'],
                            'city' => ['sometimes', 'string', 'min:2'],
                            'state' => ['sometimes', 'string', 'min:2'],
                            'country' => ['sometimes', 'string', 'size:2', 'regex:/^([A-Z]){2}+$/'],
                            'zip' => ['sometimes'],
                        ];
                    }
                }

                // New rule to ensure either age or dob is provided
                $rules['age'] = ['sometimes', 'string', 'size:2', 'regex:/^([0-9]){2}+$/'];
                $rules['dob'] = ['sometimes', 'after:1900-01-01'];
                
                $validator = Validator::make($data, $rules);
                if ($validator->fails()) {
                    $errors[] = "Row $index: " . implode(', ', $validator->errors()->all());
                }
            }
        }
        return $errors;
    }
    public static function scan($csvData)
    {
        $allowedKeys = ['id', 'requestID', 'name', 'country', 'mobile', 'dateOfBirth', 'callbackURL', 'redirectURL'];
        $errors = [];
        $notAllowParams = array_filter(array_diff($csvData[0], $allowedKeys));
        if (!empty($notAllowParams)) {
             $errors[] = "Row 0: " . implode(', ', $notAllowParams) . " is not an allowed parameter.";
        }
        if(count($csvData) > 1){
            $rules = [
                'id' => ['required'],
                'requestID' => ['required'],
                'name' => ['required'],
                'country' => ['required'],
                'mobile' => ['sometimes', 'regex:/^[0-9+\-]+$/'],
                'dateOfBirth' => ['sometimes', 'date_format:Y-m-d'],
                'callbackURL' => ['sometimes', 'url'],
                'redirectURL' => ['sometimes', 'url'],
            ];

            foreach ($csvData as $index => $row) {
                if ($index === 0) continue; 
                
                $data = array_combine($csvData[0], $row);
                
                foreach ($csvData as $index => $row) {
                    if ($index === 0) continue;
        
                    if (count($csvData[0]) === count($row)) {
                        $data = array_combine($csvData[0], $row);
                    } else {
                        $errors[] = "Row $index: The number of columns does not match the header.";
                        continue;
                    }
        
                    $validator = Validator::make($data, $rules);
                    if ($validator->fails()) {
                        $errors[] = "Row $index: " . implode(', ', $validator->errors()->all());
                    }
                }
            }
        }
        return $errors;
    }
    public static function live($csvData)
    {
        return self::scan($csvData);
    }
    public static function social($csvData)
    {
        $errors = [];
        
        $allowedKeys = ['id', 'request_id', 'email', 'phone'];
    
        $notAllowParams = array_filter(array_diff($csvData[0], $allowedKeys));
        if (!empty($notAllowParams)) {
             $errors[] = "Row 0: " . implode(', ', $notAllowParams) . " is not an allowed parameter.";
        }

        if(count($csvData) > 1){
            $rules = [
                'id' => ['required'],
                'request_id' => ['required'],
                'email' => ['sometimes', 'nullable', 'email'],
                'phone' => ['sometimes', 'nullable', 'regex:/^[0-9+\-]+$/'],
            ];
            foreach ($csvData as $index => $row) {
                if ($index === 0) continue;
    
                if (count($csvData[0]) === count($row)) {
                    $data = array_combine($csvData[0], $row);
                } else {
                    $errors[] = "Row $index: The number of columns does not match the header.";
                    continue;
                }
    
                if (empty($data['email']) && empty($data['phone'])) {
                    $errors[] = "Row $index: At least one of 'email' or 'phone' is required.";
                }
    
                $validator = Validator::make($data, $rules);
                if ($validator->fails()) {
                    $errors[] = "Row $index: " . implode(', ', $validator->errors()->all());
                }
            }
        }
        return $errors;
    }
    public static function trust($csvData)
    {
        $errors = [];
        $allowedKeys = ['id', 'request_id', 'email', 'phone', 'ip'];
        
        $notAllowParams = array_filter(array_diff($csvData[0], $allowedKeys));
        if (!empty($notAllowParams)) {
             $errors[] = "Row 0: " . implode(', ', $notAllowParams) . " is not an allowed parameter.";
        }

        if(count($csvData) > 1){
            $rules = [
                'id' => ['required'],
                'request_id' => ['required'],
                'email' => ['sometimes', 'nullable', 'email'],
                'phone' => ['sometimes', 'nullable', 'regex:/^[0-9+\-]+$/'],
                'ip' => ['sometimes', 'nullable', 'ip'],
            ];
          
            foreach ($csvData as $index => $row) {
                if ($index === 0) continue;
    
                if (count($csvData[0]) === count($row)) {
                    $data = array_combine($csvData[0], $row);
                } else {
                    $errors[] = "Row $index: The number of columns does not match the header.";
                    continue;
                }
                if (empty($data['email']) && empty($data['phone']) && empty($data['ip'])) {
                    $errors[] = "Row $index: At least one of 'email', 'phone' or 'ip' is required.";
                }
    
                $validator = Validator::make($data, $rules);
                if ($validator->fails()) {
                    $errors[] = "Row $index: " . implode(', ', $validator->errors()->all());
                }
            }
        }
        return $errors;
    }
    public static function verify($csvData)
    {
        $errors = [];
        $verifyArr = [
            'id' => 'required',
            'request_id' => 'required',
            'country_code' => 'required',
            'first_name' => 'optional',
            'last_name' => 'optional',
            'source' => 'optional',
            'middle_name' => 'optional',
            'age' => 'optional',
            'age_range' => 'optional',
            'dob' => 'optional',
            'yob' => 'optional',
            'gender' => 'optional',
            'address' => 'optional',
            'address1' => 'optional',
            'address2' => 'optional',
            'city' => 'optional',
            'state' => 'optional',
            'zip' => 'optional',
            'id_num' => 'optional',
            'id_type' => 'optional',
            'phone' => 'optional',
            'email' => 'optional',
            'marital_status' => 'optional',
            'double_verify' => 'optional'
        ];
        $fields = array_keys($verifyArr);
        $notAllowParams = array_filter(array_diff($csvData[0], $fields));
        if (!empty($notAllowParams)) {
             $errors[] = "Row 0: " . implode(', ', $notAllowParams) . " is not an allowed parameter.";
        }
        if(count($csvData) > 1){
            $rules = [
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
                'double_verify' => ['sometimes', 'nullable', Rule::in('true', 'false','TRUE','FALSE')],
            ];
            foreach ($csvData as $index => $row) {
                if ($index === 0) continue; 

                if (count($csvData[0]) === count($row)) {
                    $data = array_combine($csvData[0], $row);
                } else {
                    $errors[] = "Row $index: The number of columns does not match the header.";
                    continue;
                }
                $validator = Validator::make($data, $rules);
                if ($validator->fails()) {
                    $errors[] = "Row $index: " . implode(', ', $validator->errors()->all());
                }
            }
        }
        return $errors;
    }
}
