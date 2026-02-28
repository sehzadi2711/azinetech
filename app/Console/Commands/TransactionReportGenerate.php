<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Helpers\transReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionReportGenerate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'transaction-report-generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This is used for a generate a pending transaction reports';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $penRpts = DB::table('report_history')->select('id', 'c_id', 'report_id', 'request', DB::raw('(select `profile_pic` from `customers` where `customers`.`id` = `report_history`.`c_id`) as profile_pic'))->where('report_status', '0')->get();
        foreach ($penRpts as  $penRpt) {
            $request = json_decode($penRpt->request);
            if ($request->report_by == 'date_range') {
                $data = transReport::dateRange($request);
            } elseif ($request->report_by == 'requ_id') {
                $data = transReport::requestID($request);
            } else {
                $data = transReport::transID($request);
            }

            PDF::setOptions(['isHtml5ParserEnabled' => true, 'isPhpEnabled' => true]);
            $pdf = Pdf::loadView('reactPDF/transactionPDF', $data);

            if (count(array_filter($data, fn($log) => !empty($log))) > 0) {
                $filePath = storage_path('app/public/report/all-service/' . $penRpt->report_id . '.pdf');
                $directory = storage_path('app/public/report/all-service');
                if (!file_exists($directory)) {
                    mkdir($directory, 0777, true);
                }
                $pdf->save($filePath);
                DB::table('report_history')
                    ->where('id', $penRpt->id)
                    ->update([
                        'report_status' => 1,
                        'file_name' => $penRpt->report_id . '.pdf',
                    ]);
                echo "Success fully Generate Reports " . $penRpt->report_id . "\n";
            } else {
                DB::table('report_history')
                    ->where('id', $penRpt->id)
                    ->update([
                        'report_status' => 2,
                    ]);
                echo "Failed & Not found any records " . $penRpt->report_id . "\n";
            }
        }
    }
}
