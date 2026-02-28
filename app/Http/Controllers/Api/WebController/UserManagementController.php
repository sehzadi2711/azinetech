<?php

namespace App\Http\Controllers\Api\WebController;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Carbon\Carbon;

class UserManagementController extends Controller {

    public function userData(Request $request){
        $cId = $request->kyx_id;
        $userData = DB::table('kyx_master')
            ->select('id','kyx_id','username','email','phone','first_name','last_name',
                DB::raw("CASE WHEN user_type = '1' THEN 'Admin User' ELSE 'Sub User' END AS userType"),
                    'user_type','activation_status','soft_delete','create_at')
            ->where([
                ['activation_status', 1],
                ['soft_delete', 0],
                ['id', '!=', $request->kyx_id]
            ])
            ->orderByDesc('id')
            ->get();

        // for create user button code
        $customerUserLimit = DB::table('customers')
            ->where('id',$request->cust_id)
            ->value('user_limit');

        $subUserCount = DB::table('kyx_master')
            ->where([
                ['activation_status', 1],
                ['soft_delete', 0],
                ['kyx_id', $request->cust_id]
            ])
            ->count();
        $subUserLimitReached = $subUserCount >= $customerUserLimit;
        
        return response()->json([
            'status' => 200,
            'response' => [
                'userData' => $userData,
                'sub_user' => $subUserLimitReached,
            ]
        ]);
    } 
    public function createUser(Request $request,$id = null){
        if (!$id) {
            return response()->json([
                'status' => 201,
                'message' => 'Something went wrong'
            ], 400);
        }
        $user = DB::table('kyx_master')
            ->select(['id', 'kyx_id', 'username', 'password', 'email', 'first_name', 'last_name', 'phone', 'activation_status', 'user_type'])
            ->where('id', $id)
            ->first();
        return response()->json([
            'status' => 200,
            'response' => $user
        ]);
    }
    public function insertUser(Request $request){
        
        $cId = $request->cust_id;
        $userId = $request->id;

        $rules = [
            'first_name' => 'required|min:4|max:25',
            'last_name' => 'required|min:4|max:25',
            'email' => ['required','email',Rule::unique('kyx_master')->where('activation_status', 1)->ignore($userId)],
            'phone' => ['required','numeric','digits_between:10,15',Rule::unique('kyx_master')->where('activation_status', 1)->ignore($userId)]
        ];
        $messages = [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Email is not Valid.',
            'email.unique' => 'Email is already Exist.',
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'Phone number is already Exist.',
            'phone.digits_between' => 'Phone number must be between 10 and 15 digits.',
        ];
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'status_code' => 201,
                'message' => $validator->errors()->first()
            ]);
        }

        $insertUser = [
            'kyx_id' => $request->cust_id,
            'email' => $request->email,
            'phone' => $request->phone,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'user_type' => $request->user_type,
            'activation_status' => 1,
            'soft_delete' => 0
        ];

        try{
            if($userId){
                $insertUser['updated_at'] = Carbon::now()->format('Y-m-d H:i:s');
                $query = DB::table('kyx_master')->where('id',$userId)->update($insertUser);
                return response()->json([
                    'status' => 'success',
                    'status_code' => 200,
                    'message' => "User Updated Successfully",
                    'response' => $insertUser,
                ]);
            }else{
                $insertUser['username'] = Str::limit($request->first_name, 4, '') . Str::random(3) . 'Usr';
                $password = Str::limit($request->first_name, 3, '') . Str::random(8);
                $insertUser['password'] = bcrypt($password);
                $insertUser['create_at'] = Carbon::now()->format('Y-m-d H:i:s');
                $query = DB::table('kyx_master')->insert($insertUser);

                \Mail::to($request->email)->send(new \App\Mail\authenticateMail($insertUser['username'],$password,$request->first_name,$request->last_name));
                return response()->json([
                    'status' => 'success',
                    'status_code' => 200,
                    'message' => "User Created Successfully, Authentication details sent to email.",
                    'response' => $insertUser
                ]);
            }
        }catch(\Exception $e){
            return response()->json([
                'status' => 'error',
                'status_code' => 201,
                'message' => "Failed to process user request."
            ]);
        }
    }
    public function deleteUser(Request $request, $id){
        try {
            $updated = DB::table('kyx_master')
                ->where('id', $id)
                ->update([
                    'activation_status' => 0,
                    'soft_delete' => 1,
                    'deleted_at' =>  Carbon::now()->format('Y-m-d H:i:s')
                ]);

            return response()->json([
                'status_code' => $updated ? 200 : 201,
                'status' => $updated ? 'success' : 'error',
                'message' => $updated ? 'User deleted successfully' : 'User not found'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status_code' => 201,
                'status' => 'error',
                'message' => 'Failed to delete user'
            ]);
        }
    }
}
