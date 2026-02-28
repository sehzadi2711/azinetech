<?php
namespace App\Helpers;
use Illuminate\Support\Facades\Session;

use PDF;
use File;

class genRptKyc{

    static function generate($getData,$transId,$logoFl = ''){
        try{
            $logoFl = pathinfo($logoFl, PATHINFO_FILENAME).'.txt';

            $idmLogo = File::get(base_path().'/storage/app/public/b64_profile_pic/'.$logoFl);
    
            $html = '<!DOCTYPE html>
                <html>
                    <head>
                        <meta charset="UTF-8">
                        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
          
                        <style>
                            @page {margin: 0cm 0cm;} 
                            @font-face {
                                font-family: "Elegance";
                                font-weight: normal;
                                font-style: normal;
                                font-variant: normal;
                                src: url("http://eclecticgeek.com/dompdf/fonts/Elegance.ttf") format("truetype");
                            } 
                            body {margin-top:3.80cm; margin-left:20px; margin-right:20px; margin-bottom:1cm; font-family: Elegance, sans-serif;}
                            header {position:fixed;top: 10px; left:15px; right:15px; color:#000; padding:1%;}
                            footer {position: fixed; bottom:20px; left: 20px; right: 20px; background-color:#fff; color:#000;font-size:16px;text-align:justify;border-top:1px solid #064c94; border-bottom:1px solid #064c94;}
                            footer p {text-align:center;}
                
                            .page-index{margin-top:1%;margin-bottom:1%;}
                            .page-index td:first-child{border-top:1px solid #000;border-bottom:1px solid #000;line-height:25px;}
                            .page-index td{width:100%;}
    
                            table{font-size:14px; font-family:arial;}
                            .title{font-weight:500;width:19%;text-align:right;}
                            .head-sec1{width:100%;border-top:1px solid #064c94;}
                            .head-sec2{background-color:#D3D3D3;color:#000;margin-top:0.30cm;width:100%;border-top:1px solid #A9A9A9;border-bottom:1px solid #A9A9A9;padding:1%;}
                            .head-sec2 tr{line-height:15px;}
                            .param-row-width{min-width:7%;max-width:7%;text-align:center;}
                            .text-left{text-align:left;}
                            .text-right{text-align:right;}            
                            .trans-tbl{width:98.5%;margin:0 auto;border:1px solid #d3d3d3;}
                            .trans-tbl th, .trans-tbl td{border:1px solid #d3d3d3;}
                            .page-no{text-align:right;}
                            .page-no-tbl {margin-top:55px;}
                            .page-no-tbl td {width:100%; text-align:right;border:none;}
                            .trans-title{color:#002244;background: #e1ebf3 !important;}
                
                        </style>
                    </head>
                    <body>
                        <header>
                            <div style="background:#3f5870;">
                                <img src="'.$idmLogo.'" alt="idmerit-logo" style="max-width:90px;"/>
                            </div>    
                            <div class="head-sec1">  
                            </div>
                            <table class="head-sec2">';
                                $html .= '<tr class="">';
                                $html .= '<td colspan="2">';
                                $html .= '<table cellspacing="0" cellpadding="0" width="100%" border="0">';
                                $html .= '<tr>';                  
                                $html .= '<td class="text-left"><strong>Report Date:</strong> '.date('Y-m-d').'</td>';
                                $html .= '<td class="text-right"><strong>Report Id:</strong> '.$transId.'</td>';            
                                $html .= '</tr>';
                                $html .= '</table>';
                                $html .= '</td>';
                                $html .= '</tr>';   
                                $html .= '</table>
                        </header>';

                        $html .= '<footer><p>Powered by IDMERIT</p></footer>';
                        $html .= '<main style="min-height:525px;page-break-before:avoid;margin-top:1.5%;">';
                        $html .= genRptKyc::gridView($getData);
                        $html .= '</main>';
                    $html .='</body>';
                $html .='</html>';
            dd($html);
            // $dompdf = PDF::loadHTML($html,'UTF-8')->setPaper('a4','landscape');
            
            // $output = $dompdf->output();

            // $filePath = base_path().'/storage/app/public/report/trans/'.$transId.'.pdf';
            
            // File::put($filePath,$output);
    
            return true;

        }catch(\Exception $e){
            return false;
        }
    }

    static function gridView($getData){
        $html = '';
        
        $totPages = ceil(count($getData)/5);
        $pageNo = 1;
        
        $newPage = 0;

        // foreach ($getData as $key => $row) {
            $record = $getData+1;

            $res = $record % 5;
            
            if(($newPage == 0) || ($totPages == 1)){
                $html .= '<table class="table trans-tbl" cellspacing="0" cellpadding="0" border="0">';
            }else{
                $html .= '<table class="table trans-tbl" cellspacing="0" cellpadding="0" border="0" style="page-break-before: always;margin-top:18px;">';
                $newPage = 0;
            }
        
            $html .= '<thead>';
            $html .= '<tr>';

            $html .= '<th class="param-row-width trans-title">#</th>';
            $html .= '<th class="param-row-width trans-title">Transaction id</th>';
            $html .= '<th class="param-row-width trans-title">Request id</th>';
            $html .= '<th class="param-row-width trans-title">Request at</th>';
            $html .= '<th class="param-row-width trans-title">Source</th>';
            $html .= '</tr>';
            $html .= '</thead>';
            
            $html .= '<tbody>';
                $html .= '<tr>';

                $html .= '<td class="param-row-width">'.$record.'</td>';
                $html .= '<td class="param-row-width">'.$getData->trans_id.'</td>';
                $html .= '<td class="param-row-width">'.substr($getData->request_id,0,60).'</td>';
                $html .= '<td class="param-row-width">'.$getData->request_at.'</td>';
                $html .= '<td class="param-row-width">'.$getData->cs.'</td>';
                
                $html .= '</tr>';
            $html .= '</tbody>';
        $html .='</table>';
        dd($html);
        $html .= '<table class="table trans-tbl" cellspacing="0" cellpadding="0" border="1" style="margin:0px auto 23px;border-top:0px;">';
           
            $paramArr = $getData;

            unset($paramArr->trans_id);
            unset($paramArr->request_id);
            unset($paramArr->request_at);
            unset($paramArr->cs);
            
            $count = collect($paramArr)->filter()->count();

            if($count == 0){
                
                    $html .= '<tr>';
                    $html .= '<td style="text-align:center;border-top:0px;">Error</td>';
                    $html .= '</tr>';
                
            }else{
                $html .= '<thead>';
                $html .= '<tr>';
                
                foreach ($paramArr as $key => $val) {

                    if(@$val){
                        $html .= '<th class="param-row-width trans-title" style="border-top:0px;">'.$key.'</th>';
                    }            
                }

                $html .= '</tr>';
                $html .= '</thead>';

                $html .= '<tbody>';
                $html .= '<tr>';
                    foreach ($paramArr as $key1 => $val1) {
                        if(@$val1){
                            $html .= '<td class="param-row-width">'.str_replace('"','',$val1).'</td>';
                        }   
                    }
                $html .= '</tr>';
                $html .= '</tbody>';
            }
            $html .='</table>';
            
            if($res == 0 && $totPages != 1){
                $html .= '<table cellspacing="0" cellpadding="0" width="100%" border="0" class="page-no-tbl">';
                $html .= '<tr>';
                $html .= '<td><strong>Page No.</strong> '.$pageNo.' of '.$totPages.'</td>';
                $html .= '</tr>';
                $html .= '</table>';
                
                    $pageNo++;
                    $newPage = 1;
            }

            if(((count($getData) == $record) && ($totPages == 1)) || (($pageNo == $totPages) && ($totPages > 1))){
                $html .= '<table cellspacing="0" cellpadding="0" width="100%" border="0" class="page-no-tbl">';
                $html .= '<tr>';
                $html .= '<td><strong>Page No.</strong> '.$pageNo.' of '.$totPages.'</td>';
                $html .= '</tr>';
                $html .= '</table>';
            }
        // }

        return $html;
    }
}
 
?>