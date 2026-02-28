<?php

namespace App\Http\Controllers\Api\WebController;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{

    public function index(Request $request)
    {

        $cId = $request->kyx_id;
        if ($cId) {
            $getData = DB::table('kyx_master as km')
                ->leftJoin('customers as cs', 'cs.id', 'km.kyx_id')
                ->select('km.id', 'km.username', 'km.email', 'cs.company_name', 'cs.company_email', 'cs.company_phone', 'km.first_name', 'km.last_name', 'km.phone', 'cs.profile_pic', 'cs.favicon', 'cs.website', 'km.user_profile')
                ->where('km.id', $cId)->first();

            // static data
            // $getData = [
            //     "id" => 1,
            //     "username" => "shally",
            //     "email" => "punit.c@azine.in",
            //     "company_name" => "abc pvt. ltd.",
            //     "company_email" => "sha@mail.com",
            //     "company_phone" => "1122334455",
            //     "first_name" => "soham1",
            //     "last_name" => "dave1",
            //     "phone" => "1234567899",
            //     "profile_pic" => "1707222529.png",
            //     "favicon" => "1707222529.png",
            //     "website" => "https://www.etoro.com/",
            //     "user_profile" => "1707218460.png"
            // ];
            return response()->json([
                'status' => 200,
                'response' => $getData
            ]);
        }
    }

    public function companyUpdate(Request $request)
    {

        $userId = $request->cust_id; // 2
        $existingData = DB::table('customers')->where('id', $userId)->first();

        $validator = Validator::make($request->all(), [
            'company_name' => 'required',
            'company_email' => [
                'required',
                'email',
                Rule::unique('customers')->ignore($userId),
            ],
            'company_phone' => [
                'required',
                'regex:/^\d{10,15}$/',
                Rule::unique('customers')->ignore($userId),
            ]
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'status_code' => 201,
                'message' => $validator->errors()->first()
            ]);
        }
        $update = $request->only(['company_name', 'website', 'company_email', 'company_phone']);

        if ($request->file('profile_pic')) {
            $file = $request->file('profile_pic');

            $imgStr = "data:image/png;base64," . base64_encode(file_get_contents($file->path()));

            $fNm = time();

            $imgNm = $fNm . '.' . $file->getClientOriginalExtension();

            $file->move(storage_path('app/public/profile_pic/'), $imgNm);

            File::put(base_path() . '/storage/app/public/b64_profile_pic/' . $fNm . '.txt', $imgStr);

            $update['profile_pic'] = $imgNm;
        } else if (isset($request->profile_pic)) {
            $update['profile_pic'] = $request->profile_pic;
        }
        if ($request->file('favicon')) {

            $file = $request->file('favicon');

            $fNm = time() . '.' . $request->file('favicon')->getClientOriginalExtension();

            $file->move(storage_path('app/public/favicon/'), $fNm);

            $update['favicon'] = $fNm;
        } else if (isset($request->favicon)) {
            $update['favicon'] = $request->favicon;
        }
        if ($existingData && $existingData->company_name == $update['company_name'] && $existingData->website == $update['website'] && $existingData->company_email == $update['company_email'] && $existingData->company_phone == $update['company_phone'] && $existingData->profile_pic == $update['profile_pic'] && $existingData->favicon == $update['favicon']) {
            return response()->json([
                'status' => 'success',
                'status_code' => 200,
                'message' => "Company profile has been updated successfully.",
                'response' => $update
            ]);
        }

        $query = DB::table('customers')->where('id', $userId)->update($update);

        if (!$query) {
            return response()->json([
                'status' => 'error',
                'status_code' => 201,
                'message' => "Something Went to Wrong."
            ]);
        }
        return response()->json([
            'status' => 'success',
            'status_code' => 200,
            'message' => "Company profile has been updated successfully.",
            'response' => $update
        ]);
    }

    public function userUpdate(Request $request)
    {
        // dd($request->all());
        $userId = $request->kyx_id;
        $existingData = DB::table('kyx_master')->where('id', $userId)->first();

        $validator = Validator::make($request->all(), [
            'first_name' => 'required',
            'last_name' => 'required',
            'email' => [
                'required',
                'email',
                Rule::unique('kyx_master')->ignore($userId),
            ],
            'phone' => [
                'required',
                'regex:/^\d{10,15}$/',
                Rule::unique('kyx_master')->ignore($userId),
            ]
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'status_code' => 201,
                'message' => $validator->errors()->first()
            ]);
        }
        $update = $request->only(['first_name', 'last_name', 'email', 'phone']);

        if ($request->file('user_profile')) {

            $file = $request->file('user_profile');

            $imgStr = "data:image/png;base64," . base64_encode(file_get_contents($file->path()));

            $fNm = time();

            $imgNm = $fNm . '.' . $file->getClientOriginalExtension();

            $file->move(storage_path('app/public/profile_pic/'), $imgNm);

            File::put(base_path() . '/storage/app/public/b64_profile_pic/' . $fNm . '.txt', $imgStr);

            $update['user_profile'] = $imgNm;
        } else if (isset($request->user_profile)) {
            $update['user_profile'] = $request->user_profile;
        }
        if ($existingData && $existingData->first_name == $update['first_name'] && $existingData->last_name == $update['last_name'] && $existingData->email == $update['email'] && $existingData->phone == $update['phone'] && $existingData->user_profile == $update['user_profile']) {
            return response()->json([
                'status' => 'success',
                'status_code' => 200,
                'message' => "User profile has been updated successfully.",
                'response' => $update
            ]);
        }
        $query = DB::table('kyx_master')->where('id', $userId)->update($update);

        if (!$query) {
            return response()->json([
                'status' => 'error',
                'status_code' => 201,
                'message' => "Something Went to Wrong."
            ]);
        }
        return response()->json([
            'status' => 'success',
            'status_code' => 200,
            'message' => "User profile has been updated successfully.",
            'response' => $update
        ]);
    }

    public function changePwd(Request $request)
    {
        $cId = $request->kyx_id;

        try {
            $validator = Validator::make($request->all(), [
                'current_password' => 'required',
                'new_password' => 'required|min:6',
                'confirm_password' => 'required|min:6|same:new_password',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'status_code' => 201,
                    'message' => $validator->errors()->first()
                ]);
            }

            $getData = DB::table('kyx_master')->select('id', 'password')->where('id', $cId)->first();

            if (!$getData) {
                return response()->json([
                    'status' => 'error',
                    'status_code' => 201,
                    'message' => 'User not found.'
                ]);
            }

            if (!Hash::check($request->current_password, $getData->password)) {
                return response()->json([
                    'status' => 'error',
                    'status_code' => 201,
                    'message' => "Your existing password is not correct."
                ]);
            }

            $hashedPassword = Hash::make($request->new_password, ['rounds' => 12]);

            $updated = DB::table('kyx_master')->where('id', $cId)->update(['password' => $hashedPassword]);

            if (!$updated) {
                return response()->json([
                    'status' => 'error',
                    'status_code' => 201,
                    'message' => "Your password has been not updated."
                ]);
            }

            return response()->json([
                'status' => 'success',
                'status_code' => 200,
                'message' => "Your password has been updated successfully."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'status_code' => 500,
                'message' => 'An unexpected error occurred. Please try again later.',
                'error' => $e->getMessage()
            ]);
        }
    }
}
