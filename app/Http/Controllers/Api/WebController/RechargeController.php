<?php

namespace App\Http\Controllers\Api\WebController;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RechargeController extends Controller {

    public function index(Request $request){
        
        $duration = $request->duration;
        $env_type = $request->env_type;
        $hits_count = 0;
        if($duration == 'last30days'){
            $today = Carbon::now();
            $current_date = Carbon::now()->format('Y-m-d H:i:s');
            $thirtyDaysAgo = $today->subDays(30)->format('Y-m-d 00:00:00');
            $hits_count = $this->getHitsCountBetweenDates($thirtyDaysAgo, $current_date, $env_type);
        }else if($duration == 'thismonth'){
            $current_date = Carbon::now()->format('Y-m-d H:i:s');
            $firstDayOfMonth = Carbon::now()->firstOfMonth()->format('Y-m-d H:i:s');
            $hits_count = $this->getHitsCountBetweenDates($firstDayOfMonth, $current_date, $env_type);
        }
        return response()->json([
            'status' => 200,
            'response' => $hits_count
        ]);
    } 
    private function getHitsCountBetweenDates($startDate, $endDate, $env_type = '')
    {
        $table_name = ($env_type == 'Production' ? 'kyx_logs_production' : 'kyx_logs_sandbox');
        return DB::table($table_name)
            ->whereBetween('request_at', [$startDate, $endDate])
            ->count();
    }
    
}