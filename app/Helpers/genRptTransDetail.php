<?php
namespace App\Helpers;
use Illuminate\Support\Facades\Session;

use PDF;
use File;
use genRptKyc;
use genRptAml;

class genRptTransDetail{

    static function generate($request_id,$trans,$logoFl = '',$serviceReport){
        try {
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
                            .page-no-tbl {margin-top:5px;page-break-after:always;}
                            .page-no-tbl td {width:100%; text-align:right;border:none;}
                            .trans-title{color:#002244;background: #e1ebf3 !important;}

                            .content-1{
                                background-color:#e5eef5;
                                border: 1px solid #e5eef5;margin-bottom:15px;
                            }
                            .content-1 h6, .content-1 h3 {display:inline-block; vertical-align:middle;}    
                            .content-1 h6 {margin:15px 10px 0; float: right;}
                            .content-1 h6 img {max-width:32px; vertical-align: middle;}
                            .content-1 h6 span{font-size:0.85rem; vertical-align: middle;}
                            .idmkyc {font-family: Arial, Helvetica, sans-serif; color: #0a4c8a;font-size: 18px;                   padding:0 18px;}
                            h3 {color:#0a4c8a;}                
                            h3 span{color:#0a4c8a;}
                            .text-success-label {padding:3px 7px 0;background: #dbf9db;color: #1cc88a !important;border-left: 3px solid #1cc88a;margin: 0px 0 15px;font-size:1em;width:175px;vertical-align:middle;display:inline-block;text-align: left;}
                            .text-danger-label {padding:3px 7px 0;background: #f3dfdf;border-left: 3px solid #e74a3b;margin: 0px 0 15px;color: #e74a3b !important;font-size:1em;width:175px; text-align: left;}
                            .text-warning-label {padding:3px 7px 0;background: #FFFFE0;border-left: 3px solid #f6c23e;margin: 0px 0 15px;color: #f6c23e !important;font-size:1em;width:175px; text-align: left;}
                            .text-success-label img, .text-danger-label img, .text-warning-label img {max-width:32px; vertical-align: middle;margin-top:3px;}
                            .text-success-label span, .text-danger-label span, .text-warning-label span {vertical-align: middle;}
                            .sep-brdr {border-bottom: 2px dashed #D3D3D3; margin: 15px;}
                            .trans-detail-tbl{width:100%; padding:0 12px;}
                            .trans-detail-tbl td {line-height:1.4; width:33.3333%;}
                            .trans-detail-tbl td:last-child {text-align: right;}
                            .trans-tbl th, .trans-tbl td {padding:5px;}
                            .tbl-err{width:100%;text-align:center;font-size:1em;}
                            .text-success{color:#1cc88a;}
                            .text-warning{color:#f6c23e;}
                            .text-danger{color:#e74a3b;}
                            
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
                                $html .= '<td class="text-left"><strong>Request ID :</strong> '.$request_id.'</td>';
                                $html .= '</tr>';
                                $html .= '</table>';
                                $html .= '</td>';
                                $html .= '</tr>';   
                                $html .= '</table>
                        </header>';
                        $html .= '<footer><p>Powered by IDMERIT</p></footer>';
                        $html .= '<main style="min-height:525px;page-break-before:avoid;margin-top:1.5%; padding: 0 11px;">';
                        if($serviceReport == "idm_kyc"){
                            $html .= genRptKyc::kyc($trans);
                        }else if($serviceReport == "idm_aml"){
                            $html .= genRptAml::aml($trans);
                        }
                        $html .= '</main>';
                    $html .='</body>';
                $html .='</html>';

            $pdf = PDF::loadHTML($html,'UTF-8')->setPaper('a4','landscape');
            
            $output = $pdf->output();

            // header('Content-Type: application/pdf');
            // echo $pdf->stream();
            // exit;
            $rptFlNm = time().'.pdf';        
                    
            $filePath = base_path().'/storage/app/public/report/detail/'.$rptFlNm;

            File::put($filePath,$output);

            return $rptFlNm;

        }catch(\Exception $e){
            dd($e->getMessage());
            return false;
        }    
    }
    
}
 
?>