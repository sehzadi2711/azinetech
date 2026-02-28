<?php

namespace App\Helpers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class transReport
{
    // -------------------------
    // Date Range ID
    // --------------------------
    public static function dateRange($request)
    {
        $kyc_logs = $aml_logs = $kyb_logs = $social_logs = $scan_logs = $trust_logs = $kyc_age_logs = [];
        $request->end_date = date('Y-m-d',strtotime($request->end_date));
        $request->start_date = date('Y-m-d',strtotime($request->start_date));
        $startDate = Carbon::parse($request->start_date)->startOfDay();
        $endDate = Carbon::parse($request->end_date)->endOfDay();
        // ------------------------------- KYC -------------------------------
        if (in_array('KYC', $request->services)) {
            $kyc_logs = DB::table($request->env_type === "Production" ? "kyc_logs_production" : "kyc_logs_sandbox")
                ->where('customer_id', $request->cust_id);

            if (!empty($request->transaction_status)) {
                $kycStatusFound = array_filter($request->transaction_status, function ($status) {
                    return strpos($status, '(KYC)') !== false;
                });
                if (!empty($kycStatusFound)) {
                    $str_implode = implode(',', $kycStatusFound);
                    $str_replace = trim(str_ireplace('(KYC)', '', $str_implode));
                    $kyc_status_array = array_map('trim', explode(',', $str_replace));
                    $kyc_logs->whereIn('trans_status', $kyc_status_array);
                }
            }
            $kyc_logs = $kyc_logs->whereBetween('request_at', [$startDate, $endDate]);

            $kyc_logs = $kyc_logs->orderBy('request_at', 'desc')->get()->toArray();
        }

        // ------------------------------- KYC AGE VERIFY -------------------------------
        if (in_array('VERIFY', $request->services)) {
            $kyc_age_logs = DB::table($request->env_type === "Production" ? "ageverify_logs_production" : "ageverify_logs_sandbox")
                ->where('customer_id', $request->cust_id);

            if (!empty($request->transaction_status)) {
                $ageVerifyStatusFound = array_filter($request->transaction_status, function ($status) {
                    return strpos($status, '(VERIFY)') !== false;
                });
                if (!empty($ageVerifyStatusFound)) {
                    $str_implode = implode(',', $ageVerifyStatusFound);
                    $str_replace = trim(str_ireplace('(VERIFY)', '', $str_implode));
                    $kyc_status_array = array_map('trim', explode(',', $str_replace));
                    $kyc_age_logs->whereIn('trans_status', $kyc_status_array);
                }
            }
            $kyc_age_logs = $kyc_age_logs->whereBetween('request_at', [$startDate, $endDate]);

            $kyc_age_logs = $kyc_age_logs->orderBy('request_at', 'desc')->get()->toArray();
        }

        // ------------------------------- AML -------------------------------
        if (in_array('AML', $request->services)) {
            $aml_logs = DB::table($request->env_type === "Production" ? "aml_logs_production" : "aml_logs_sandbox")
                ->where('customer_id', $request->cust_id);

            if (!empty($request->transaction_status)) {
                $amlStatusFound = array_filter($request->transaction_status, function ($status) {
                    return strpos($status, '(AML)') !== false;
                });
                if (!empty($amlStatusFound)) {
                    $str_implode = implode(',', $amlStatusFound);
                    $str_replace = trim(str_ireplace('(AML)', '', $str_implode));
                    $aml_status_array = array_map('trim', explode(',', $str_replace));
                    $aml_logs->whereIn('trans_status', $aml_status_array);
                }
            }
            $aml_logs = $aml_logs->whereBetween('request_at', [$startDate, $endDate]);
            $aml_logs = $aml_logs->orderBy('request_at', 'desc')->get()->toArray();
        }

        // ------------------------------- KYB -------------------------------
        if (in_array('KYB', $request->services)) {
            $kyb_logs = DB::table($request->env_type === "Production" ? "kyb_logs_production" : "kyb_logs_sandbox")
                ->where('customer_id', $request->cust_id);

            if (!empty($request->transaction_status)) {
                $kybStatusFound = array_filter($request->transaction_status, function ($status) {
                    return strpos($status, '(KYB)') !== false;
                });
                if (!empty($kybStatusFound)) {
                    $str_implode = implode(',', $kybStatusFound);
                    $str_replace = trim(str_ireplace('(KYB)', '', $str_implode));
                    $kyb_status_array = array_map('trim', explode(',', $str_replace));
                    $kyb_logs->whereIn('trans_status', $kyb_status_array);
                }
            }

            $kyb_logs = $kyb_logs->whereBetween('request_at', [$startDate, $endDate]);
            $kyb_logs = $kyb_logs->orderBy('request_at', 'desc')->get()->toArray();
        }

        // ------------------------------- Social -------------------------------
        if (in_array('SOCIAL', $request->services)) {
            $social_logs = DB::table($request->env_type === "Production" ? "social_logs_production" : "social_logs_sandbox")
                ->where('customer_id', $request->cust_id);

            if (!empty($request->transaction_status)) {
                $kybStatusFound = array_filter($request->transaction_status, function ($status) {
                    return strpos($status, '(SOCIAL)') !== false;
                });
                if (!empty($kybStatusFound)) {
                    $str_implode = implode(',', $kybStatusFound);
                    $str_replace = trim(str_ireplace('(SOCIAL)', '', $str_implode));
                    $social_status_array = array_map('trim', explode(',', $str_replace));
                    $social_logs->whereIn('trans_status', $social_status_array);
                }
            }

            $social_logs = $social_logs->whereBetween('request_at', [$startDate, $endDate]);
            $social_logs = $social_logs->orderBy('request_at', 'desc')->get()->toArray();
        }

        // ------------------------------- TRUST -------------------------------
        if (in_array('TRUST', $request->services)) {
            $trust_logs = DB::table("trust_logs_sandbox")
                ->where('customer_id', $request->cust_id);

            if (!empty($request->transaction_status)) {
                $kybStatusFound = array_filter($request->transaction_status, function ($status) {
                    return strpos($status, '(TRUST)') !== false;
                });
                if (!empty($kybStatusFound)) {
                    $str_implode = implode(',', $kybStatusFound);
                    $str_replace = trim(str_ireplace('(TRUST)', '', $str_implode));
                    $trust_status_array = array_map('trim', explode(',', $str_replace));
                    $trust_logs->whereIn('trans_status', $trust_status_array);
                }
            }

            $trust_logs = $trust_logs->whereBetween('request_at', [$startDate, $endDate]);

            $trust_logs = $trust_logs->orderBy('request_at', 'desc')->get()->toArray();
        }

        // ------------------------------- SCAN -------------------------------
        $scan_logs_data = [];
        if (in_array('SCAN', $request->services)) {
            $scan_tableName =  ($request->env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
            $scan_logs = DB::table($scan_tableName)
                ->select('id', 'trans_id', 'service', 'request_id')
                ->where('customer_id', $request->cust_id)
                ->where('service', 'scan');

            if (!empty($request->transaction_status)) {
                $scanStatusFound = array_filter($request->transaction_status, function ($status) {
                    return strpos($status, '(SCAN)') !== false;
                });
                if (!empty($scanStatusFound)) {
                    $str_implode = implode(',', $scanStatusFound);
                    $str_replace = trim(str_ireplace('(SCAN)', '', $str_implode));
                    $social_status_array = array_map('trim', explode(',', $str_replace));
                    $scan_logs->whereIn('trans_status', $social_status_array);
                }
            }

            $scan_logs = $scan_logs->whereBetween('request_at', [$startDate, $endDate]);
            $scan_logs = $scan_logs->orderBy('request_at', 'desc')->get()->toArray();
            foreach ($scan_logs as $key => $scan_log) {
                if ($scan_log) {
                    if ($request->env_type === "Production") {
                        $token = "16bf9d66f76f4e869b0f801457f5480f:69f3bbf28f9c479bb231adf6a2c839b4";
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://prod.idmvalidate.com/verify/identifier/' . @$scan_log->trans_id);
                    } else {
                        $paramGenToken = [
                            'grant_type' => "client_credentials",
                            'scope' => "idmvalidate",
                        ];
                        $gentokenReq = Http::asForm()->withHeaders([
                            'Authorization' => 'Basic ' . base64_encode('7b3da9efc5a246ee83ad5ed1967a2b01:36344c07370c416ca422238f6f9e151d'),
                            'Content-Type' => 'application/x-www-form-urlencoded'
                        ])->post('https://sandbox.idmvalidate.com/token', $paramGenToken);

                        $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                        if ($genToken) {
                            $token = $genToken['access_token'];
                            $response = Http::withHeaders([
                                'Authorization' => 'Bearer ' . $token,
                                'Content-Type' => 'application/json'
                            ])->get('https://sandbox.idmvalidate.com/verify/identifier/' . $scan_log->trans_id);
                        }
                    }
                    $scan_logs_data[] = $response->json();
                }
            }
        }

        // ------------------------------- Live -------------------------------
        $live_logs_data = [];
        if (in_array('LIVE', $request->services)) {
            $live_tableName =  ($request->env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
            $live_logs = DB::table($live_tableName)
                ->select('id', 'trans_id', 'service', 'request_id')
                ->where('customer_id', $request->cust_id)
                ->where('service', 'live');

            if (!empty($request->transaction_status)) {
                $liveStatusFound = array_filter($request->transaction_status, function ($status) {
                    return strpos($status, '(LIVE)') !== false;
                });
                if (!empty($liveStatusFound)) {
                    $str_implode = implode(',', $liveStatusFound);
                    $str_replace = trim(str_ireplace('(LIVE)', '', $str_implode));
                    $live_status_array = array_map('trim', explode(',', $str_replace));
                    $live_logs->whereIn('trans_status', $live_status_array);
                }
            }

            $live_logs = $live_logs->whereBetween('request_at', [$startDate, $endDate]);
            $live_logs = $live_logs->orderBy('request_at', 'desc')->get()->toArray();
            foreach ($live_logs as $key => $live_log) {
                if ($live_log) {
                    if ($request->env_type === "Production") {
                        $paramGenToken = [
                            'grant_type' => "client_credentials",
                            'scope' => "idmvalidate",
                        ];
                        $gentokenReq = Http::asForm()->withHeaders([
                            'Authorization' => 'Basic ' . base64_encode('16bf9d66f76f4e869b0f801457f5480f:69f3bbf28f9c479bb231adf6a2c839b4'),
                            'Content-Type' => 'application/x-www-form-urlencoded'
                        ])->post('https://prod.idmvalidate.com/token', $paramGenToken);

                        $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                        if ($genToken) {
                            $token = $genToken['access_token'];
                            $response = Http::withHeaders([
                                'Authorization' => 'Bearer ' . $token,
                                'Content-Type' => 'application/json'
                            ])->get('https://prod.idmvalidate.com/verify/identifier/' . $live_log->trans_id);
                        }
                    } else {
                        $paramGenToken = [
                            'grant_type' => "client_credentials",
                            'scope' => "idmvalidate",
                        ];
                        $gentokenReq = Http::asForm()->withHeaders([
                            'Authorization' => 'Basic ' . base64_encode('4bf00246af7f4e02a4f053ba01f6d46a:4e0dec26506747bc8c4a6ae4dd25696e'),
                            'Content-Type' => 'application/x-www-form-urlencoded'
                        ])->post('https://sandbox.idmvalidate.com/token', $paramGenToken);

                        $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                        if ($genToken) {
                            $token = $genToken['access_token'];
                            $response = Http::withHeaders([
                                'Authorization' => 'Bearer ' . $token,
                                'Content-Type' => 'application/json'
                            ])->get('https://sandbox.idmvalidate.com/verify/identifier/' . $live_log->trans_id);
                        }
                    }
                    $live_logs_data[] = $response->json();
                }
            }
        }

        return [
            'aml_logs' => $aml_logs,
            'kyc_logs' => $kyc_logs,
            'kyc_age_logs' => $kyc_age_logs,
            'kyb_logs' => $kyb_logs,
            'social_logs' => $social_logs,
            'trust_logs' => $trust_logs,
            'scan_logs' => $scan_logs_data,
            'live_logs' => $live_logs_data
        ];
    }

    // -------------------------
    // REQUEST ID
    // --------------------------
    public static function requestID($request)
    {
        $kyc_logs = $aml_logs = $kyb_logs = $social_logs = $scan_logs = $kyc_age_logs = $trust_logs = [];
        // ------------------------------- KYC -------------------------------
        $kyc_logs = DB::table($request->env_type === "Production" ? "kyc_logs_production" : "kyc_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('request_id', explode(',', @$request->req_ids));

        if (!empty($request->transaction_status)) {
            $kycStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(KYC)') !== false;
            });
            if (!empty($kycStatusFound)) {
                $str_implode = implode(',', $kycStatusFound);
                $str_replace = trim(str_ireplace('(KYC)', '', $str_implode));
                $kyc_status_array = array_map('trim', explode(',', $str_replace));
                $kyc_logs->whereIn('trans_status', $kyc_status_array);
            }
        }
        $kyc_logs = $kyc_logs->orderBy('request_at', 'desc')->get()->toArray();

        // ------------------------------- KYC AGE VERIFY -------------------------------
        $kyc_age_logs = DB::table($request->env_type === "Production" ? "ageverify_logs_production" : "ageverify_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('request_id', explode(',', @$request->req_ids));

        if (!empty($request->transaction_status)) {
            $kycStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(VERIFY)') !== false;
            });
            if (!empty($kycStatusFound)) {
                $str_implode = implode(',', $kycStatusFound);
                $str_replace = trim(str_ireplace('(VERIFY)', '', $str_implode));
                $kyc_status_array = array_map('trim', explode(',', $str_replace));
                $kyc_age_logs->whereIn('trans_status', $kyc_status_array);
            }
        }
        $kyc_age_logs = $kyc_age_logs->orderBy('request_at', 'desc')->get()->toArray();


        // ------------------------------- AML -------------------------------
        $aml_logs = DB::table($request->env_type === "Production" ? "aml_logs_production" : "aml_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('request_id', explode(',', @$request->req_ids));

        if (!empty($request->transaction_status)) {
            $amlStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(AML)') !== false;
            });
            if (!empty($amlStatusFound)) {
                $str_implode = implode(',', $amlStatusFound);
                $str_replace = trim(str_ireplace('(AML)', '', $str_implode));
                $aml_status_array = array_map('trim', explode(',', $str_replace));
                $aml_logs->whereIn('trans_status', $aml_status_array);
            }
        }
        $aml_logs = $aml_logs->orderBy('request_at', 'desc')->get()->toArray();

        // ------------------------------- KYB -------------------------------
        $kyb_logs = DB::table($request->env_type === "Production" ? "kyb_logs_production" : "kyb_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('request_id', explode(',', @$request->req_ids));

        if (!empty($request->transaction_status)) {
            $kybStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(KYB)') !== false;
            });
            if (!empty($kybStatusFound)) {
                $str_implode = implode(',', $kybStatusFound);
                $str_replace = trim(str_ireplace('(KYB)', '', $str_implode));
                $kyb_status_array = array_map('trim', explode(',', $str_replace));
                $kyb_logs->whereIn('trans_status', $kyb_status_array);
            }
        }
        $kyb_logs = $kyb_logs->orderBy('request_at', 'desc')->get()->toArray();

        // ------------------------------- Social -------------------------------
        $social_logs_data = [];
        $social_logs = DB::table($request->env_type === "Production" ? "social_logs_production" : "social_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('request_id', explode(',', @$request->req_ids));

        if (!empty($request->transaction_status)) {
            $kybStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(SOCIAL)') !== false;
            });
            if (!empty($kybStatusFound)) {
                $str_implode = implode(',', $kybStatusFound);
                $str_replace = trim(str_ireplace('(SOCIAL)', '', $str_implode));
                $social_status_array = array_map('trim', explode(',', $str_replace));
                $social_logs->whereIn('trans_status', $social_status_array);
            }
        }
        $social_logs = $social_logs->orderBy('request_at', 'desc')->get()->toArray();


        // ------------------------------- TRUST -------------------------------
        $trust_logs = DB::table("trust_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('request_id', explode(',', @$request->req_ids));

        if (!empty($request->transaction_status)) {
            $kybStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(TRUST)') !== false;
            });
            if (!empty($kybStatusFound)) {
                $str_implode = implode(',', $kybStatusFound);
                $str_replace = trim(str_ireplace('(TRUST)', '', $str_implode));
                $trust_status_array = array_map('trim', explode(',', $str_replace));
                $trust_logs->whereIn('trans_status', $trust_status_array);
            }
        }
        $trust_logs = $trust_logs->orderBy('request_at', 'desc')->get()->toArray();

        // ------------------------------- SCAN -------------------------------
        $scan_logs_data = [];
        if (in_array('SCAN', $request->services)) {
            $scan_tableName =  ($request->env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
            $scan_logs = DB::table($scan_tableName)
                ->select('id', 'trans_id', 'service', 'request_id')
                ->where('customer_id', $request->cust_id)
                ->whereIn('request_id', explode(',', @$request->req_ids))
                ->where('service', 'scan');

            if (!empty($request->transaction_status)) {
                $scanStatusFound = array_filter($request->transaction_status, function ($status) {
                    return strpos($status, '(SCAN)') !== false;
                });
                if (!empty($scanStatusFound)) {
                    $str_implode = implode(',', $scanStatusFound);
                    $str_replace = trim(str_ireplace('(SCAN)', '', $str_implode));
                    $social_status_array = array_map('trim', explode(',', $str_replace));
                    $scan_logs->whereIn('trans_status', $social_status_array);
                }
            }
            $scan_logs = $scan_logs->orderBy('request_at', 'desc')->get()->toArray();

            foreach ($scan_logs as $key => $scan_log) {
                if ($scan_log) {
                    if ($request->env_type === "Production") {
                        $token = "16bf9d66f76f4e869b0f801457f5480f:69f3bbf28f9c479bb231adf6a2c839b4";
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://prod.idmvalidate.com/verify/identifier/' . @$scan_log->trans_id);
                    } else {
                        $paramGenToken = [
                            'grant_type' => "client_credentials",
                            'scope' => "idmvalidate",
                        ];
                        $gentokenReq = Http::asForm()->withHeaders([
                            'Authorization' => 'Basic ' . base64_encode('7b3da9efc5a246ee83ad5ed1967a2b01:36344c07370c416ca422238f6f9e151d'),
                            'Content-Type' => 'application/x-www-form-urlencoded'
                        ])->post('https://sandbox.idmvalidate.com/token', $paramGenToken);

                        $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                        if ($genToken) {
                            $token = $genToken['access_token'];
                            $response = Http::withHeaders([
                                'Authorization' => 'Bearer ' . $token,
                                'Content-Type' => 'application/json'
                            ])->get('https://sandbox.idmvalidate.com/verify/identifier/' . $scan_log->trans_id);
                        }
                    }
                    $scan_logs_data[] = $response->json();
                }
            }
        }

        // ------------------------------- Live -------------------------------
        $live_logs_data = [];
        $live_tableName =  ($request->env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
        $live_logs = DB::table($live_tableName)
            ->select('id', 'trans_id', 'service', 'request_id')
            ->where('customer_id', $request->cust_id)
            ->whereIn('request_id', explode(',', @$request->req_ids))
            ->where('service', 'live');

        if (!empty($request->transaction_status)) {
            $liveStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(LIVE)') !== false;
            });
            if (!empty($liveStatusFound)) {
                $str_implode = implode(',', $liveStatusFound);
                $str_replace = trim(str_ireplace('(LIVE)', '', $str_implode));
                $live_status_array = array_map('trim', explode(',', $str_replace));
                $live_logs->whereIn('trans_status', $live_status_array);
            }
        }

        $live_logs = $live_logs->orderBy('request_at', 'desc')->get()->toArray();
        foreach ($live_logs as $key => $live_log) {
            if ($live_log) {
                if ($request->env_type === "Production") {
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('16bf9d66f76f4e869b0f801457f5480f:69f3bbf28f9c479bb231adf6a2c839b4'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://prod.idmvalidate.com/token', $paramGenToken);

                    $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                    if ($genToken) {
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://prod.idmvalidate.com/verify/identifier/' . $live_log->trans_id);
                    }
                } else {
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('4bf00246af7f4e02a4f053ba01f6d46a:4e0dec26506747bc8c4a6ae4dd25696e'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://sandbox.idmvalidate.com/token', $paramGenToken);

                    $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                    if ($genToken) {
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://sandbox.idmvalidate.com/verify/identifier/' . $live_log->trans_id);
                    }
                }
                $live_logs_data[] = $response->json();
            }
        }


        return [
            'aml_logs' => $aml_logs,
            'kyc_logs' => $kyc_logs,
            'kyc_age_logs' => $kyc_age_logs,
            'kyb_logs' => $kyb_logs,
            'social_logs' => $social_logs,
            'trust_logs' => $trust_logs,
            'scan_logs' => $scan_logs_data,
            'live_logs' => $live_logs_data,
        ];
    }

    // -------------------------
    // Transaction ID
    // --------------------------
    public static function transID($request)
    {
        $kyc_logs = $aml_logs = $kyb_logs = $social_logs = $scan_logs = $kyc_age_logs = $trust_logs = [];
        // ------------------------------- KYC -------------------------------
        $kyc_logs = DB::table($request->env_type === "Production" ? "kyc_logs_production" : "kyc_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('trans_id', explode(',', @$request->trans_ids));

        if (!empty($request->transaction_status)) {
            $kycStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(KYC)') !== false;
            });
            if (!empty($kycStatusFound)) {
                $str_implode = implode(',', $kycStatusFound);
                $str_replace = trim(str_ireplace('(KYC)', '', $str_implode));
                $kyc_status_array = array_map('trim', explode(',', $str_replace));
                $kyc_logs->whereIn('trans_status', $kyc_status_array);
            }
        }
        $kyc_logs = $kyc_logs->orderBy('request_at', 'desc')->get()->toArray();

        // ------------------------------- KYC AGE VERIFY-------------------------------
        $kyc_age_logs = DB::table($request->env_type === "Production" ? "ageverify_logs_production" : "ageverify_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('trans_id', explode(',', @$request->trans_ids));

        if (!empty($request->transaction_status)) {
            $kycAgeStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(KYC)') !== false;
            });
            if (!empty($kycAgeStatusFound)) {
                $str_implode = implode(',', $kycAgeStatusFound);
                $str_replace = trim(str_ireplace('(KYC)', '', $str_implode));
                $kyc_age_status_array = array_map('trim', explode(',', $str_replace));
                $kyc_age_logs->whereIn('trans_status', $kyc_age_status_array);
            }
        }
        $kyc_age_logs = $kyc_age_logs->orderBy('request_at', 'desc')->get()->toArray();

        // ------------------------------- AML -------------------------------
        $aml_logs = DB::table($request->env_type === "Production" ? "aml_logs_production" : "aml_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('trans_id', explode(',', @$request->trans_ids));

        if (!empty($request->transaction_status)) {
            $amlStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(AML)') !== false;
            });
            if (!empty($amlStatusFound)) {
                $str_implode = implode(',', $amlStatusFound);
                $str_replace = trim(str_ireplace('(AML)', '', $str_implode));
                $aml_status_array = array_map('trim', explode(',', $str_replace));
                $aml_logs->whereIn('trans_status', $aml_status_array);
            }
        }
        $aml_logs = $aml_logs->orderBy('request_at', 'desc')->get()->toArray();

        // ------------------------------- KYB -------------------------------
        $kyb_logs = DB::table($request->env_type === "Production" ? "kyb_logs_production" : "kyb_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('trans_id', explode(',', @$request->trans_ids));

        if (!empty($request->transaction_status)) {
            $kybStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(KYB)') !== false;
            });
            if (!empty($kybStatusFound)) {
                $str_implode = implode(',', $kybStatusFound);
                $str_replace = trim(str_ireplace('(KYB)', '', $str_implode));
                $kyb_status_array = array_map('trim', explode(',', $str_replace));
                $kyb_logs->whereIn('trans_status', $kyb_status_array);
            }
        }
        $kyb_logs = $kyb_logs->orderBy('request_at', 'desc')->get()->toArray();

        // ------------------------------- Social -------------------------------
        $social_logs = DB::table($request->env_type === "Production" ? "social_logs_production" : "social_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('trans_id', explode(',', @$request->trans_ids));

        if (!empty($request->transaction_status)) {
            $kybStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(SOCIAL)') !== false;
            });
            if (!empty($kybStatusFound)) {
                $str_implode = implode(',', $kybStatusFound);
                $str_replace = trim(str_ireplace('(SOCIAL)', '', $str_implode));
                $social_status_array = array_map('trim', explode(',', $str_replace));
                $social_logs->whereIn('trans_status', $social_status_array);
            }
        }
        $social_logs = $social_logs->orderBy('request_at', 'desc')->get()->toArray();

        // ------------------------------- TRUST -------------------------------
        $trust_logs = DB::table("trust_logs_sandbox")
            ->where('customer_id', $request->cust_id)->whereIn('trans_id', explode(",", @$request->trans_ids));

        if (!empty($request->transaction_status)) {
            $kybStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(TRUST)') !== false;
            });
            if (!empty($kybStatusFound)) {
                $str_implode = implode(',', $kybStatusFound);
                $str_replace = trim(str_ireplace('(TRUST)', '', $str_implode));
                $trust_status_array = array_map('trim', explode(',', $str_replace));
                $trust_logs->whereIn('trans_status', $trust_status_array);
            }
        }
        $trust_logs = $trust_logs->orderBy('request_at', 'desc')->get()->toArray();

        // ------------------------------- SCAN -------------------------------
        $scan_logs_data = [];
        $scan_tableName =  ($request->env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
        $scan_logs = DB::table($scan_tableName)
            ->select('id', 'trans_id', 'service', 'request_id')
            ->where('customer_id', $request->cust_id)
            ->whereIn('trans_id', explode(",", @$request->trans_ids))
            ->where('service', 'scan');

        if (!empty($request->transaction_status)) {
            $scanStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(SCAN)') !== false;
            });
            if (!empty($scanStatusFound)) {
                $str_implode = implode(',', $scanStatusFound);
                $str_replace = trim(str_ireplace('(SCAN)', '', $str_implode));
                $social_status_array = array_map('trim', explode(',', $str_replace));
                $scan_logs->whereIn('trans_status', $social_status_array);
            }
        }
        $scan_logs = $scan_logs->orderBy('request_at', 'desc')->get()->toArray();

        foreach ($scan_logs as $key => $scan_log) {
            if ($scan_log) {
                if ($request->env_type === "Production") {
                    $token = "16bf9d66f76f4e869b0f801457f5480f:69f3bbf28f9c479bb231adf6a2c839b4";
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $token,
                        'Content-Type' => 'application/json'
                    ])->get('https://prod.idmvalidate.com/verify/identifier/' . @$scan_log->trans_id);
                } else {
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('7b3da9efc5a246ee83ad5ed1967a2b01:36344c07370c416ca422238f6f9e151d'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://sandbox.idmvalidate.com/token', $paramGenToken);

                    $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                    if ($genToken) {
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://sandbox.idmvalidate.com/verify/identifier/' . $scan_log->trans_id);
                    }
                }
                $scan_logs_data[] = $response->json();
            }
        }

        // ------------------------------- Live -------------------------------
        $live_logs_data = [];
        $live_tableName =  ($request->env_type == "Production" ? "kyx_logs_production" : "kyx_logs_sandbox");
        $live_logs = DB::table($live_tableName)
            ->select('id', 'trans_id', 'service', 'request_id')
            ->where('customer_id', $request->cust_id)
            ->whereIn('trans_id', explode(",", @$request->trans_ids))
            ->where('service', 'live');

        if (!empty($request->transaction_status)) {
            $liveStatusFound = array_filter($request->transaction_status, function ($status) {
                return strpos($status, '(LIVE)') !== false;
            });
            if (!empty($liveStatusFound)) {
                $str_implode = implode(',', $liveStatusFound);
                $str_replace = trim(str_ireplace('(LIVE)', '', $str_implode));
                $live_status_array = array_map('trim', explode(',', $str_replace));
                $live_logs->whereIn('trans_status', $live_status_array);
            }
        }

        $live_logs = $live_logs->orderBy('request_at', 'desc')->get()->toArray();
        foreach ($live_logs as $key => $live_log) {
            if ($live_log) {
                if ($request->env_type === "Production") {
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('16bf9d66f76f4e869b0f801457f5480f:69f3bbf28f9c479bb231adf6a2c839b4'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://prod.idmvalidate.com/token', $paramGenToken);

                    $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                    if ($genToken) {
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://prod.idmvalidate.com/verify/identifier/' . $live_log->trans_id);
                    }
                } else {
                    $paramGenToken = [
                        'grant_type' => "client_credentials",
                        'scope' => "idmvalidate",
                    ];
                    $gentokenReq = Http::asForm()->withHeaders([
                        'Authorization' => 'Basic ' . base64_encode('4bf00246af7f4e02a4f053ba01f6d46a:4e0dec26506747bc8c4a6ae4dd25696e'),
                        'Content-Type' => 'application/x-www-form-urlencoded'
                    ])->post('https://sandbox.idmvalidate.com/token', $paramGenToken);

                    $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
                    if ($genToken) {
                        $token = $genToken['access_token'];
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $token,
                            'Content-Type' => 'application/json'
                        ])->get('https://sandbox.idmvalidate.com/verify/identifier/' . $live_log->trans_id);
                    }
                }
                $live_logs_data[] = $response->json();
            }
        }

        return [
            'aml_logs' => $aml_logs,
            'kyc_logs' => $kyc_logs,
            'kyc_age_logs' => $kyc_age_logs,
            'kyb_logs' => $kyb_logs,
            'social_logs' => $social_logs,
            'trust_logs' => $trust_logs,
            'scan_logs' => $scan_logs_data,
            'live_logs' => $live_logs_data
        ];
    }
}
