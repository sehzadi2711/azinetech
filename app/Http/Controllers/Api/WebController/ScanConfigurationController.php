<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Helpers\serviceClasses;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

class ScanConfigurationController extends Controller {

    public function appConf(Request $request){
        // dd($request->all());
        $paramGenToken = [
            'grant_type' => "client_credentials",
            'scope' => "idmvalidate",
        ];
        $credentials = serviceClasses::serviceCreditial()['scan'];
        if($request->env_type === "Production"){
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
            $id = '2275859';
        }else{
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
            $id = '195442';
        }
        $gentokenReq = Http::asForm()->withHeaders([
            'Authorization' => $token['Authorization'],
            'Content-Type' => $token['Content-Type']
        ])->post($url . 'token', $paramGenToken); 

        $genToken = json_decode($gentokenReq->getBody()->getContents(),true);

        if($genToken){
            $token = $genToken['access_token'];
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json'
            ])->get($url.'application/'.$id);
        }
        $post = $response->json();
        // dd($post);

        if(@$post['status'] == 401){
            return response()->json([
                'status' => 401,
                'response' => $post
            ]);
        }
        return response()->json([
            'status' => 200,
            'response' => $post
        ]);
    } 
    public function regenerateKeys(Request $request){
        // dd($request->all());
        $paramGenToken = [
            'grant_type' => "client_credentials",
            'scope' => "idmvalidate",
        ];
        if($request->env_type === "Production"){
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
            $id = '2275859';
        }else{
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
            $id = '195442';
        }
        $gentokenReq = Http::asForm()->withHeaders([
            'Authorization' => $token['Authorization'],
            'Content-Type' => $token['Content-Type']
        ])->post($url . 'token', $paramGenToken); 

        $genToken = json_decode($gentokenReq->getBody()->getContents(),true);

        if($genToken){
            $token = $genToken['access_token'];
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json'
            ])->put($url.'application/regenerate/'.$id);
        }
        $post = $response->json();
        if(@$post['status'] == 401){
            return response()->json([
                'status' => 401,
                'response' => $post
            ]);
        }
        return response()->json([
            'status' => 200,
            'response' => $post
        ]);
    } 
    public function getConfVerify(Request $request){
        // dd($request->all());
        $paramGenToken = [
            'grant_type' => "client_credentials",
            'scope' => "idmvalidate",
        ];
        $credentials = serviceClasses::serviceCreditial()['scan'];

        if($request->env_type === "Production"){
            $url = $credentials['prod_url'];
            $token = $credentials['prod_token'];
        }else{
            $url = $credentials['sand_url'];
            $token = $credentials['sand_token'];
        }
        $gentokenReq = Http::asForm()->withHeaders([
            'Authorization' => $token['Authorization'],
            'Content-Type' => $token['Content-Type']
        ])->post($url . 'token', $paramGenToken); 

        $genToken = json_decode($gentokenReq->getBody()->getContents(),true);

        if($genToken){
            $token = $genToken['access_token'];
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json'
            ])->get($url.'tenant/configurations');
        }
        $post = $response->json();
        // dd($post);
        return response()->json([
            'status' => 200,
            'response' => $post
        ]);
    } 
}
