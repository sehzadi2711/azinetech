<?php

namespace App\Http\Controllers\AdminController;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    // Helper function for uploading files
    private function uploadFile(Request $request, $fileKey, $directory)
    {
        if ($request->hasFile($fileKey)) {
            $file = $request->file($fileKey);
            $filename = time() . '.' . $file->getClientOriginalExtension();
            $file->move(storage_path("app/public/{$directory}/"), $filename);
            return $filename;
        }
        return null;
    }

    // Helper function for validating user input
    private function validateRequest(Request $request, $rules)
    {
        return Validator::make($request->all(), $rules);
    }

    // Fetch profile data
    public function index(Request $request)
    {
        $cId = $request->kyx_id;

        // if (!$cId) {
        //     return redirect()->back()->with('error', 'Missing required parameter: kyx_id');
        // }

        // Simulated static data (replace with DB queries as needed)
        $getData = (object)[
            "id" => 1,
            "username" => "shally",
            "email" => "punit.c@azine.in",
            "company_name" => "abc pvt. ltd.",
            "company_email" => "sha@mail.com",
            "company_phone" => "1122334455",
            "first_name" => "soham1",
            "last_name" => "dave1",
            "phone" => "1234567899",
            "profile_pic" => "1707222529.png",
            "favicon" => "1707222529.png",
            "website" => "https://www.etoro.com/",
            "user_profile" => "1707218460.png"
        ];

        return view('admin.users_manage.profile', compact('getData'));
    }

    // Update company profile
    public function companyUpdate(Request $request)
    {
        $userId = $request->cust_id;

        $validator = $this->validateRequest($request, [
            'company_name' => 'required',
            'company_email' => [
                'required',
                'email',
                Rule::unique('customers')->ignore($userId),
            ],
            'company_phone' => [
                'required',
                'integer',
                'min:18',
                Rule::unique('customers')->ignore($userId),
            ]
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        $updateData = $request->only(['company_name', 'website', 'company_email', 'company_phone']);

        // Handle file uploads
        $profilePic = $this->uploadFile($request, 'profile_pic', 'profile_pic');
        if ($profilePic) {
            $updateData['profile_pic'] = $profilePic;
        }

        $favicon = $this->uploadFile($request, 'favicon', 'favicon');
        if ($favicon) {
            $updateData['favicon'] = $favicon;
        }

        // Uncomment and update the query when you're working with a real database
        // $update = DB::table('customers')->where('id', $userId)->update($updateData);

        $querySuccess = true;  // Placeholder for real DB query status

        if (!$querySuccess) {
            return redirect()->back()->with('error', 'Something went wrong. Please try again later.');
        }

        return redirect()->route('admin.profile.index')->with('success', 'Company profile updated successfully.');
    }

    // Update user profile
    public function userUpdate(Request $request)
    {
        $userId = $request->kyx_id;

        $validator = $this->validateRequest($request, [
            'first_name' => 'required',
            'last_name' => 'required',
            'email' => [
                'required',
                'email',
                Rule::unique('kyx_master')->ignore($userId),
            ],
            'phone' => [
                'required',
                'integer',
                'min:18',
                Rule::unique('kyx_master')->ignore($userId),
            ]
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        $updateData = $request->only(['first_name', 'last_name', 'email', 'phone']);

        // Handle file upload
        $userProfile = $this->uploadFile($request, 'user_profile', 'user_profile');
        if ($userProfile) {
            $updateData['user_profile'] = $userProfile;
        }

        // Uncomment and update the query when you're working with a real database
        // $update = DB::table('kyx_master')->where('id', $userId)->update($updateData);

        $querySuccess = true;  // Placeholder for real DB query status

        if (!$querySuccess) {
            return redirect()->back()->with('error', 'Something went wrong. Please try again later.');
        }

        return redirect()->route('admin.profile.index')->with('success', 'User profile updated successfully.');
    }

    // Change password
    public function changePwd(Request $request)
    {
        $cId = $request->kyx_id;

        $validator = $this->validateRequest($request, [
            'current_password' => 'required',
            'new_password' => 'required|min:6',
            'confirm_password' => 'required|min:6|same:new_password',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        // Fetch current user data
        $getData = DB::table('kyx_master')->select('id', 'password')->where('id', $cId)->first();
        if (!$getData) {
            return redirect()->back()->with('error', 'User not found.');
        }

        // Check if the current password is correct
        if (!Hash::check($request->current_password, $getData->password)) {
            return redirect()->back()->with('error', 'Your current password is incorrect.');
        }

        // Hash and update the new password
        $hashedPassword = Hash::make($request->new_password);

        // Uncomment and update the query when you're working with a real database
        // $update = DB::table('kyx_master')->where('id', $cId)->update(['password' => $hashedPassword]);

        $querySuccess = true;  // Placeholder for real DB query status

        if (!$querySuccess) {
            return redirect()->back()->with('error', 'Something went wrong. Please try again later.');
        }

        return redirect()->route('admin.profile.index')->with('success', 'Your password has been updated successfully.');
    }
}
