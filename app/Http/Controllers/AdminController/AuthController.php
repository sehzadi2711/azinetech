<?php

namespace App\Http\Controllers\AdminController;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Mail\adminForgotPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;

class AuthController extends Controller
{
    public function index()
    {
        if (Session::has('username')) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.auth.login');
    }

    // Handle admin login
    public function action(Request $request)
    {
        // Validate incoming data
        $validated = $request->validate([
            'login_with' => 'required|string',
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // Log login attempt
        $loginId = $this->logLoginAttempt($validated);

        // Attempt to authenticate the user
        $response = $this->attemptLogin($validated);

        // Update login log
        $this->updateLoginLog($loginId, $response);

        // Check for login errors
        if ($response['error']) {
            return redirect()->back()->with('error', $response['msg']);
        }

        // Get the user using the updated method (using Eloquent)
        $user = $this->getUser($validated['username']);

        if (!$user) {
            return redirect()->back()->with('error', 'Account is not configured.');
        }

        // Log the user in
        Auth::login($user);

        $this->setSession($user, $validated['login_with']);

        // Redirect to the dashboard with a success message
        return redirect()->route('admin.dashboard')->with('success', "Welcome to IDMkyx, {$validated['username']}");
    }

    // Attempt to authenticate user
    private function attemptLogin(array $credentials)
    {
        $response = ['error' => true, 'status' => 2];

        try {
            // Get the user using Eloquent
            $user = User::where('username', $credentials['username'])
                ->orWhere('email', $credentials['username'])
                ->with('roles', 'services')  // Eager load relationships
                ->first();

            // If user not found or other conditions
            if (!$user) {
                $response['msg'] = 'Invalid Username';
            } elseif ($user->activation_status != 1) {
                $response['msg'] = 'Account not active.';
            } elseif (Carbon::now()->gt(Carbon::parse($user->expire_at))) {
                $response['msg'] = 'Account expired.';
            } elseif (Hash::check($credentials['password'], $user->password)) {
                $response = ['error' => false, 'msg' => 'success', 'status' => 1];
            } else {
                $response['msg'] = 'Invalid Password.';
            }
        } catch (\Exception $e) {
            Log::error('Admin login error: ' . $e->getMessage());
            $response['msg'] = 'Something went wrong.';
        }

        return $response;
    }

    // Log login attempt in the database
    private function logLoginAttempt(array $data)
    {
        return DB::table('customer_login_logs')->insertGetId([
            'service' => $data['login_with'],
            'username' => $data['username'],
            'password' => $data['password'],
            'status' => 0,
        ]);
    }

    // Update login log with response data
    private function updateLoginLog($loginId, $response)
    {
        DB::table('customer_login_logs')->where('id', $loginId)->update([
            'response' => json_encode($response),
            'login_at' => now(),
        ]);
    }

    // Get user by username or email (using Eloquent to ensure Authenticatable instance)
    private function getUser($username)
    {
        return User::where('username', $username)
            ->orWhere('email', $username)
            ->with('roles', 'services')  // Eager load roles and services relationships
            ->first();
    }

    // Set session variables for authenticated user
    private function setSession($user, $service)
    {
        Session::put([
            'id' => Crypt::encryptString($user->id),
            'custId' => Crypt::encryptString($user->cust_id),
            'duration' => $user->duration,
            'username' => $user->username,
            'service' => $service,
            'pro_pic' => $user->profile_pic,
            'favicon' => $user->favicon,
            'billing_type' => $user->billing_type,
            'environment' => $user->environment,
        ]);
    }

    // Logout admin and clear session
    public function logoutAdmin()
    {
        $loginId = Session::get('loginId');
        Session::flush();

        if ($loginId) {
            DB::table('customer_login_logs')->where('id', $loginId)->update(['logout_at' => now()]);
        }

        return redirect()->route('admin.login')->with('info', 'You have successfully logged out.');
    }

    // Display forget password view
    public function forgetPassword()
    {
        return view('admin.auth.forget_password');
    }

    // Reset admin password and send email
    public function ResetPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $user = DB::table('kyx_master')
            ->where('email', trim($request->email))
            ->where('activation_status', 1)
            ->where('soft_delete', 0)
            ->first();
        if (!$user) {
            return redirect()->back()->with('error', 'Invalid Email or Account is not Active.');
        }

        $newPassword = $this->generateRandomPassword();
        $hashedPassword = Hash::make($newPassword);

        DB::table('kyx_master')->where('id', $user->id)->update(['password' => $hashedPassword]);
        Mail::to($user->email)->send(new adminForgotPassword($user->email, $newPassword, $user->first_name));

        return redirect()->route('admin.login')->with('success', 'Your account password has been reset. Check your email for the new password.');
    }

    // Generate a random password for reset
    private function generateRandomPassword()
    {
        return Str::random(10);
    }
}
