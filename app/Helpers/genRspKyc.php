<?php
namespace App\Helpers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;
use App\Classes\peAdd;

use Carbon\Carbon;

class genRspKyc
{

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
   
  //using similar text compare basic logic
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
  //end

  public static function compMaritalStatus($req,$res){
     
    if(empty($req) || is_null($req)){
     return 'No Input';
    }

    if(empty($res) || is_null($res)){
     return 'No Data';
    }
    $validStatuses = ['m', 's', 'M', 'S', 'married', 'single', 'MARRIED', 'SINGLE'];
    if (in_array($req, $validStatuses)) {
      return 'Match'; 
    }else{
     return 'No Match';
   }
 }
  
  //using similar text custom compare logic
  public function strComp3($req,$res){
     
     if(empty($req) || is_null($req)){
      return 'No Input';
     }

     if(empty($res) || is_null($res)){
      return 'No Data';
     }

    return $this->similarText2($req,$res);

     return 'No Match';
  }
  //end

  //using similar text compare basic logic 60%
  public function strComp6($req,$res){

    if(empty($req) || is_null($req)){
      return 'No Input';
    }

    if(empty($res) || is_null($res)){
      return 'No Data';
    }

    return $this->similarText6($req,$res);
    exit;
  }
  //end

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

  //for check aadhaar card phone no.
  public function compAadhaarPhone($req,$res){

    if(empty($req) || is_null($req)){
      return 'No Input';
    }
        
    if(empty($res) || is_null($res)){
      return 'No Data';
    }

    $req = substr($req,-3);
    $res = substr($res,-3);

    if($req == $res){
     return 'Match';
    }
    return 'No Match';
  }
  //end
  
    //when got fullname in response that time
    public function compFname($reqFName,$reqFullName,$respName){

            $reqFName = trim(strtolower($reqFName));
            $respName = trim(strtolower($respName));
            $respNameArr = explode(' ',$respName);

        if (empty($respName)){
            return 'No Data';
        }

        if($respName == trim(strtolower($reqFullName))){
            return 'Match';
        }

        if((strtolower(trim(@$respNameArr[0])) == $reqFName) || (strtolower(trim(@$respNameArr[1])) == $reqFName)){
        return 'Match';
        }else if((soundex(strtolower(trim(@$respNameArr[0]))) == soundex(@$reqFName)) || (soundex(strtolower(trim(@$respNameArr[1]))) == soundex(@$reqFName))){
            return 'Partial Match';
        }
    

        if (strpos($respName,$reqFName) !== false) {
        return 'Partial Match';
        }
            return 'No Match';
        }
        //end
        
        //when got fullname in response that time
        public function compLname($reqLName,$reqFullName,$respName){

            $reqLName = trim(strtolower($reqLName));
            $respName = trim(strtolower($respName));
            $respNameArr = explode(' ',$respName);
        
        if (empty($respName)){
            return 'No Data';
        }

        if($respName == trim(strtolower($reqFullName))){
                return 'Match';
        }

        if((strtolower(trim($respNameArr[0])) == $reqLName) || (strtolower(trim($respNameArr[count($respNameArr)-1])) == $reqLName)){
            
            return 'Match'; 

        }else if((soundex(strtolower(trim($respNameArr[0]))) == soundex($reqLName)) || (strtolower(trim($respNameArr[count($respNameArr)-1])) == $reqLName)){

            return 'Partial Match';
        }

        if (strpos($respName,$reqLName) !== false) {
                return 'Partial Match';
        }

        return 'No Match';
        }


    //when got fullname in response that time
    public function compMname($reqMName,$resMName,$resFName){
    
        $reqMName = trim(strtolower($reqMName));
        $resMNameArr = explode(' ',trim(strtolower($resMName)));
        $resFNameArr = explode(' ',trim(strtolower($resFName)));

        if (empty($reqMName)){
            return 'No Input';
        }    
            
        if ((empty($resMName)) && (empty($resFname)) && (empty($resFName))){
            return 'No Data';
        }

        
        if(!empty($resMName)){
            if (strpos($reqMName,$resMNameArr[0]) !== false) {
                return 'Match';
            }
        } 

        if(!empty($resFName)){
            foreach($resFNameArr as $val){
                if (strpos($reqMName,$val) !== false) {
                return 'Match';
                }
            }
        }
        return 'No Match';
    }
    //end
 
    public static function compDob($req,$res){
        
        $req = trim($req);
        $res = trim($res);

      if(empty($req) || is_null($req)){
        return 'No Input';
      }
          
      if(empty($res) || is_null($res)){
        return 'No Data';
      }
        
      if ($req == $res){
        return 'Match';
      }
        return 'No Match';
    }
     
    //For matach driving response zipcode 
    public function compZip($req,$permZipRes,$tempZipRes){ 
      
      if(empty($req) || is_null($req)){
        return 'No Input';
      }
                
      if (empty($permZipRes) && empty($tempZipRes)){       
        return 'No Data'; 
      }
        
      if (($req == $permZipRes) ||($req == $tempZipRes)){
        return 'Match';
      }
       return 'No Match';
    }
    //end

  //For compare city of driving license response
  public function compCity($req,$res){
        
        $req = trim(strtolower($req));
        $res = trim(strtolower($res));
      
      if(empty($req) || is_null($req)){
        return 'No Input';
      }
                
      if(empty($res) || is_null($res)){
        return 'No Data';
      }
      return $this->similarText1($req,str_ireplace('RTO','',$res));
    }
  //end   

  //For compare
  public static function compAgeAadhaar($req,$res){
    
    $req = trim($req);
    $res = trim($res);

    if(empty($req) || is_null($req)){
      return 'No Input';
    }
                
    if(empty($res) || is_null($res)){
      return 'No Data';
    }   
    
    $curAge = \Carbon\Carbon::parse($req)->age;

     $ageRange = explode('-',$res);

      if ($ageRange[0] <= $curAge && $curAge <= $ageRange[1]){
        return 'Match';
      }else{
        return 'No Match';
      }
  }
  //end

  //For string compare in percentage result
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
  //end

  //For string compare in percentage result
  public function similarText2($req,$res){
      
      $req = trim(strtolower($req));
      $res = trim(strtolower($res));

     $p = (((max(strlen($req),strlen($res))) - (levenshtein($req,$res))) / (max(strlen($req),strlen($res))))*100;

     if ($p >= 85){
        return 'Match';
     }elseif ($p >= 49 and $p <= 84){
        return 'Partial Match';
     }else{
        return 'No Match';
     }
     return 'No Match';
  }
  //end

  public function betweenVal($req,$res){

    if(empty($req) || is_null($req)){
        return 'No Input';
    }
            
    if(empty($res) || is_null($res)){
        return 'No Data';
    }

    $resp1 = explode('-',$res);

    if((trim($resp1[0]) <= $req) && (trim($resp1[1]) >= $req)){
        return 'Match';
    }else{
        return 'No Match';
    }
    
  }

  public function addressHK($reqAdd,$resAdd1,$resAdd2){

    similar_text(trim(strtolower($reqAdd)),trim(strtolower($resAdd1)),$result1);

    similar_text(trim(strtolower($reqAdd)),trim(strtolower($resAdd2)),$result2);
 
    if($result1 > $result2){
      $p = $result1;
    }else{
      $p = $result2;
    }

    if ($p >= 85){
        return 'Match';
     }elseif ($p >= 49 and $p <= 84){
        return 'Partial Match';
     }else{
        return 'No Match';
     }
     return 'No Match';
  }

  //request fn mn ln match in response full name 
  public function nameMatch($req,$res){
    
     if(empty($req) || is_null($req)){
      return 'No Input';
     }

     if(empty($res) || is_null($res)){
      return 'No Data';
     }

    $req = strtoupper(trim(preg_replace('/\s+/',' ',$req)));
    $res = strtoupper(trim(preg_replace('/\s+/',' ',$res)));

    if(strpos($res,$req) !== false){
      return 'Match';
    }else{
      return 'No Match';
    }
  }
  //end

  public function usStComp($req,$res)
  {
      
      if(empty($req) || is_null($req)){
        return 'No Input';
      }
        
      if(empty($res) || is_null($res)){
        return 'No Data';
      }
    
      $req = trim(strtolower($req));
      $res = trim(strtolower($res));

      if((strlen($req) == 2) && (strlen($res) == 2)){
          return $this->strComp1($req,$res);
      }else if((strlen($req) > 2) && (strlen($res) > 2)){
          return $this->strComp1($req,$res);
      }else if((strlen($req) > 2) && (strlen($res) == 2)){
           $stAbb = array_search(strtoupper($res),self::statesAbbreviation['US']);

           return $this->similarText1($req,$stAbb);
      }
  }

  //it's for first_name initial match
  public function firstImatch($req,$res){
     
    if(empty($req) || is_null($req)){
      return 'No Input';
    }

    if(empty($res) || is_null($res)){
      return 'No Data';
    }
    
    $result1 = $this->similarText1($req,$res);
     
    if($result1 == 'No Match'){
        if(strtolower(substr(trim($req),0,1)) == strtolower(substr(trim($res),0,1))){
          return 'Partial Match';
        }else{
          return 'No Match';
        }
    }else{
        return $result1;
    }
  }
  //end
  
  
  public function marstaCom($req,$res){

    if(empty($req) || is_null($req)){
      return 'No Input';
    }

    if(empty($res) || is_null($res)){
      return 'No Data';
    }
	
     $req = trim(strtolower($req));
     $res = trim(strtolower($res));
     
     if(($req == $res) || (($req == 'married') && ($res == 'm'))){
       return 'Match'; 
     }

    if(($req == $res) || (($req == 'single') && ($res == 's'))){
      return 'Match'; 
     }
     return 'No Match';
  }
  
  public static function phoneUsCom($req,$res){
	  
	  if(empty($req) || is_null($req)){
      return 'No Input';
    }

    if(empty($res) || is_null($res)){
      return 'No Data';
    }
	
     $req = preg_replace('/[^0-9]/s','',trim($req));
     $res = preg_replace('/[^0-9]/s','',trim($res));
	  
	 return self::strComp1($req,$res);
  } 
  
   public function statCompare($req,$res){
      
        if(empty($req) || is_null($req)){
          return 'No Input';
        }
      
        if(empty($res) || is_null($res)){
          return 'No Data';
        }
      
        $req = trim(strtoupper(str_ireplace(self::accentEncode,self::accentDecode,$req)));
        $res = trim(strtoupper(str_ireplace(self::accentEncode,self::accentDecode,$res)));

        $countryCode = Request::get('country_code');

        if((strlen($req) == 2) && (strlen($res) == 2)){
            return $this->strComp1($req,$res);
        }else if((strlen($req) > 2) && (strlen($res) > 2)){
            return $this->strComp1($req,$res);
        }else if((strlen($req) > 2) && (strlen($res) == 2)){
            $stAbb = array_search(strtoupper($req),self::statesAbbreviation[$countryCode]);
            return $this->similarText1($stAbb,$res);
        }
   }

  //For string compare in percentage result
  public function similarText6($req,$res){

    similar_text(trim(strtolower($req)),trim(strtolower($res)), $p);

      if ($p >= 60){
        return 'Match';
      }elseif ($p >= 40 and $p <= 59){
        return 'Partial Match';
      }else{
        return 'No Match';
      }
      return 'No Match';
  }
  //end

  public function strComp7($req,$res){
     
    if(empty($req) || is_null($req)){
      return 'No Input';
    }

    if(empty($res) || is_null($res)){
     return 'No Data';
    }

    if(strtolower($req) == strtolower($res)){
      return 'Match';
    }else{
      return 'No Match';
    }
  }

  //for use15 match zip
  public function zipPmatch($req,$res){

        $resp = $this->strComp1($req,$res);

        if($resp == 'No Match'){
          $req1 = substr($req, 0, 5);
          $res1 = substr($res, 0, 5);

          if($req1 == $res1){
            //return 'Partial Match';
            return 'Match';
          }else{
            return 'No Match';
          }
        }else{
          return $resp;
        }
  }

  public function matchLogic9($requ,$resp,$key){
    if(empty($requ) || is_null($requ)){return 'No Input';}

    if(empty($resp) || is_null($resp)){return 'No Data';}

    $requ = trim(strtolower(str_ireplace(self::accentEncode,self::accentDecode,$requ)));
    
    $requArr = explode(' ',$requ);
    $respArr = explode(' ',$resp);

    $tempArr = array();
    
    if(Str::of(trim(strtolower($resp)))->contains($requArr)){
      return 'Match';
    }
    
    foreach ($respArr as $resPart) {
      $tempMatch = $this->similarText1($requ,$resPart);
      $tempArr[] = $tempMatch;
      if($tempMatch == 'Match'){
        return 'Match';
      }
    }
    
    // if($key == 'middle_name'){
    //   dd($requ,$resp,$tempArr);
    // }

    if(in_array("Partial Match", $tempArr)){return "Partial Match";}

    if($key == 'first_name'){        
      if(substr($requArr[0],0,1) == substr($respArr[0],0,1)){
        return 'Partial Match';      
      }
    }
    return 'No Match';
  }

}
?>
