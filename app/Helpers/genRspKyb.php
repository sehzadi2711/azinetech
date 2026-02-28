<?php
namespace App\Helpers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;
use App\Classes\peAdd;

use Carbon\Carbon;

class genRspKyb
{
  public static function companySearch($source){
    if($source == 1 || $source == "waterfall"){
      $response = [
        [
          "company_name"=> "CLCNAME1",
          "reg_number"=> "234567",
          "current_status"=> "Active",
          "branch"=> "Yes",
          "address"=>"CLADDRESS",
          "country"=> "CLCOUNTRY"
        ],
        [
          "company_name"=> "CLCNAME2",
          "reg_number"=> "123456",
          "current_status"=> "Inactive",
          "branch"=> "No",
          "address"=>"CLADDRESS",
          "country"=> "CLCOUNTRY"
        ]
      ];
    }elseif($source == 2){
      $response = [
        [
          "company_name"=> "CLCNAME1",
          "reg_number"=> "234567",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY"
        ],
        [
          "company_name"=> "CLCNAME2",
          "reg_number"=> "123456",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY"
        ],
        [
          "company_name"=> "CLCNAME3",
          "reg_number"=> "34567890",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY"
        ],
        [
          "company_name"=> "CLCNAME4",
          "reg_number"=> "99999919",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY"
        ],
        [
          "company_name"=> "CLCNAME5",
          "reg_number"=> "12346789",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY"
        ],
        [
          "company_name"=> "CLCNAME6",
          "reg_number"=> "123456890",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY"
        ]
      ];
    }elseif($source == 3){
      $response = [
        [
          "company_name"=> "CLCNAME1",
          "reg_number"=> "NULL",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY",
          "state"=> "CLSTATE"
        ],
        [
          "company_name"=> "CLCNAME2",
          "reg_number"=> "NULL",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY",
          "state"=> "CLSTATE"
        ],
        [
          "company_name"=> "CLCNAME3",
          "reg_number"=> "NULL",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY",
          "state"=> "CLSTATE"
        ],
        [
          "company_name"=> "CLCNAME4",
          "reg_number"=> "NULL",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY",
          "state"=> "CLSTATE"
        ],
        [
          "company_name"=> "CLCNAME5",
          "reg_number"=> "NULL",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY",
          "state"=> "CLSTATE"
        ],
        [
          "company_name"=> "CLCNAME6",
          "reg_number"=> "NULL",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLADDRESS",
          "country"=> "CLCOUNTRY",
          "state"=> "CLSTATE"
        ]
      ];
    }elseif($source == 4){
      $response = [
        [
          "company_name"=> "CLCNAME1",
          "reg_number"=> "30000000001",
          "current_status"=> "Active",
          "branch"=> "NULL",
          "address"=> "CLFULLADDRESS",
          "country"=> "CLCOUNTRY",
          "state"=> "NULL"
        ],
        [
          "company_name"=> "CLCNAME2",
          "reg_number"=> "30000000002",
          "current_status"=> "NULL",
          "branch"=> "no",
          "address"=> "CLFULLADDRESS",
          "country"=> "CLCOUNTRY",
          "state"=> "NULL"
        ],
        [
          "company_name"=> "CLCNAME3",
          "reg_number"=> "30000000003",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "CLFULLADDRESS",
          "country"=> "CLCOUNTRY",
          "state"=> "NULL"
        ]
      ];
    }elseif($source == 5){
      $response =  [
        [
          "company_name"=> "CLCNAME1",
          "gst_number"=> "01AAAAT0123B1Z1",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "NULL",
          "state"=> "CLSTATE",
          "country"=> "CLCOUNTRY"
        ],
        [
          "company_name"=> "CLCNAME2",
          "gst_number"=> "01AAAAT0124B1Z1",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "NULL",
          "state"=> "CLSTATE",
          "country"=> "CLCOUNTRY"
        ],
        [
          "company_name"=> "CLCNAME3",
          "gst_number"=> "01AAAAT0125B1Z1",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "address"=> "NULL",
          "state"=> "CLSTATE",
          "country"=> "CLCOUNTRY"
        ]
      ];
    }elseif($source == 6){
      $response =  [
        [
          "company_name"=> "CLCNAME1",
          "current_status"=> "NULL",
          "address"=> "CLADDRESS",
          "city"=> "CLCITY",
          "state"=> "CLSTATE",
          "country"=> "PH"
        ]
      ];
    }
    return $response;
  }
  public static function companyDetail($source){
    if($source == 1 || $source == "waterfall"){
      $response = [
        "company_name"=> "CLCNAME2",
        "reg_number"=> "123456",
        "incorporation_date"=> "1900-01-01",
        "dissolution_date"=> "2000-01-01",
        "type"=> "Limited Liability Partnerships",
        "current_status"=> "Inactive",
        "branch"=> "No",
        "parent_company_info"=> "NULL",
        "primary_company_info"=> "NULL",
        "ubo_info"=> "NULL",
        "ucc_info"=> "NULL",
        "complete_address"=> "CLFULLADDRESS",
        "address_details"=> [
            "address"=> "CLADDRESS",
            "city"=> "CLCITY",
            "state"=> "CLSTATE",
            "zip"=> "9999"
        ],
        "officers"=> [],
        "filings"=> [
            "last_filing_date"=> "YYYY-MM-DD",
            "filing_type"=> [
                "filing_type_code"=> "CLFILINGTYPECODE",
                "filing_type_description"=> "CLFILINGTYPEDESCRIPTION"
            ]
        ]
      ];
    }elseif($source == 2){
      $response = [
          "company_name"=> "CLCNAME1",
          "reg_number"=> "234567",
          "incorporation_date"=> "NULL",
          "dissolution_date"=> "NULL",
          "type"=> "NULL",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "parent_company_info"=> "NULL",
          "primary_company_info"=> "NULL",
          "ubo_info"=> "NULL",
          "ucc_info"=> "NULL",
          "complete_address"=> "NULL",
          "address_details"=> [
              "address"=> "CLADDRESS",
              "city"=> "NULL",
              "state"=> "CLSTATE",
              "zip"=> "NULL"
          ],
          "officers"=> [],
          "filings"=> []
      ];
    }elseif($source == 3){
      $response =  [
          "company_name"=> "CLCNAME1",
          "reg_number"=> "NULL",
          "incorporation_date"=> "1900-01-01",
          "dissolution_date"=> "NULL",
          "type"=> "CLTYPE",
          "current_status"=> "NULL",
          "branch"=> "NULL",
          "parent_company_info"=> "NULL",
          "primary_company_info"=> "NULL",
          "ubo_info"=> "NULL",
          "ucc_info"=> "NULL",
          "complete_address"=> "CLFULLADDRESS",
          "address_details"=> [
              "address"=> "CLADDRESS",
              "city"=> "CLCITY",
              "state"=> "CLSTATE",
              "zip"=> "9999"
          ],
          "officers"=> [
              [
                  "name"=> "CLNAME1",
                  "position"=> "CLPOSITION"
              ],
              [
                  "name"=> "CLNAME2",
                  "position"=> "CLPOSITION"
              ]
          ],
          "filings"=> []
      ];
    }elseif($source == 4){
      $response = [
        "company_name"=> "CLCNAME1",
        "dissolution_date"=> "NULL",
        "branch"=> "NULL",       
        "current_status"=> "Active",
        "parent_company_info"=> "NULL",
        "primary_company_info"=> "NULL",
        "ubo_info"=> "NULL",
        "ucc_info"=> "NULL",
        "complete_address"=> "CLFULLADDRESS",
        "address_details"=> [
            "address"=> "CLADDRESS",
            "city"=> "CLCITY",
            "state"=> "CLSTATE",
            "zip"=> "9999"
        ],
        "reg_number"=> "30000000001",
        "incorporation_date"=> "1900-01-01",
        "type"=> "CLTYPE",
        "officers"=> [
            [
                "id"=> "20000000001",
                "name"=> "CLNAME1",
                "position"=> "CLPOSITION"
            ],
            [
                "id"=> "20000000002",
                "name"=> "CLNAME2",
                "position"=> "CLPOSITION"
            ]
        ],
        "filings"=> []
      ];
    }elseif($source == 5){
      $response =  [
          "company_name"=> "CLCNAME1",
          "dissolution_date"=> "NULL",
          "branch"=> "NULL",
          "current_status"=> "NULL",
          "parent_company_info"=> "NULL",
          "primary_company_info"=> "NULL",
          "ubo_info"=> "NULL",
          "ucc_info"=> "NULL",
          "complete_address"=> "CLFULLADDRESS",
          "address_details"=> [
              "address"=> "CLADDRESS",
              "city"=> "CLCITY",
              "postal_code"=> "9999",
              "state"=> "CLSTATE"
          ],
          "gst_number"=> "01AAAAT0123B1Z1",
          "incorporation_date"=> "1900-01-01",
          "type"=> "CLTYPE",
          "filings"=> [
              "last_filing_date"=> "YYYY-MM-DD",
              "filing_type"=> [
                  "filing_type_code"=> "CLFILINGTYPECODE",
                  "filing_type_description"=> "CLFILINGTYPEDESCRIPTION"
              ]
          ]
      ];
    }
    // source 7 company details set temparary response same as source 5
    elseif($source == 7){
      $response =  [
        "company_name"=> "BARCELONA ESPORTIVO CAPELA LTDA",
        "dissolution_date"=> "NULL",
        "branch"=> "NULL",
        "current_status"=> "NULL",
        "parent_company_info"=> "NULL",
        "primary_company_info"=> "NULL",
        "ubo_info"=> "NULL",
        "ucc_info"=> "NULL",
        "complete_address"=> "CLFULLADDRESS",
        "address_details"=> [
            "address"=> "CLADDRESS",
            "city"=> "CLCITY",
            "postal_code"=> "9999",
            "state"=> "CLSTATE"
        ],
        "gst_number"=> "01AAAAT0123B1Z1",
        "incorporation_date"=> "1900-01-01",
        "type"=> "CLTYPE",
        "filings"=> [
            "last_filing_date"=> "YYYY-MM-DD",
            "filing_type"=> [
                "filing_type_code"=> "CLFILINGTYPECODE",
                "filing_type_description"=> "CLFILINGTYPEDESCRIPTION"
            ]
        ]
      ];
    }
    return $response;
  }
  public static function officerSeach($source){
    if($source == 1 || $source == "waterfall"){
      $response =  [
        [
            "name"=> "CLNAME1",
            "position"=> "NULL",
            "officer_id"=> "000001",
            "actd_company"=> "CLCNAME1",
            "actd_regnumber"=> "234567",
            "country"=> "CLCOUNTRY"
        ],
        [
            "name"=> "CLNAME2",
            "position"=> "CLPOSITION",
            "officer_id"=> "000002",
            "actd_company"=> "CLCNAME2",
            "actd_regnumber"=> "123456",
            "country"=> "CLCOUNTRY"
        ]
      ];
    }elseif($source == 3){
      $response =  [
        [
          "name"=> "CLNAME3",
          "position"=> "CLPOSITION",
          "officer_id"=> "000341",
          "actd_company"=> "CLCNAME3",
          "actd_regnumber"=> "34567890",
          "country"=> "CLCOUNTRY"
        ]
      ];
    }elseif($source == 4){
      $response =  [
        [
          "name"=> "CLNAME4",
          "position"=> "CLPOSITION",
          "officer_id"=> "20000000001",
          "actd_company"=> "CLCNAME4",
          "actd_regnumber"=> "30000000001",
          "country"=> "CLCOUNTRY"
        ]
      ];
    }
    return $response;
  }
}
?>
