<?php

namespace App\Http\Controllers\AdminController;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use App\Models\User; // Add this import

class UserController extends Controller
{

    public function index(Request $request)
    {
        try {
            // Initialize the query using the User model
            $query = User::query()
                ->with('roles', 'services');

            // Handle search filter if provided
            if ($request->has('search') && $request->search['value'] != '') {
                $search = $request->search['value'];
                $query->where(function ($q) use ($search) {
                    $q->where('kyx_master.username', 'like', '%' . $search . '%')
                        ->orWhere('kyx_master.email', 'like', '%' . $search . '%')
                        ->orWhere('css.service_name', 'like', '%' . $search . '%');
                });
            }

            $users = $query->get();
            return view('admin.users_manage.index', ['users' => $users]);
        } catch (\Exception $e) {
            // Log the error for debugging
            dd($e->getMessage());
            return redirect()->back()->withErrors(['error' => 'An error occurred while fetching user data.']);
        }
    }

    public function createUser(Request $request, $ID = null)
    {
        try {
            $srcCc = DB::table('mastersheet')
                ->select('cs', 'status')
                ->where('status', 'active')
                ->orderBy('cs', 'asc')
                ->groupBy('cs', 'status')
                ->get()
                ->toArray();

            $roles = Role::all();

            if ($ID) {
                $user = DB::table('kyx_master as km')
                    ->select('css.id', 'km.id as kyx_id', 'km.username', 'km.password', 'km.email', 'km.phone', 'km.first_name', 'km.last_name', 'km.activation_status', 'css.expire_at', 'css.website', 'css.company_name', 'css.company_email', 'css.billing_type', 'css.environment', 'css.balance', 'css.contract_start', 'css.contract_end', 'css.service', 'css.user_limit', 'css.extra_user')
                    ->join('customers as css', 'css.id', '=', 'km.kyx_id')
                    ->where('css.id', $ID)
                    ->first();

                $selectedSources = $this->getSelectedSources($ID);
                $subServiceList = DB::table('cust_serv_subs')->where('kyx_cust_id', $ID)->pluck('service_name')->toArray();

                return view('admin.users_manage.create', compact('user', 'srcCc', 'subServiceList', 'selectedSources', 'roles'));
            }

            return view('admin.users_manage.create', compact('srcCc', 'roles'));
        } catch (\Exception $e) {
            dd($e->getMessage());
            return redirect()->back()->withErrors(['error' => 'An error occurred while fetching user data: ' . $e->getMessage()]);
        }
    }

    public function insertUser(Request $request)
    {
        $rules = [
            'first_name' => 'required|min:2|max:25',
            'last_name' => 'required|min:2|max:25',
            'email' => 'required|email|unique:kyx_master',
            'phone' => 'required|min:10|unique:kyx_master'
        ];

        $messages = [
            'first_name.required' => 'First Name is Required.',
            'last_name.required' => 'Last Name is Required.',
            'email.required' => 'Email is Required.',
            'email.email' => 'Email is Not Valid.',
            'email.unique' => 'Email is Already Exist.',
            'phone.required' => 'Phone No. is Required.',
            'phone.unique' => 'Phone No. is Already Exist.'
        ];

        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $create_password = Str::limit($request->first_name, 3) . Str::random(8);
        $username = $request->first_name . $request->last_name . 'Usr';

        $userData = [
            'activation_status' => $request->activation_status,
            'create_at' => Carbon::now(),
            'expire_at' => $request->expire_at,
            'company_email' => $request->company_email,
            'company_phone' => $request->phone,
            'company_name' => $request->company_name,
            'service' => json_encode($request->service),
            'user_limit' => $request->user_limit,
            'extra_user' => 2,
            'contract_start' => $request->contract_start,
            'contract_end' => $request->contract_end,
            'environment' => $request->environment == 'Production' ? 'Production' : 'Sandbox',
            'duration' => 'last30days',
            'billing_type' => $request->billing_type,
            'balance' => $request->balance,
            'website' => $request->website,
        ];

        DB::beginTransaction();

        try {
            $insertUser = DB::table('customers')->insertGetId($userData);

            $user = User::create([
                'kyx_id' => $insertUser,
                'username' => $username,
                'password' => bcrypt($create_password),
                'email' => $request->email,
                'phone' => $request->phone,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'activation_status' => $request->activation_status,
                'soft_delete' => 0,
                'create_at' => Carbon::now(),
            ]);

            $user->assignRole($request->role ?? 'Customer');

            if (isset($request->service) && !empty($request->service)) {
                foreach ($request->service as $srv) {
                    $serviceSubScirbe = DB::table('cust_serv_subs')->insertGetId([
                        'kyx_cust_id' => $insertUser,
                        'service_name' => $srv,
                        'username' => $username,
                        'activation_status' => 1,
                        'created_at' => Carbon::now(),
                        'created_by' => Crypt::decryptString(Session::get("id"))
                    ]);

                    $srv = strtolower($srv);
                    if (in_array($srv, ['kyc', 'kyb', 'verify'])) {
                        if (isset($request->{$srv}) && !empty($request->{$srv})) {
                            foreach ($request->{$srv} as $item) {
                                DB::table('subscribe_source')->insertGetId([
                                    'kyx_cust_id' => $insertUser,
                                    'cust_serv_id' => $serviceSubScirbe,
                                    'source_index' => 1,
                                    'username' => $username,
                                    'service' => $srv,
                                    'subscribe_status' => 1,
                                    'cs' => $item,
                                    'subscribe_for' => 0,
                                    'subscribe_by' => Crypt::decryptString(Session::get("id"))
                                ]);
                            }
                        }
                    }
                }
            }

            DB::commit();

            return redirect()->route('admin.users.index')->with('success', 'User Created Successfully.');
        } catch (\Exception $e) {
            DB::rollback();
            return Redirect::route('admin.users.create')->with('error', 'Error creating user.');
        }
    }

    public function updateUser(Request $request)
    {
        $userId = $request->id;

        // Validate the input
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|min:2|max:25',
            'last_name' => 'required|min:2|max:25',
        ], [
            'first_name.required' => 'First Name is Required.',
            'last_name.required' => 'Last Name is Required.',
            'email.required' => 'Email is Required.',
            'email.email' => 'Email is Not Valid.',
            'email.unique' => 'Email is Already Exist.',
            'phone.required' => 'Phone No. is Required.',
            'phone.unique' => 'Phone No. is Already Exist.'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Retrieve the user data from 'customers' table
        $user = DB::table('customers')->where('id', $userId)->first();
        if (!$user) {
            return redirect()->route('admin.users.index')->with('error', 'User not found.');
        }

        $username = $request->first_name . $request->last_name . 'Usr';

        // Prepare the data for the user update
        $userData = [
            'activation_status' => $request->activation_status,
            'expire_at' => $request->expire_at,
            'company_email' => $request->company_email,
            'company_phone' => $request->phone,
            'company_name' => $request->company_name,
            'service' => json_encode($request->service),
            'user_limit' => $request->user_limit,
            'extra_user' => $request->extra_user,
            'contract_start' => $request->contract_start,
            'contract_end' => $request->contract_end,
            'environment' => $request->environment == 'Production' ? 'Production' : 'Sandbox',
            'duration' => 'last30days',
            'billing_type' => $request->billing_type,
            'balance' => $request->balance,
            'website' => $request->website,
        ];

        DB::beginTransaction();
        try {
            // Update the 'customers' table
            DB::table('customers')->where('id', $userId)->update($userData);

            // Retrieve the User model instance using the 'kyx_id'
            $user = User::where('kyx_id', $userId)->first(); // Use `first()` to get the actual model instance
            if (!$user) {
                return redirect()->route('admin.users.index')->with('error', 'User not found.');
            }

            // Update user details in the User model
            $user->update([
                'username' => $username,
                'email' => $request->email,
                'phone' => $request->phone,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'activation_status' => $request->activation_status,
                'updated_at' => Carbon::now(),
            ]);

            $user->syncRoles($request->role);

            if ($request->has('service') && !empty($request->service)) {
                $existingServices = DB::table('cust_serv_subs')->where('kyx_cust_id', $userId)->pluck('service_name');
                $servicesToRemove = $existingServices->diff($request->service);

                if ($servicesToRemove->isNotEmpty()) {
                    DB::table('cust_serv_subs')->whereIn('service_name', $servicesToRemove)->where('kyx_cust_id', $userId)->delete();
                    DB::table('subscribe_source')->whereIn('service', $servicesToRemove)->where('kyx_cust_id', $userId)->delete();
                }

                foreach ($request->service as $srv) {
                    $existingService = DB::table('cust_serv_subs')->where('kyx_cust_id', $userId)->where('service_name', $srv)->first();

                    if ($existingService) {
                        DB::table('cust_serv_subs')->where('id', $existingService->id)->update([
                            'updated_at' => Carbon::now(),
                            'activation_status' => 1,
                        ]);
                    } else {
                        $serviceSubScirbe = DB::table('cust_serv_subs')->insertGetId([
                            'kyx_cust_id' => $userId,
                            'service_name' => $srv,
                            'username' => $username,
                            'activation_status' => 1,
                            'created_at' => Carbon::now(),
                            'created_by' => Crypt::decryptString(Session::get("id"))
                        ]);
                    }

                    $this->handleSubscribeSource($userId, $srv, $existingService ? $existingService->id : $serviceSubScirbe, $request);
                }
            }

            DB::commit();
            return redirect()->route('admin.users.index')->with('success', 'User Updated Successfully.');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', 'Error updating user: ' . $e->getMessage());
        }
    }

    private function handleSubscribeSource($userId, $serviceName, $serviceSubId, $request)
    {
        $serviceTypes = ['kyc', 'kyb', 'verify'];

        foreach ($serviceTypes as $serviceType) {
            if (strtolower($serviceName) == strtolower($serviceType)) {
                $serviceData = $request->$serviceType ?? [];

                $existingSubscribeSources = DB::table('subscribe_source')
                    ->where('kyx_cust_id', $userId)
                    ->where('cust_serv_id', $serviceSubId)
                    ->where('service', $serviceType)
                    ->pluck('cs');

                $sourcesToRemove = $existingSubscribeSources->diff($serviceData);

                if ($sourcesToRemove->isNotEmpty()) {
                    DB::table('subscribe_source')->whereIn('cs', $sourcesToRemove)->where('kyx_cust_id', $userId)->delete();
                }

                foreach ($serviceData as $data) {
                    $existingSubscribeSource = DB::table('subscribe_source')
                        ->where('kyx_cust_id', $userId)
                        ->where('cust_serv_id', $serviceSubId)
                        ->where('service', $serviceType)
                        ->where('cs', $data)
                        ->first();

                    if ($existingSubscribeSource) {
                        DB::table('subscribe_source')->where('id', $existingSubscribeSource->id)->update([
                            'subscribe_status' => 1,
                            'updated_at' => Carbon::now(),
                        ]);
                    } else {
                        DB::table('subscribe_source')->insert([
                            'kyx_cust_id' => $userId,
                            'cust_serv_id' => $serviceSubId,
                            'source_index' => 1,
                            'username' => Str::random(10),
                            'service' => $serviceType,
                            'subscribe_status' => 1,
                            'cs' => $data,
                            'subscribe_for' => 0,
                            'subscribe_by' => Crypt::decryptString(Session::get("id")),
                        ]);
                    }
                }
            }
        }
    }

    private function getSelectedSources($dataId)
    {
        return DB::table('cust_serv_subs as csb')
            ->select('csb.service_name', 'ss.cs')
            ->leftJoin('subscribe_source as ss', 'csb.id', '=', 'ss.cust_serv_id')
            ->where('csb.kyx_cust_id', $dataId)
            ->groupBy('csb.service_name', 'ss.cs')
            ->get()
            ->reduce(function ($result, $item) {
                if (!empty($item->cs)) {
                    $result[$item->service_name][] = $item->cs;
                } else {
                    $result[$item->service_name] = [];
                }
                return $result;
            }, []);
    }
}
