<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Stripe\Stripe;
use Illuminate\Http\Request;
use Stripe\Checkout\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;

class PackageController extends Controller
{
    public function index(Request $request){
        try {
            $resp = [];
            $resp['UserPackage'] = $this->getPackages(1);
            $resp['ServicePackage'] = $this->getPackages(2);

            return response()->json([
                'status' => 200,
                'response' => $resp
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 500, 'message' => 'Error fetching packages.'], 500);
        }
    }

    private function getPackages($packageType){
        return DB::table('packages')
            ->select('id', 'package_type', 'package_name', 'amount', 'sale_amount', 'duration', 'status', 'created_at')
            ->where('package_type', $packageType)
            ->where('status', 1)
            ->get()
            ->toArray();
    }

    public function transactionData(Request $request){
        try {
            $cId = $request->cust_id;
            // \DB::enableQueryLog();
            $transactions_list = DB::table('stripe_trans_history as st')
                ->select('st.id','th.stripe_trans_id','th.trans_status','th.user_id','th.trans_at', DB::raw("
                    CASE
                        WHEN JSON_EXTRACT(th.trans_for, '$.package_plan') = 'quaterly' THEN 'Quarterly'
                        WHEN JSON_EXTRACT(th.trans_for, '$.package_plan') = 'monthly' THEN 'Monthly'
                        WHEN JSON_EXTRACT(th.trans_for, '$.package_plan') = 'yearly' THEN 'Yearly'
                        WHEN JSON_EXTRACT(th.trans_for, '$.package_plan') = 'silver pack' THEN 'Silver Pack'
                        WHEN JSON_EXTRACT(th.trans_for, '$.package_plan') = 'golden pack' THEN 'Golden Pack'
                        WHEN JSON_EXTRACT(th.trans_for, '$.package_plan') = 'diamond pack' THEN 'Diamond Pack'
                        WHEN JSON_EXTRACT(th.trans_for, '$.package_plan') = '
                        platinium pack' THEN 'Platinium Pack'
                        ELSE 'Bill Pay'
                    END AS package_name
                "), DB::raw("
                    CASE
                        WHEN th.trans_status = '1' THEN 'Paid'
                        ELSE 'Unpaid'
                    END AS transaction
                "))
                ->leftJoin('transactions_history as th','th.stripe_trans_id','st.id')
                ->where('th.trans_status',1)
                ->where('th.user_id',$cId)
                ->get()->toArray();

            return response()->json([
                'status' => 200,
                'response' => $transactions_list
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 500, 'message' => 'Error fetching transaction data.'], 500);
        }
    }

    public function userPackagePay(Request $request){
        try {
            $package_plan = $request->package_plan;
            $payment_val = $request->payment_val * 100;
            $users = $request->user_count;
            $session = $this->createStripeSession($package_plan, $payment_val);

            $stripe_arr = [
                'send_req_data' => json_encode($request->all()),
                'session_id' => $session->id,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ];

            $successUrl = route('success', $session->id, false);

            DB::table('stripe_trans_history')->insert($stripe_arr);

            return response()->json([
                'status_code' => 200,
                'stripePaymentURL' => $session->url,
                'session_id' => $session->id,
                'success_url' => $successUrl,
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 500, 'message' => 'Error processing payment.'], 500);
        }
    }

    public function success(Request $request, $sessionId = null){
        try {
            $cId = $request->cust_id;
            $kyxId = $request->kyx_id;

            Stripe::setApiKey(config('services.stripe.secret_key'));
            $sessionId = $request->session_id;
            $trans_data = DB::table('stripe_trans_history')->select('id','send_req_data')->where('session_id',$sessionId)->first();
            if(@$trans_data){
                $tran_arr = [
                    'kyx_id' => $kyxId,
                    'user_id' => $cId,
                    'stripe_trans_id' => $trans_data->id,
                    'trans_for' => $trans_data->send_req_data,
                    'trans_status' => 1,
                    'trans_at' => Carbon::now()->format('Y-m-d H:i:s'),
                ];
                $transaction = DB::table('transactions_history')->insert($tran_arr);
                $sendData = json_decode($trans_data->send_req_data, true);
                if(isset($sendData['user_count'])){
                    $extra_user = DB::table('customers')->where('id',$cId)->update(['extra_user'=>$sendData['user_count']]);
                }
            }

            $customer = null;

            try {
                $session = Session::retrieve($sessionId);
                if(!$session){
                   throw new NotFoundHttpException();
                }
                $customer = Session::retrieve($session->id);
                $tran_str_arr = [
                    'response' => $customer,
                    'updated_at' => Carbon::now()->format('Y-m-d H:i:s'),
                ];
                $query = DB::table('stripe_trans_history')->where('session_id',$sessionId)->update($tran_str_arr);

            } catch (\Throwable $th) {
                throw new NotFoundHttpException();
            }
            $response = [
                'status_code' => 200,
                'status' => 'success',
                'message' => 'Stripe Tranasction Done.',
                'response' => 'success'
            ];
            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json(['status' => 500, 'message' => 'Error completing transaction.'], 500);
        }
    }

    public function cancel(){
        try {
            $response = [
                'status_code' => 200,
                'status' => 'success',
                'message' => 'Stripe Tranasction Pending.',
                'response' => 'cancel'
            ];
            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json(['status' => 500, 'message' => 'Error processing cancellation.'], 500);
        }
    }

    public function customePlanMail(Request $request){
        try {
            $cId = $request->kyx_id;

            $getUser = DB::table('kyx_master')->select('id','email','first_name')->where('id',$cId)->where('activation_status',1)->where('soft_delete',0)->first();
            if($getUser){
                Mail::to($getUser->email)->send(new \App\Mail\customePlanMail($getUser->email,$getUser->first_name));
                $response = [
                    'status_code' => 200,
                    'status' => 'success',
                    'message' => 'Your Custome Plan Request Send successfully',
                ];
                return response()->json($response);
            }else{
                $response = [
                    'status_code' => 201,
                    'status' => 'error',
                    'message' => 'Something Went to Wrong, Mail not Send.',
                ];
                return response()->json($response);
            }
        } catch (\Exception $e) {
            return response()->json(['status' => 500, 'message' => 'Error sending custom plan email.'], 500);
        }
    }

    public function servicePackage(Request $request){
        try {
            $getPackage = DB::table('packages')->select('id','package_type','package_name','amount','duration')->where('status',1)->where('package_name',$request->package_plan)->first();
            $cId = $request->kyx_id;

            Stripe::setApiKey(config('services.stripe.secret_key'));
            $package_plan = $getPackage->package_name;
            $payment_val = $getPackage->amount * 100;

            $session = $this->createStripeSession($package_plan, $payment_val);
            $stripe_arr = [
                'send_req_data' => json_encode($request->all()),
                'session_id' => $session->id,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ];

            $successUrl = route('success', $session->id, false);

            $stripe_trans = DB::table('stripe_trans_history')->insert($stripe_arr);
            return response()->json([
                'status_code' => 200,
                'stripePaymentURL' => $session->url,
                'session_id' => $session->id,
                'success_url' => $successUrl,
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 500, 'message' => 'Error processing service package.'], 500);
        }
    }

    // public function billService(Request $request){
    //     try {
    //         $billPay = $request->package_plan;
    //         $getPackage = DB::table('packages')->select('id','package_name')->where('status',1)->where('package_name',$billPay)->first();
    //         $cId = $request->kyx_id;

    //         Stripe::setApiKey(config('services.stripe.secret_key'));
    //         $package_plan = $getPackage->package_name;
    //         $payment_val = $request->bill_amount * 100;

    //         $session = $this->createStripeSession($package_plan, $payment_val);

    //         $stripe_arr = [
    //             'send_req_data' => json_encode($request->all()),
    //             'session_id' => $session->id,
    //             'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
    //         ];

    //         $successUrl = route('success', $session->id, false);

    //         $stripe_trans = DB::table('stripe_trans_history')->insert($stripe_arr);

    //         return response()->json([
    //             'status_code' => 200,
    //             'stripePaymentURL' => $session->url,
    //             'session_id' => $session->id,
    //             'success_url' => $successUrl,
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status_code' => 500,
    //             'message' => 'Error processing bill service.',
    //         ]);
    //     }
    // }

    private function createStripeSession($packagePlan, $paymentVal)
    {
        Stripe::setApiKey(config('services.stripe.secret_key'));

        return Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            "name" => $packagePlan,
                        ],
                        'unit_amount' => $paymentVal,
                    ],
                    'quantity' => 1,
                ],
            ],
            'mode' => 'payment',
            'success_url' => URL::to("/success")."/{CHECKOUT_SESSION_ID}",
            'cancel_url' => URL::to("/cancel"),
        ]);
    }
}
