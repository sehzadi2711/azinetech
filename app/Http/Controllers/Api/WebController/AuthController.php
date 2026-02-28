<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\CustomerLoginLog;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    use HasApiTokens;

    public function action(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login_with' => 'required|string|max:40',
            'username' => 'required|min:3|max:40',
            'password' => 'required|min:3|max:40'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'validation_errors' => $validator->messages(),
            ]);
        } else {
            $loginId = CustomerLoginLog::insertGetId([
                'service' => $request->login_with,
                'username' => $request->username,
                'password' => $request->password,
                'status' => '1'
            ]);
            $resp = ($request->login_with == 'kyc') ? $this->kyc($request) : $this->kyx($request);
            CustomerLoginLog::where('id', $loginId)->update([
                'response' => json_encode($resp)
            ]);
            if (@$resp['error']) {
                return response()->json([
                    'status' => 401,
                    'message' => $resp['msg']
                ]);
            } else {
                if ($request->login_with == 'kyx') {
                    $user = User::select('kyx_master.id as id', 'customers.id as cust_id', 'customers.duration', 'customers.profile_pic', 'customers.favicon', 'customers.billing_type', 'kyx_master.user_type', 'kyx_master.user_profile', 'kyx_master.username', 'kyx_master.first_name', 'kyx_master.email', 'customers.environment', 'kyx_master.theme', 'customers.expire_at', 'kyx_master.password')
                        ->with('roles')
                        ->leftJoin('customers', 'customers.id', '=', 'kyx_master.kyx_id')
                        ->where('kyx_master.username', $request->username)
                        ->orWhere('kyx_master.email', $request->username)
                        ->first();
                } else {
                    $getUser = DB::table('cust_serv_subs')
                        ->join('customers', 'cust_serv_subs.kyx_cust_id', 'customers.id')
                        ->select('customers.id', 'customers.duration', 'customers.profile_pic', 'customers.favicon', 'customers.billing_type', 'customers.environment')
                        ->where(['cust_serv_subs.username' => $resp['username'], 'cust_serv_subs.service' => $request->login_with])
                        ->first();
                }

                if (!$user || ! Hash::check($request->password, $user->password)) {
                    return response()->json([
                        'status' => 401,
                        'message' => 'Invalid Credentials'
                    ]);
                } else {
                    // Log the user in
                    Auth::login($user); // This is the line you wanted to add
                    $created_dt = Carbon::now();
                    $expired_dt = $user->expire_at . ' 23:59:59';
                    $token = $user->createToken($request->username)->plainTextToken;

                    DB::table('tokens')->insert([
                        'customer_id' => $user->id,
                        'user_id' => $user->cust_id,
                        'access_token' => $token,
                        'created_at' => $created_dt,
                        'expired_at' => $expired_dt
                    ]);
                    return response()->json([
                        'status' => 200,
                        'username' => $request->username,
                        'kyx_id' => $user->id,
                        'cust_id' => $user->cust_id,
                        'duration' => $user->duration,
                        'billing_type' => $user->billing_type,
                        'profile_pic' => $user->profile_pic,
                        'user_profile' => $user->user_profile,
                        'favicon' => $user->favicon,
                        'environment' => $user->environment,
                        'theme_change' => $user->theme,
                        'first_name' => $user->first_name,
                        'token' => $token,
                        'token_type' => "bearer",
                        'created_at' => $created_dt . ' (GMT)',
                        'expired_at' => $expired_dt . ' (GMT)',
                        'message' => "Logged In Successfully"
                    ]);
                }
            }
        }
    }

    public function kyx($request)
    {

        $resp = array();
        $error = true;
        $st = 2;

        //kyx login
        try {
            $getData = DB::table('kyx_master as km')
                ->select('km.email', 'km.password', 'km.activation_status', 'cs.expire_at')
                ->leftJoin('customers as cs', 'cs.id', 'km.kyx_id')
                ->where('km.username', $request->username)
                ->orWhere('km.email', $request->username)
                ->first();

            if (empty($getData)) {
                $resp['msg'] = 'Invalid Username';
            } elseif (@$getData->activation_status != 1) {
                $resp['msg'] = 'Account not active.';
            } elseif (Carbon::now()->format('Y-m-d') > @$getData->expire_at) {
                $resp['msg'] = 'Account expired.';
            } elseif (Hash::check($request->password, @$getData->password)) {
                $error = false;
                $resp['msg'] = 'success';
                $st = 1;
            } else {
                $resp['msg'] = 'Invalid Password.';
            }
        } catch (\Exception $e) {
            $resp['msg'] = 'Something went wrong.';
        }

        $resp['error'] = $error;
        $resp['status'] = $st;
        return $resp;
    }

    public function kyc($request)
    {
        $resp = array();
        $error = true;
        $st = 2;
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Basic ' . base64_encode($request->username . ':' . $request->password)
            ])->post(env('kycLgUrl'), [
                'callbackUrl' => 'www.idmerit.com',
                'clientName'  => 'rest_api_devportal',
                'owner'  =>  trim($request->username),
                'grantType'  => 'refresh_token',
                'saasApp'  => true
            ]);

            $resp1 = json_decode($response->getBody()->getContents());

            if (@$resp1->isSaasApplication) {
                $error = false;
                $resp['msg'] = 'success';
                $resp['username'] = $request->username . '@carbon.super';
                $st = 1;
            } else {
                $resp['msg'] = 'Invalid credential';
            }
        } catch (\Exception $e) {
            $resp['msg'] = 'Something went wrong.';
        }

        $resp['error'] = $error;
        $resp['status'] = $st;

        return $resp;
    }

    public function logout(Request $request)
    {

        $token = Str::replaceFirst('Bearer ', '', $request->server('HTTP_AUTHORIZATION'));
        if ($token) {
            $tokenDb = DB::table('tokens')->select('customer_id', 'user_id', 'expired_at', 'km.username', 'km.password')
                ->leftJoin('kyx_master as km', 'km.id', '=', 'user_id')
                ->where(['access_token' => $token])->first();
            $reqLogId = CustomerLoginLog::insertGetId([
                'username' => $tokenDb->username,
                'password' => $tokenDb->password,
                'status' => '0'
            ]);
        }
        CustomerLoginLog::where('id', $reqLogId)->update([
            'logout_at' => date('Y-m-d H:i:s.u')
        ]);
        auth()->user()->tokens()->delete();
        return response()->json([
            'status' => 200,
            'message' => 'Logout Successfully',
            'message1' => 'Thank you for using the IDMERIT service. You have successfully logged out. We hope to see you again soon!'
        ]);
    }

    public function resetPassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|min:3|max:40',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => $validator->errors()->first()
                ]);
            }

            $getUser = DB::table('kyx_master')
                ->select('id', 'email', 'first_name', 'user_otp')
                ->where([
                    ['email', trim($request->email)],
                    ['activation_status', 1],
                    ['soft_delete', 0]
                ])
                ->first();
            if($getUser){
                $userOtp = random_int(100000, 999999);
                $decryptedEmail = Crypt::encryptString($getUser->email);
                $token = Str::random(10);

                $resetLink = URL::to('/reset_password')."/".$decryptedEmail."/".$token;

                DB::table('kyx_master')->where('id',$getUser->id)->update([
                    'user_otp'=>$userOtp,
                    'user_password_link'=>$resetLink,
                    'link_updated_at'=> Carbon::now()->format('Y-m-d H:i:s'),
                ]);
                \Mail::to($getUser->email)->send(new \App\Mail\fortgetPwdMail($getUser->email,$resetLink,$getUser->first_name,$userOtp));

                return response()->json([
                    'status' => 200,
                    'message' => 'Your Reset password Link has been Sent Successfully, please check mail.',
                ]);
            }else{
                return response()->json([
                    'status' => 401,
                    'message' => 'Invalid Email Or Account is not Active.'
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Password reset failed: ' . $e->getMessage());
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while processing your request. Please try again later.'
            ]);
        }
    }

    public function verifyPassword(Request $request, $email)
    {
        $decryptedEmail = Crypt::decryptString($email);
        $getUser = DB::table('kyx_master')
            ->select('id', 'email', 'first_name', 'user_otp')
            ->where('email', $decryptedEmail)
            ->where('activation_status', 1)
            ->where('soft_delete', 0)
            ->first();

        if (!$getUser) {
            return response()->json([
                'status' => 401,
                'message' => 'Invalid Email Or Account is not Active.',
            ]);
        } else {
            $validator = Validator::make($request->all(), [
                'otp' => 'required|min:6|max:6',
                'new_password' => 'required|min:8|max:11',
                'confirm_password' => 'required|min:8|max:11|same:new_password',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 201,
                    'message' => $validator->errors()->first()
                ]);
            }
            if ($request->otp == $getUser->user_otp) {
                $new_password = $request->new_password;
                $hashed = bcrypt($new_password);
                DB::table('kyx_master')->where('id', $getUser->id)->update(['password' => $hashed,'user_password_link' => '']);
                return response()->json([
                    'status' => 200,
                    'message' => 'Your account password has been reset successfully',
                ]);
            } else {
                return response()->json([
                    'status' => 201,
                    'message' => 'Please Enter Valid Otp',
                ]);
            }
        }
    }

    public function decryptEmail(Request $request)
    {
        $email = $request->encryptedData;
        $decryptedEmail = Crypt::decryptString($email);
        $currentUrl =  $request->fullUrl;

        $getUser = DB::table('kyx_master')
            ->select('id', 'email', 'first_name', 'user_password_link', 'link_updated_at')
            ->where('email', $decryptedEmail)
            ->where('activation_status', 1)
            ->where('soft_delete', 0)
            ->first();

        if ($getUser && $decryptedEmail) {
            if (Carbon::parse($getUser->link_updated_at)->diffInHours(Carbon::now()) < 24 && $getUser->user_password_link == $currentUrl) {
                return response()->json([
                    'status' => 200,
                    'message' => 'Get reset password page',
                    'email' => $decryptedEmail
                ]);
            } else {
                return response()->json([
                    'status' => 201,
                    'message' => 'Link Expired!!!!',
                    'email' => $decryptedEmail

                ]);
            }
        }
    }

    public function createToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|min:3|max:40',
            'password' => 'required|min:3|max:40'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'validation_errors' => $validator->messages(),
            ]);
        }
        $resp = [];
        $username = "shally";
        $password = "Idmkyx@123";

        if ($request->username == $username && $request->password == $password) {
            $user = User::select('kyx_master.id as id', 'customers.id as cust_id', 'customers.duration', 'customers.profile_pic', 'customers.favicon', 'customers.billing_type', 'kyx_master.user_type', 'kyx_master.username', 'kyx_master.email', 'customers.environment', 'kyx_master.theme', 'customers.expire_at', 'kyx_master.password')->leftJoin('customers', 'customers.id', '=', 'kyx_master.kyx_id')->where('kyx_master.username', $request->username)->orWhere('kyx_master.email', $request->username)->first();
            $token = $user->createToken($request->username)->plainTextToken;
            $resp['status'] = 200;
            $resp['msg'] = 'success';
            $resp['access_token'] = $token;
        } else {
            $resp['status'] = 400;
            $resp['msg'] = 'Invalid Username';
        }
        return $resp;
    }
}
