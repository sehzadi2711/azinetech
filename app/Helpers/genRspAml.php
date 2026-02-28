<?php
namespace App\Helpers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;
use App\Classes\peAdd;

use Carbon\Carbon;

class genRspAml
{
  public static function strComp2($req,$res){

    if(empty($req) || is_null($req)){
     return 'No Input';
    }

    if(empty($res) || is_null($res)){
     return 'No Data';
    }

   return self::similarText1($req,$res);
   exit;
 }
 public static function similarText1($req,$res){
    similar_text(trim(strtolower($req)),trim(strtolower($res)), $p);

    if ($p >= 85){
        return 'Match';
    }elseif ($p >= 49 and $p <= 84){
        return 'Partial Match';
    }else{
        return 'No Match';
    }
    return 'No Match';
  }
  public static function compGender($req,$res){

    if(empty($req) || is_null($req)){
      return 'No Input';
    }
        
    if(empty($res) || is_null($res)){
      return 'No Data';
    }
     
     $req = trim(strtolower($req));
     $res = trim(strtolower($res));
     
     if(($req == $res) || (($req == 'm') && ($res == 'male')) || (($req == 'male') && ($res == 'm'))){
       return 'Match'; 
     }

    if(($req == $res) || (($req == 'f') && ($res == 'female')) || (($req == 'female') && ($res == 'f'))){
      return 'Match'; 
     }
     return 'No Match'; 
  }
  public static function strComp1($req,$res){
     
    if(empty($req) || is_null($req)){
     return 'No Input';
    }

    if(empty($res) || is_null($res)){
     return 'No Data';
    }

   if($req == $res){
     return 'Match';
   }else{
     return 'No Match';
   }
 }
 
}
?>
