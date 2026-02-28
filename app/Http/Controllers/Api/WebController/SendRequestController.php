<?php

namespace App\Http\Controllers\Api\WebController;

use Illuminate\Http\Request;
use App\Mail\SubscriptionMail;
use App\Helpers\serviceClasses;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;

class SendRequestController extends Controller
{

    public function index(Request $request)
    {
        $cId = $request->cust_id;
        $resp = [];

        try {
            $subService = DB::table('cust_serv_subs as cs')
                ->select('cs.kyx_cust_id', 'cs.service_name', 'cs.activation_status', 'sv.service_content', 'sv.service_route', 'sv.service_url', 'sv.service_icon')
                ->join('services as sv', 'sv.service_name', 'cs.service_name')
                ->where('cs.activation_status', 1)
                ->where('cs.kyx_cust_id', $cId)
                ->get()->toArray();


        $resp['service'] = $subService;
        $subServiceList = serviceClasses::subscribeService($cId);

        $disService = DB::table('services')
            ->select('service_name','service_content','service_route','service_url','service_icon','activation_status')
            ->where('activation_status',1)
            ->get()->toArray();

            $subServiceList = collect($subService)->pluck('service_name')->toArray();

            $resp['disableservices'] = DB::table('services')
                ->select('service_name', 'service_content', 'service_route', 'service_url', 'service_icon', 'activation_status')
                ->where('activation_status', 1)
                ->whereNotIn('service_name', $subServiceList)
                ->get()->toArray();
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while processing the request.',
                'error' => $e->getMessage()
            ], 500);
        }

        return response()->json([
            'status' => 200,
            'response' => $resp
        ]);
    }

    public function submitService(Request $request)
    {
        $service = $request->service;
        $selectedServices = [];
        foreach ($service as $key => $value) {
            if ($value === true) {
                $selectedServices[] = $key;
            }
        }
        $request_id = $request->request_value;
        $params = [];
        if (isset($request->inputFields)) {
            foreach ($request->inputFields as $key => $field) {
                if (isset($field['fieldName'])) {
                    $params[$field['fieldName']] = $field['fieldValue'];
                }
            }
        }
        $params["request_id"] = $request_id;
        $token = "aPvEnYhXWTspfcxQXg9laPdiK2z6qD4iGva7p1EF9SCNGZQ0jkCRLH7ZCzNRAMhHxJu17kkxfMBKMpN9tDkXwjHcKQPWDBFSH1I3OTFnbbu6b0n1VUeuXhWpBpB3KlMLPfznFrGK55J5Y1tSTAw642HxPi1WozcwOOk2UPDjUVjiwgyzY7wy3LMMwWXdRNeLwcD4PQRrIx5P1g2xC5rmo6chyTilWJ1nvzcAbCVrHz5FTHErUaf84EAUDLv";
        $token1 = "41cbe589-4d72-3653-b36b-9a52ac88ef61";
        if(in_array('aml',$selectedServices)){
                $data = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                ])->post('https://amldev2.idmerit.com/v1.4/verify', $params);

            $post = json_decode($data->getBody()->getContents());
            return response()->json(['result' => $post]);
        }
        if (in_array('kyc', $selectedServices)) {
            $data = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token1,
            ])->post('https://gw.idmerit.com/ax-1/2.1?first_name=CLFNAME&last_name=CLLNAME&request_id=00001', [
                // 'first_name'=> 'CLFNAME',
                // 'last_name' => 'CLLNAME',
                // 'request_id' => '00001'
            ]);

            $post = json_decode($data->getBody()->getContents());
            return response()->json(['result' => $post]);
        }
        $token3 = "lONAy5m9pclEd2GKO5efgs8e44AqfVq081T7jRvlIDKYBxOgYVS5mGgD0LaI9Q37gnyj4dQDgLfcZx2gqmFindSdly5Or0AJQQTxKUSwmsGqlr8BjfBiVnE4woNgEJh2T04aXt9UQsNsPNTGkk3IWJF9N2VRTmDEaNrUtMIBFmvz8MXOBw6wFlOaN3eAnSbcHunKXOuR41JDDyEHtOfPak9sdWa3FHVrw3Rtz2oxHgPN5xmt67ZqtGzZMtY";
        if (in_array('social', $selectedServices)) {
            $data = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token3,
            ])->post('https://idsocial-dev.idmerit.com/v1.9/service', $params);

            $post = json_decode($data->getBody()->getContents());
            return response()->json(['result' => $post]);
        }
        $token4 = "mVUM0q0mCqaWfJemgZiPAwosRQE7lIwKmFaMdD6XEmievbORkSA65PsiHaWYID61lxIBdh7HgPFTBzEFvozIDREiT0KCDSgMyNBXikTgNlCex5oSxU12rLtC7tCpaOgCKxRyMntG7XX1jQ3SHY2OuqRpN9WxUlSS7KFwmmnKevIBukq11mMntrkCe881k81KVIyq4uPMYWTN2L14A2yCSX5gqwROKlzHYQOD2sJMqjwBr6Uy9Q0922kkaDO";
        if (in_array('trust', $selectedServices)) {
            $data = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token4,
            ])->post('https://itrust-dev.idmerit.com/v1.0/service', $params);

            $post = json_decode($data->getBody()->getContents());
            return response()->json(['result' => $post]);
        }
    }

    public function submitServicePerson(Request $request)
    {
        $kycRes = [];
        $scanRes = [];
        $socialRes = [];
        $trustRes = [];

        $kycRes = [
            [
                "id" => 6,
                "trans_id" => "171041447665f2da8c1ba86IqZT5",
                "wso2_username" => "etoro_production@carbon.super",
                "customer_id" => 2,
                "user_id" => 1,
                "request_id" => "0001TestDev",
                "request" => "request_id=0001TestDev&first_name=CLFNAME&last_name=CLMNAME&address=CLADDRESS+1&city=CLCITY&middle_name=CLMNAME&gender=F",
                "response" => json_encode([
                    "status" => true,
                    "status_code" => 200,
                    "data" => [
                        "first_name" => ["result" => "Match"],
                        "last_name" => ["result" => "Match"],
                        "middle_name" => ["result" => "Match"],
                        "dob" => ["result" => "Match"],
                        "gender" => ["result" => "Match"],
                        "state" => ["result" => "Match"],
                        "city" => ["result" => "Match"],
                        "address1" => ["result" => "Match"],
                        "zip" => ["result" => "Match"],
                        "id_num" => ["result" => "Match"]
                    ],
                    "transaction_id" => "fffff",
                    "request_id" => "0001TestDev"
                ]),
                "cs" => "US-1",
                "trans_status" => "Match",
                "request_at" => "2024-03-14 11:07:44"
            ],
            [
                "id" => 6,
                "trans_id" => "171041447665f2da8c1ba86IqZT5",
                "wso2_username" => "etoro_production@carbon.super",
                "customer_id" => 2,
                "user_id" => 1,
                "request_id" => "0001TestDev",
                "request" => "request_id=0001TestDev&first_name=CLFNAME&last_name=CLMNAME&address=CLADDRESS+1&city=CLCITY&middle_name=CLMNAME&gender=F",
                "response" => json_encode([
                    "status" => true,
                    "status_code" => 200,
                    "data" => [
                        "first_name" => ["result" => "Match"],
                        "last_name" => ["result" => "Match"],
                        "middle_name" => ["result" => "Match"],
                        "dob" => ["result" => "Match"],
                        "gender" => ["result" => "Match"],
                        "state" => ["result" => "Match"],
                        "city" => ["result" => "Match"],
                        "address1" => ["result" => "Match"],
                        "zip" => ["result" => "Match"],
                        "id_num" => ["result" => "Match"]
                    ],
                    "transaction_id" => "fffff",
                    "request_id" => "0001TestDev"
                ]),
                "cs" => "US-2",
                "trans_status" => "Match",
                "request_at" => "2024-03-14 11:07:44"
            ]
        ];
        $amlRes = [
            [
                "country" => "US",
                "customer_id" => 2,
                "request" => "first_name=WILLIAM&middle_name=Jefferson&last_name=Clinton&dob=1946-08-19&name_type=p&request_id=0001TestDev&country=US&response_type=json&monitoring=true",
                "request_at" => "2024-03-21 05:44:26",
                "request_id" => "0001TestDev",
                "response_type" => "person_info_json",
                "trans_id" => "171099987565fbc94374fc7xB8pn",
                "trans_status" => "Found",
                "user_id" => 1,
                "response" => json_encode([
                    "status" => true,
                    "status_code" => 200,
                    "data" => [
                        [
                            "name" => "John Smith",
                            "id" => 201189485,
                            "dob" => [
                                "1946-08-19"
                            ],
                            "status" => "Found",
                            "type" => "P",
                            "riskscore" => 90,
                            "matchScore" => 94,
                            "registered_events" => [
                                [
                                    "event_desc" => "On List, 2022-11-25",
                                    "source" => [
                                        "sourceName" => "IDM AML - United States",
                                        "sourceURL" => "https://idmerit.com/anti-money-laundering-aml",
                                        "entityDt" => "2024-03-07"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "PEP",
                                        "subCategory" => "ASC"
                                    ]
                                ],
                                [
                                    "event_desc" => "cleared in the investigation of fraudulent land deals, 2005-10-30",
                                    "source" => [
                                        "sourceName" => "Factiva Article - EDJR000020051030e1au0000w",
                                        "sourceURL" => "http://global.factiva.com/en/du/article.asp?NAPC=S&AccessionNo=EDJR000020051030e1au0000w",
                                        "entityDt" => "2005-10-30",
                                        "format" => "Media",
                                        "headline" => "Fraud case on John Smith",
                                        "publicationSource" => "Edmonton Journal",
                                        "publisher" => "Edmonton Journal",
                                        "sourceKy" => "5ffe4326d2e084d7"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "FRD",
                                        "subCategory" => "ACQ"
                                    ]
                                ],
                            ],
                            "addresses" => [
                                [
                                    "addr1" => "21st",
                                    "addr2" => "Street",
                                    "city" => "Conway",
                                    "stateProv" => "Arkansas",
                                    "postalCode" => "72016",
                                    "countryCode" => "US"
                                ],

                            ],
                            "attributes" => [
                                [
                                    "code" => "PTY",
                                    "value" => "FAM"
                                ],
                                [
                                    "code" => "PTY",
                                    "value" => "HOS:L1"
                                ],
                                [
                                    "code" => "id",
                                    "value" => "R16046536"
                                ],
                            ],
                            "aliases" => [
                                [
                                    "type" => "AKA",
                                    "name" => "J Smith"
                                ]
                            ],
                            "positions" => [
                                [
                                    "position" => "President - United States",
                                    "from_year" => "1993",
                                    "to_year" => "2001"
                                ]
                            ],
                            "relations" => [
                                [
                                    "relation_type" => "SON_IN_LAW",
                                    "entity_name" => "John Doe"
                                ],
                                [
                                    "relation_type" => "BROTHER",
                                    "entity_name" => "Jacob Smith"
                                ],
                            ],
                            "source" => [
                                "sourceName" => "IDMERIT",
                                "sourceURL" => "https://www.idmerit.com/anti-money-laundering/"
                            ]
                        ],
                        [
                            "name" => "John Smith II",
                            "id" => 167386088,
                            "dob" => [
                                "1976-01-12"
                            ],
                            "status" => "Found",
                            "type" => "P",
                            "riskscore" => 75,
                            "matchScore" => 95,
                            "registered_events" => [
                                [
                                    "event_desc" => "John Smith pleaded guilty to first-degree murder for the murder of Israeli citizen, who was shot to death in front of his aunt's home in Park Heights., 2022-11-21",
                                    "source" => [
                                        "sourceName" => "Acquire Media Article - d8d47de02d90fe9caf0cbf812f7179b8c49eb05b",
                                        "entityDt" => "2022-11-21",
                                        "format" => "Media",
                                        "headline" => "Suspect pleads guilty to murder of Israeli citizen; another to be sentenced in December",
                                        "publicationSource" => "Jewish Times (Baltimore, MD)",
                                        "publisher" => "NewsBank",
                                        "sourceKy" => "fc2dca87c2c3ea855d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "MUR",
                                        "subCategory" => "PLE"
                                    ]
                                ],
                                [
                                    "event_desc" => "John Smith pleaded guilty to first-degree murder for the murder of Israeli citizen, who was shot to death in front of his aunt's home in Park Heights. He was charged with armed robbery, attempted carjacking, driving the get-away car during the murder and providing the gun used in Gordon's murder., 2022-11-21",
                                    "source" => [
                                        "sourceName" => "Acquire Media Article - d8d47de02d90fe9caf0cbf812f7179b8c49eb05b",
                                        "entityDt" => "2022-11-21",
                                        "format" => "Media",
                                        "headline" => "Suspect pleads guilty to murder of Israeli citizen; another to be sentenced in December",
                                        "publicationSource" => "Jewish Times (Baltimore, MD)",
                                        "publisher" => "NewsBank",
                                        "sourceKy" => "fc2dca87c2c3ea855d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "IGN",
                                        "subCategory" => "PLE"
                                    ]
                                ]
                            ],
                            "addresses" => [
                                [
                                    "addr1" => "12",
                                    "addr2" => "Park Heights",
                                    "city" => "Baltimore",
                                    "stateProv" => "Maryland",
                                    "postalCode" => "21202",
                                    "countryCode" => "US"
                                ]
                            ],
                            "attributes" => [
                                [
                                    "code" => "id",
                                    "value" => "R139664439"
                                ]
                            ],
                            "aliases" => [
                                [
                                    "type" => "AKA",
                                    "name" => "Johnny Smith"
                                ]
                            ],
                            "positions" => [
                                [
                                    "position" => "Secretary - United States",
                                    "from_year" => "1998",
                                    "to_year" => "2001"
                                ]
                            ],
                            "relations" => [
                                [
                                    "relation_type" => "WIFE",
                                    "entity_name" => "Kerry Smith"
                                ]
                            ],
                            "source" => [
                                "sourceName" => "IDMERIT",
                                "sourceURL" => "https://www.idmerit.com/anti-money-laundering/"
                            ]
                        ],
                        [
                            "name" => "John Smith III",
                            "id" => 197898851,
                            "dob" => [
                                "1984-03-15"
                            ],
                            "status" => "Found",
                            "type" => "P",
                            "riskscore" => 55,
                            "matchScore" => 92,
                            "registered_events" => [
                                [
                                    "event_desc" => "A new round of court records from a lawsuit related to the late sex offender John Smith III, 2024-01-09",
                                    "source" => [
                                        "sourceName" => "NewsBank Article - 196773781D530CB0",
                                        "sourceURL" => "https://www.whio.com/news/national/discredited-claims/QM674LYVKCIUPNF2BMFVVH3JNI/",
                                        "entityDt" => "2024-01-09",
                                        "format" => "Media",
                                        "headline" => "Discredited claims about Smith",
                                        "publicationSource" => "CBS - 7 WHIO: Web Edition Articles (Dayton, OH)",
                                        "publisher" => "CBS - 7 WHIO: Web Edition Articles (Dayton, OH)",
                                        "sourceKy" => "1bbe71737b6ba8165d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "SEX",
                                        "subCategory" => "ASC"
                                    ]
                                ]
                            ],
                            "addresses" => [
                                [
                                    "addr1" => "24th",
                                    "addr2" => "Street",
                                    "city" => "Manhattan",
                                    "stateProv" => "New York",
                                    "postalCode" => "10103",
                                    "countryCode" => "US"
                                ]
                            ],
                            "attributes" => [
                                [
                                    "code" => "id",
                                    "value" => "R144054131"
                                ]
                            ],
                            "aliases" => [
                                [
                                    "type" => "AKA",
                                    "name" => "John J Smith III"
                                ]
                            ],
                            "positions" => [
                                [
                                    "position" => "Minister of State - United States",
                                    "from_year" => "1995",
                                    "to_year" => "1997"
                                ]
                            ],
                            "relations" => [
                                [
                                    "relation_type" => "SON",
                                    "entity_name" => "Jimmy Smith"
                                ]
                            ],
                            "source" => [
                                "sourceName" => "IDMERIT",
                                "sourceURL" => "https://www.idmerit.com/anti-money-laundering/"
                            ]
                        ]
                    ],
                    "message" => "person found.",
                    "transaction_id" => "171292629066192e52a310dgEa2g",
                    "request_id" => "A0001WERWQZ"
                ]),
            ]
        ];

        // scan api call for token
        $paramGenToken = [
            'grant_type' => "client_credentials",
            'scope' => "idmvalidate",
        ];
        $gentokenReq = Http::asForm()->withHeaders([
            'Authorization' => 'Basic ' . base64_encode('7b3da9efc5a246ee83ad5ed1967a2b01:36344c07370c416ca422238f6f9e151d'),
            'Content-Type' => 'application/x-www-form-urlencoded'
        ])->post('https://sandbox.idmvalidate.com/token', $paramGenToken);

        $genToken = json_decode($gentokenReq->getBody()->getContents(), true);
        if ($genToken) {
            $token = $genToken['access_token'];
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json'
            ])->get('https://sandbox.idmvalidate.com/verify/identifier/587d769b-e4f8-4e1b-aecc-0379e955e150');
            $scanRes = [$response->json()];
        }

        $socialRes = [
            [
                "customer_id" => 2,
                "request" => "request_id=001Test_QA&email=rinkal.j%40azine.in",
                "request_at" => "2024-04-01 10:07:17",
                "request_id" => "001Test_QA",
                "trans_id" => "1711966050660a8762262c43b8o8",
                "trans_status" => "Found",
                "user_id" => 1,
                "response" => json_encode([
                    "status" => true,
                    "status_code" => 200,
                    "message" => "Get data",
                    "data" => [
                        "email_details" => [
                            "email" => "johnsmith007@gmail.com",
                            "risk_score" => "2",
                            "account_details" => [
                                "twitter" => [
                                    "registered" => true
                                ],
                                "amazon" => [
                                    "registered" => true
                                ],
                                "linkedin" => [
                                    "registered" => true,
                                    "profile_page" => "http://www.linkedin.com/in/mat%c3%adas-ronchino",
                                    "name" => null,
                                    "company" => null,
                                    "title" => null,
                                    "location" => null,
                                    "website" => null,
                                    "twitter" => null,
                                    "photo" => null,
                                    "connection_count" => null,
                                    "url" => null
                                ],
                                "spotify" => [
                                    "registered" => true
                                ],
                                "pinterest" => [
                                    "registered" => true
                                ],
                                "microsoft" => [
                                    "registered" => true
                                ],
                                "wordpress" => [
                                    "registered" => true
                                ],
                                "facebook" => [
                                    "registered" => true,
                                    "url" => null,
                                    "name" => null,
                                    "photo" => null
                                ],
                                "disneyplus" => [
                                    "registered" => true
                                ],
                                "google" => [
                                    "registered" => true,
                                    "photo" => "https://eu-west-1-807149116723-google-profile.s3.eu-west-1.amazonaws.com/production/127180d8/1e08/4ad5/8586/2e68dc2267a6/8f027859-b690-49ef-a849-7dea8f3def87.jpg"
                                ],
                                "yahoo" => [
                                    "registered" => true
                                ],
                                "skype" => [
                                    "registered" => true,
                                    "id" => null,
                                    "name" => null,
                                    "gender" => null,
                                    "handle" => null,
                                    "bio" => null,
                                    "age" => null,
                                    "language" => null,
                                    "state" => null,
                                    "city" => null,
                                    "country" => null,
                                    "country_name" => null,
                                    "url" => null,
                                    "photo" => null
                                ],
                                "gravatar" => [
                                    "registered" => false,
                                    "photo" => null,
                                    "location" => null,
                                    "name" => null,
                                    "profile_url" => null,
                                    "username" => null
                                ],
                                "samsung" => [
                                    "registered" => true
                                ],
                                "adobe" => [
                                    "registered" => true
                                ],
                                "apple" => [
                                    "registered" => false
                                ],
                                "flickr" => [
                                    "registered" => true,
                                    "username" => null
                                ],
                                "foursquare" => [
                                    "registered" => false,
                                    "bio" => null,
                                    "photo" => null,
                                    "profile_url" => null
                                ],
                                "github" => [
                                    "registered" => true
                                ],
                                "lastfm" => [
                                    "registered" => true
                                ],
                                "myspace" => [
                                    "registered" => false
                                ],
                                "tumblr" => [
                                    "registered" => false
                                ],
                                "vimeo" => [
                                    "registered" => true
                                ],
                                "weibo" => [
                                    "registered" => false
                                ],
                                "discord" => [
                                    "registered" => true
                                ],
                                "ok" => [
                                    "registered" => false,
                                    "city" => null,
                                    "age" => null,
                                    "date_joined" => null
                                ],
                                "kakao" => [
                                    "registered" => false
                                ],
                                "airbnb" => [
                                    "registered" => false,
                                    "about" => null,
                                    "created_at" => null,
                                    "first_name" => null,
                                    "identity_verified" => null,
                                    "location" => null,
                                    "image" => null,
                                    "reviewee_count" => null,
                                    "trips" => null,
                                    "work" => null
                                ],
                                "qzone" => [
                                    "registered" => true
                                ],
                                "mailru" => [
                                    "registered" => true
                                ],
                                "imgur" => [
                                    "registered" => false
                                ],
                                "netflix" => [
                                    "registered" => false
                                ],
                                "jdid" => [
                                    "registered" => false
                                ],
                                "flipkart" => [
                                    "registered" => false
                                ],
                                "bukalapak" => [
                                    "registered" => false
                                ],
                                "archiveorg" => [
                                    "registered" => true
                                ],
                                "lazada" => [
                                    "registered" => true
                                ],
                                "zoho" => [
                                    "registered" => false
                                ],
                                "evernote" => [
                                    "registered" => true
                                ],
                                "envato" => [
                                    "registered" => false
                                ],
                                "patreon" => [
                                    "registered" => true
                                ],
                                "tokopedia" => [
                                    "registered" => true
                                ],
                                "rambler" => [
                                    "registered" => true
                                ],
                                "quora" => [
                                    "registered" => false
                                ],
                                "instagram" => [
                                    "registered" => true
                                ],
                                "ebay" => [
                                    "registered" => true
                                ],
                                "booking" => [
                                    "registered" => true
                                ],
                                "atlassian" => [
                                    "registered" => true
                                ]
                            ],
                            "other_details" => [
                                "deliveroo" => [
                                    "registered" => false
                                ],
                                "hubspot" => [
                                    "registered" => false
                                ],
                                "paypal" => [
                                    "registered" => false
                                ],
                                "duolingo" => [
                                    "registered" => true
                                ],
                                "lastpass" => [
                                    "registered" => false
                                ],
                                "freelancer" => [
                                    "registered" => false
                                ],
                                "binance" => [
                                    "registered" => false
                                ]
                            ]
                        ],
                        "phone_details" => [
                            "number" => "+14116976299",
                            "risk_score" => 12,
                            "account_details" => [
                                "google" => [
                                    "registered" => false,
                                    "full_name" => null,
                                    "account_id" => null
                                ],
                                "yahoo" => [
                                    "registered" => true
                                ],
                                "snapchat" => [
                                    "registered" => true
                                ],
                                "skype" => [
                                    "registered" => false,
                                    "id" => null,
                                    "name" => null,
                                    "photo" => null,
                                    "age" => null,
                                    "bio" => null,
                                    "gender" => null,
                                    "language" => null,
                                    "handle" => null,
                                    "city" => null,
                                    "state" => null,
                                    "country" => null,
                                    "country_name" => null
                                ],
                                "whatsapp" => [
                                    "registered" => false,
                                    "last_seen" => null,
                                    "privacy_status" => null,
                                    "about" => null,
                                    "photo" => null
                                ],
                                "telegram" => [
                                    "registered" => true,
                                    "privacy_status" => null,
                                    "last_seen" => null,
                                    "photo" => null
                                ],
                                "viber" => [
                                    "registered" => true,
                                    "photo" => null,
                                    "last_seen" => null,
                                    "name" => null
                                ],
                                "kakao" => [
                                    "registered" => false
                                ],
                                "ok" => [
                                    "registered" => true,
                                    "age" => null
                                ],
                                "zalo" => [
                                    "registered" => true,
                                    "date_of_birth" => null,
                                    "name" => null,
                                    "uid" => null
                                ],
                                "line" => [
                                    "registered" => false,
                                    "name" => null,
                                    "photo" => null
                                ],
                                "jdid" => [
                                    "registered" => false
                                ],
                                "bukalapak" => [
                                    "registered" => true
                                ],
                                "instagram" => [
                                    "registered" => false
                                ],
                                "flipkart" => [
                                    "registered" => false
                                ],
                                "facebook" => [
                                    "registered" => true
                                ],
                                "microsoft" => [
                                    "registered" => true
                                ],
                                "booking" => [
                                    "registered" => false
                                ],
                                "linkedin" => [
                                    "registered" => false,
                                    "name" => null,
                                    "company" => null,
                                    "title" => null,
                                    "location" => null,
                                    "website" => null,
                                    "twitter" => null,
                                    "photo" => null,
                                    "connection_count" => null,
                                    "url" => null
                                ],
                                "twitter" => [
                                    "registered" => false
                                ]
                            ],
                            "other_details" => [
                                "amazon" => [
                                    "registered" => true
                                ],
                                "apple" => [
                                    "registered" => true
                                ]
                            ]
                        ]
                    ],
                    "transaction_id" => "171100680565fbe45573c6dtrABq",
                    "request_id" => "0001TestDev"
                ])
            ]
        ];
        $trustRes = [
            [
                "customer_id" => 2,
                "request" => "request_id=001Test_QA&email=rinkalj936%40gmail.com&phone=%2B918460823665&ip=115.242.213.22",
                "request_at" => "2024-05-16 05:26:35",
                "request_id" => "001Test_QA",
                "trans_id" => "1715837175664598f780196xVJmN",
                "trans_status" => "Found",
                "user_id" => 1,
                "response" => json_encode([
                    "status" => true,
                    "status_code" => 200,
                    "message" => "Get data",
                    "data" => [
                        "fraud_score" => 3,
                        "ip_details" => [
                            "ip" => "115.242.213.22",
                            "score" => 2,
                            "country_code" => "IN",
                            "state_prov" => "Gujarat",
                            "city" => "Vapi",
                            "timezone_offset" => "+05:30",
                            "isp_name" => "Reliance Jio Infocomm Limited",
                            "latitude" => 20.37175,
                            "longitude" => 72.90493,
                            "type" => "MOB",
                            "open_ports" => [],
                            "tor" => false,
                            "vpn" => false,
                            "web_proxy" => false,
                            "public_proxy" => false,
                            "spam_number" => 2,
                            "spam_urls" => ["dnsbl-3.uceprotect.net", "dnsbl-2.uceprotect.net"],
                            "history" => [
                                "hits" => 527,
                                "first_seen" => 1629365553,
                                "last_seen" => 1715782804
                            ],
                            "flags" => [],
                            "score_description" => [
                                ["score" => 2, "name" => "IP address was found on 2 spam blacklists"]
                            ]
                        ],
                        "email_details" => [
                            "email" => "samuelmaurice@gmail.com",
                            "score" => 1,
                            "deliverable" => true,
                            "domain_details" => [
                                "domain" => "gmail.com",
                                "tld" => ".com",
                                "registered" => true,
                                "created" => "1995-08-13 04:00:00",
                                "updated" => "2023-07-11 10:10:13",
                                "expires" => "2024-08-12 04:00:00",
                                "registrar_name" => "MarkMonitor Inc.",
                                "registered_to" => "Google LLC",
                                "disposable" => false,
                                "free" => true,
                                "custom" => false,
                                "dmarc_enforced" => true,
                                "spf_strict" => true,
                                "valid_mx" => true,
                                "accept_all" => false,
                                "suspicious_tld" => false,
                                "website_exists" => true
                            ],
                            "breach_details" => [
                                "haveibeenpwned_listed" => false,
                                "number_of_breaches" => 0,
                                "first_breach" => null,
                                "breaches" => []
                            ],
                            "history" => [
                                "hits" => 14,
                                "first_seen" => 1698735548,
                                "last_seen" => 1712920439
                            ],
                            "flags" => [],
                            "score_description" => [
                                [
                                    "score" => 1,
                                    "name" => "Domain is a free provider. At least 2 online profiles were found. It was not involved in a data breach"
                                ]
                            ]
                        ],
                        "phone_details" => [
                            "number" => 919999999999,
                            "valid" => true,
                            "type" => "MOBILE",
                            "country_code" => "IN",
                            "carrier" => "Tata Docomo",
                            "score" => 0,
                            "history" => [
                                "hits" => 4,
                                "first_seen" => 1698735649,
                                "last_seen" => 1712640622
                            ],
                            "flags" => [],
                            "score_description" => [
                                ["score" => 0, "name" => "At least 2 online profiles were found"]
                            ]
                        ]
                    ],
                    "transaction_id" => "171100779065fbe82ee75a6eGXc3",
                    "request_id" => "001Test_QA"
                ])
            ]
        ];
        $deviceRes = [
            [
                "customer_id" => 2,
                "request" => "request_id=001Test_QA&email=rinkalj936%40gmail.com&phone=%2B918460823665&ip=115.242.213.22",
                "request_at" => "2024-05-16 05:26:35",
                "request_id" => "001Test_QA",
                "trans_id" => "1715837175664598f780196xVJmN",
                "trans_status" => "Found",
                "user_id" => 1,
            ]
        ];

        return response()->json([
            'status_code' => 200,
            'response' => [
                'kyc_res' => $kycRes,
                'aml_res' => $amlRes,
                'scan_res' => $scanRes,
                'social_res' => $socialRes,
                'trust_res' => $trustRes,
                'device_res' => $deviceRes,
            ]
        ]);
    }
    public function submitServiceOrganize(Request $request)
    {
        $amlRes = [];
        $kybRes = [];
        $kybRes = [
            [
                "cs" => "US-1",
                "customer_id" => 2,
                "request" => "company_name=SONI&country_code=US&request_id=0001TestDev&source=3&state=OR",
                "request_at" => "2024-03-20 10:24:39",
                "request_id" => "0001TestDev",
                "response_type" => "company_search",
                "trans_id" => "171093029165fab9739a00dt84xJ",
                "trans_status" => "Found",
                "user_id" => 1,
                "response" => json_encode([
                    "status" => true,
                    "status_code" => 200,
                    "data" => [
                        0 => [
                            "country" => "US",
                            "state" => "OR",
                            "company_name" => "SONI",
                            "reg_number" => "",
                            "current_status" => null,
                            "branch" => null,
                            "address" => "11725 QUEEN ELIZABETH SUITE E",
                        ],
                    ],
                    "transaction_id" => "171093029165fab9739a00dt84xJ",
                    "request_id" => "0001TestDev"
                ])
            ],
            [
                "cs" => "US-1",
                "customer_id" => 2,
                "request" => "company_name=CLCNAME&country_code=US&request_id=0001TestDev&company_number=234567&source=1&state=CA",
                "request_at" => "2024-03-20 10:24:39",
                "request_id" => "0001TestDev",
                "response_type" => "company_details",
                "trans_id" => "1718361598666c1dfe559313unhg",
                "trans_status" => "Found",
                "user_id" => 1,
                "response" => json_encode([
                    "status" => true,
                    "status_code" => 200,
                    "data" => [
                        [
                            "company_name" => "CLCNAME1",
                            "reg_number" => "234567",
                            "incorporation_date" => "1900-01-01",
                            "dissolution_date" => "NULL",
                            "type" => "Limited Liability Partnerships",
                            "current_status" => "Active",
                            "branch" => "Yes",
                            "parent_company_info" => "NULL",
                            "primary_company_info" => "NULL",
                            "ubo_info" => "NULL",
                            "ucc_info" => "NULL",
                            "complete_address" => "CLFULLADDRESS",
                            "address_details" => [
                                "address" => "CLADDRESS",
                                "city" => "CLCITY",
                                "state" => "CA",
                                "zip" => "9999"
                            ],
                            "officers" => [
                                [
                                    "id" => "000001",
                                    "name" => "CLNAME1",
                                    "position" => ""
                                ],
                                [
                                    "id" => "000002",
                                    "name" => "CLNAME2",
                                    "position" => "CLPOSITION"
                                ]
                            ],
                            "filings" => [
                                "last_filing_date" => "YYYY-MM-DD",
                                "filing_type" => [
                                    "filing_type_code" => "CLFILINGTYPECODE",
                                    "filing_type_description" => "CLFILINGTYPEDESCRIPTION"
                                ]
                            ]
                        ]
                    ],
                    "transaction_id" => "1718361598666c1dfe559313unhg",
                    "request_id" => "0001TestDev"
                ])
            ],
            [
                "cs" => "US-1",
                "customer_id" => 2,
                "request" => "country_code=US&request_id=0001TestDev&source=1&state=CA&officer_name=CLNAME1",
                "request_at" => "2024-03-20 10:24:39",
                "request_id" => "0001TestDev",
                "response_type" => "office_search",
                "trans_id" => "1718361800666c1ec8eb763JLizi",
                "trans_status" => "Found",
                "user_id" => 1,
                "response" => json_encode([
                    "status" => true,
                    "status_code" => 200,
                    "data" => [
                        0 => [
                            "name" => "CLCOMOFF1",
                            "position" => "CLPOSITION",
                            "officer_id" => "COM000001",
                            "actd_company" => "CLCOM1",
                            "actd_regnumber" => "COM001",
                            "country" => "US",
                            "state" => "CLSTATE",
                            "source" => "3",
                        ],
                        1 => [
                            "name" => "CLCOMOFF1",
                            "position" => "CLPOSITION",
                            "officer_id" => "COM000001",
                            "actd_company" => "CLCOM1",
                            "actd_regnumber" => "COM001",
                            "country" => "US",
                            "state" => "CLSTATE",
                            "source" => "3",
                        ],
                    ],
                    "transaction_id" => "171093029165fab9739a00dt84xJ",
                    "request_id" => "0001TestDev"
                ])
            ],
        ];
        $amlRes = [
            [
                "country" => "US",
                "customer_id" => 2,
                "request" => "first_name=WILLIAM&middle_name=Jefferson&last_name=Clinton&dob=1946-08-19&name_type=p&request_id=0001TestDev&country=US&response_type=json&monitoring=true",
                "request_at" => "2024-03-21 05:44:26",
                "request_id" => "0001TestDev",
                "response_type" => "person_info_json",
                "trans_id" => "171099987565fbc94374fc7xB8pn",
                "trans_status" => "Found",
                "user_id" => 1,
                "response" => json_encode([
                    "status" => true,
                    "status_code" => 200,
                    "data" => [
                        [
                            "name" => "William Jefferson Clinton",
                            "id" => 201189485,
                            "dob" => [
                                "1946-08-19"
                            ],
                            "status" => "",
                            "type" => "P",
                            "riskscore" => 90,
                            "matchScore" => 94,
                            "registered_events" => [
                                [
                                    "event_desc" => "On List, 2022-11-25",
                                    "source" => [
                                        "sourceName" => "IDM AML - United States",
                                        "sourceURL" => "https://idmerit.com/anti-money-laundering-aml",
                                        "entityDt" => "2024-03-07"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "PEP",
                                        "subCategory" => "ASC"
                                    ]
                                ],
                                [
                                    "event_desc" => "cleared in the Whitewater investigation of fraudulent land deals in Arkansas, 2005-10-30",
                                    "source" => [
                                        "sourceName" => "Factiva Article - EDJR000020051030e1au0000w",
                                        "sourceURL" => "http://global.factiva.com/en/du/article.asp?NAPC=S&AccessionNo=EDJR000020051030e1au0000w",
                                        "entityDt" => "2005-10-30",
                                        "format" => "Media",
                                        "headline" => "Ex-Cheney aide's lawyer hints at 'I forget' defence: Libby's defence team looks at historically successful strategy",
                                        "publicationSource" => "Edmonton Journal",
                                        "publisher" => "Edmonton Journal",
                                        "sourceKy" => "5ffe4326d2e084d7"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "FRD",
                                        "subCategory" => "ACQ"
                                    ]
                                ],
                                [
                                    "event_desc" => "lawsuit for interfering with his business dealings with a Japanese businessman, which led to the collapse of Stan Lee Media has been dismissed, 2008-12-05",
                                    "source" => [
                                        "sourceName" => "Factiva Article - APRS000020081205e4c5000th",
                                        "sourceURL" => "http://global.factiva.com/en/du/article.asp?NAPC=S&AccessionNo=APRS000020081205e4c5000th",
                                        "entityDt" => "2008-12-05",
                                        "format" => "Media",
                                        "headline" => "Bill Clinton dismissed from businessman's lawsuit",
                                        "publicationSource" => "Associated Press Newswires",
                                        "publisher" => "Press Association, Inc.",
                                        "sourceKy" => "72f70fa3703d90fa"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "BUS",
                                        "subCategory" => "DMS"
                                    ]
                                ],
                                [
                                    "event_desc" => "acquitted by the U.S. Senate. Other sexual accusations tainted Clinton, including one that he raped one Juanita Broaddrick, 2011-11-06",
                                    "source" => [
                                        "sourceName" => "Factiva Article - HTCHNW0020111108e7b60006o",
                                        "sourceURL" => "http://global.factiva.com/en/du/article.asp?NAPC=S&AccessionNo=HTCHNW0020111108e7b60006o",
                                        "entityDt" => "2011-11-06",
                                        "format" => "Media",
                                        "headline" => "Herman Cain's gauntlet",
                                        "publicationSource" => "The Hutchinson News",
                                        "publisher" => "NewsBank Inc.",
                                        "sourceKy" => "7da7e056f9e25870"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "SEX",
                                        "subCategory" => "ACQ"
                                    ]
                                ],
                                [
                                    "event_desc" => "Court documents allege sex tapes were taken of Prince Andrew, Bill Clinton and Sir Richard Branson by Jeffrey Epstein. Sarah Ransome, who says she was a victim of Epstein, wrote about claims that the Duke of York, the ex- US president and billionaire businessman were filmed by the paedophile US financier. #JeffreyEpsteinList, 2024-01-08",
                                    "source" => [
                                        "sourceName" => "NewsBank Article - 1967105DDB097688",
                                        "sourceURL" => "https://www.birminghammail.co.uk/news/showbiz-tv/jeffrey-epstein-courtdocuments-allege-sex-28411692",
                                        "entityDt" => "2024-01-08",
                                        "format" => "Media",
                                        "headline" => "Jeffrey Epstein court documents allege sex tapes taken of Prince Andrew, Bill Clinton and Sir Richard Branson",
                                        "publicationSource" => "Birmingham Mail: Web Edition Articles (England)",
                                        "publisher" => "Birmingham Mail: Web Edition Articles (England)",
                                        "sourceKy" => "88676345dbf6cd985d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "SEX",
                                        "subCategory" => "ASC"
                                    ]
                                ],
                                [
                                    "event_desc" => "was impeached on charges of perjury and obstruction of justice Saturday by a divided House of Representatives, 2015-12-20",
                                    "source" => [
                                        "sourceName" => "NewsBank Article - 159ED4F835C8FB60",
                                        "sourceURL" => "http://www.greensboro.com/life/this-day-in-history/article_bdb5cdda-941f-5997-b8e0-8848cee1737a.html",
                                        "entityDt" => "2015-12-20",
                                        "format" => "Media",
                                        "headline" => "This day in history",
                                        "publicationSource" => "Greensboro News & Record (NC)",
                                        "publisher" => "Greensboro News & Record (NC)",
                                        "sourceKy" => "a6e36390ed3061b65d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "PRJ",
                                        "subCategory" => "CHG"
                                    ]
                                ],
                                [
                                    "event_desc" => "Marsha Blackburn is asking the FBI and other federal agencies to open a \"public corruption\" investigation into the activities, 2016-07-14",
                                    "source" => [
                                        "sourceName" => "LexisNexis Article - 5K7B-8BS1-JC3H-011T",
                                        "entityDt" => "2016-07-14",
                                        "format" => "Media",
                                        "headline" => "Blackburn seeks probe of Clinton Foundation",
                                        "publicationSource" => "The Leaf-Chronicle (Clarksville, Tennessee)",
                                        "publisher" => "The Leaf-Chronicle (Clarksville, Tennessee)",
                                        "sourceKy" => "87fa9a5c761b6c2e5d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "BRB",
                                        "subCategory" => "PRB"
                                    ]
                                ],
                                [
                                    "event_desc" => "Ken Starr, the independent counsel who investigated Bill Clinton, has died. Starr, a former federal judge and Justice Department official, was appointed independent counsel to investigate the Clintons' real estate dealings. But, of course, we all know that turned into an investigation of a sex scandal, the President's relationship with White House intern Monica Lewinsky., 2022-09-14",
                                    "source" => [
                                        "sourceName" => "NewsBank Article - 18D12F238AA97630",
                                        "entityDt" => "2022-09-14",
                                        "format" => "Media",
                                        "headline" => "INTRODUCTION TO THE 7:30 HALF HOUR",
                                        "publicationSource" => "Good Morning America (USA)",
                                        "publisher" => "Good Morning America (USA)",
                                        "sourceKy" => "848259df020b0ea75d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "SEX",
                                        "subCategory" => "ACC"
                                    ]
                                ],
                                [
                                    "event_desc" => "He was sued for sexual harassment by a former Arkansas state employee, Paula Jones (he settled with no acknowledgment of guilt). He also was accused of rape by a former campaign volunteer, Juanita Broaddrick., 2016-01-16",
                                    "source" => [
                                        "sourceName" => "LexisNexis Article - 5HW0-NMF1-F0NV-F19B",
                                        "entityDt" => "2016-01-16",
                                        "format" => "Media",
                                        "headline" => "Is Bill Clinton still fair game?",
                                        "publicationSource" => "Newsbank - Nebraska News Sources",
                                        "publisher" => "Fremont Tribune (Nebraska)",
                                        "sourceKy" => "5e315059f232fb475d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "SEX",
                                        "subCategory" => "ACC"
                                    ]
                                ],
                                [
                                    "event_desc" => "Andrew Johnson and Bill Clinton were impeached by a partisan House but acquitted by a less partisan Senate., 2019-01-25",
                                    "source" => [
                                        "sourceName" => "NewsBank Article - 1712BECAAEB5CB50",
                                        "entityDt" => "2019-01-25",
                                        "format" => "Media",
                                        "headline" => "Impeaching credibility: BuzzFeed story is a reminder to slow down for a minute",
                                        "publicationSource" => "Freeman, The (Waukesha, WI)",
                                        "publisher" => "Freeman, The (Waukesha, WI)",
                                        "sourceKy" => "44a7a4087d5a08145d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "NSC",
                                        "subCategory" => "ACQ"
                                    ]
                                ],
                                [
                                    "event_desc" => "Bill Clinton was impeached by the Republican-controlled House for perjury and obstruction of justice (he was subsequently acquitted by the Senate)., 2017-12-19",
                                    "source" => [
                                        "sourceName" => "NewsBank Article - 168E75231FBCD120",
                                        "entityDt" => "2017-12-19",
                                        "format" => "Media",
                                        "headline" => "This Date In History",
                                        "publicationSource" => "Big Spring Herald (TX)",
                                        "publisher" => "Big Spring Herald (TX)",
                                        "sourceKy" => "2b781bc4504ea7405d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "NSC",
                                        "subCategory" => "ACQ"
                                    ]
                                ],
                                [
                                    "event_desc" => "pleaded guilty to unauthorized removal and retention of classified documents, 2005-09-09",
                                    "source" => [
                                        "sourceName" => "Factiva Article - WP00000020050909e1990001f",
                                        "sourceURL" => "http://global.factiva.com/en/du/article.asp?NAPC=S&AccessionNo=WP00000020050909e1990001f",
                                        "entityDt" => "2005-09-09",
                                        "format" => "Media",
                                        "headline" => "Berger Is Fined For Smuggling Classified Papers",
                                        "publicationSource" => "The Washington Post",
                                        "publisher" => "Washington Post",
                                        "sourceKy" => "d0982785f802ba6c"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "MIS",
                                        "subCategory" => "PLE"
                                    ]
                                ]
                            ],
                            "addresses" => [
                                [
                                    "city" => "Hope",
                                    "stateProv" => "Arkansas",
                                    "countryCode" => "US"
                                ],
                                [
                                    "city" => "Greensboro",
                                    "stateProv" => "North Carolina",
                                    "countryCode" => "US"
                                ],
                                [
                                    "stateProv" => "Nebraska",
                                    "countryCode" => "US"
                                ],
                                [
                                    "stateProv" => "Iowa",
                                    "countryCode" => "US"
                                ],
                                [
                                    "stateProv" => "Michigan",
                                    "countryCode" => "US"
                                ],
                                [
                                    "city" => "Sacramento",
                                    "stateProv" => "California",
                                    "countryCode" => "US"
                                ],
                                [
                                    "city" => "Miami",
                                    "stateProv" => "Florida",
                                    "countryCode" => "US"
                                ],
                                [
                                    "city" => "New York",
                                    "stateProv" => "New York",
                                    "countryCode" => "US"
                                ],
                                [
                                    "city" => "Buffalo",
                                    "stateProv" => "New York",
                                    "countryCode" => "US"
                                ],
                                [
                                    "city" => "ALEXANDRIA",
                                    "stateProv" => "Virginia",
                                    "countryCode" => "US"
                                ],
                                [
                                    "city" => "Washington",
                                    "stateProv" => "District of Columbia",
                                    "countryCode" => "US"
                                ]
                            ],
                            "attributes" => [
                                [
                                    "code" => "PTY",
                                    "value" => "FAM"
                                ],
                                [
                                    "code" => "PTY",
                                    "value" => "HOS:L1"
                                ],
                                [
                                    "code" => "IMG",
                                    "value" => "http://www.notablebiographies.com/images/uewb_03_img0190.jpg"
                                ],
                                [
                                    "code" => "SEX",
                                    "value" => "M"
                                ],
                                [
                                    "code" => "URL",
                                    "value" => "https://en.wikipedia.org/wiki/Bill_Clinton"
                                ],
                                [
                                    "code" => "id",
                                    "value" => "R16046536"
                                ],
                                [
                                    "code" => "RGP",
                                    "value" => "William Jefferson \"Bill\" Clinton is an American politician who served as the 42nd President of the United States from 1993 to 2001. He is married to Hillary Rodham Clinton, who  served as the United States Secretary of State since 2009 and was a Senator from New York from 2001 to 2009. Prior to his election as President, Clinton served as Governor of Arkansas and as Chair of the National Governors Association.  Despite leaving office in 2001 with high approval ratings, he and his administration suffered through well publicized scandals, notably \"TrooperGate\", \"Whitewater\", and \"the Monica Lewinsky Affair\" that lead to an unsuccesful impeachment trial in 1999. He was also impeached by a partisan House but acquitted by a less partisan Senate."
                                ],
                                [
                                    "code" => "PRT",
                                    "value" => "D:06/21/2016"
                                ],
                                [
                                    "code" => "PRT",
                                    "value" => "C:08/20/2014"
                                ]
                            ],
                            "aliases" => [
                                [
                                    "type" => "AKA",
                                    "name" => "Bill Clinton"
                                ]
                            ],
                            "positions" => [
                                [
                                    "position" => "President - United States",
                                    "from_year" => "1993",
                                    "to_year" => "2001"
                                ],
                                [
                                    "position" => "Governor - Arkansas, United States",
                                    "from_year" => "1983",
                                    "to_year" => "1992"
                                ],
                                [
                                    "position" => "Governor - Arkansas, United States",
                                    "from_year" => "1979",
                                    "to_year" => "1981"
                                ]
                            ],
                            "relations" => [
                                [
                                    "relation_type" => "SON_IN_LAW",
                                    "entity_name" => "Marc Mezvinsky"
                                ],
                                [
                                    "relation_type" => "BROTHER",
                                    "entity_name" => "Roger Cassidy Clinton"
                                ],
                                [
                                    "relation_type" => "POLITICAL_ADVISER",
                                    "entity_name" => "Vinod Gupta"
                                ],
                                [
                                    "relation_type" => "POLITICAL_ADVISER",
                                    "entity_name" => "Margaret A. Williams"
                                ],
                                [
                                    "relation_type" => "POLITICAL_ADVISER",
                                    "entity_name" => "Mark J. Penn"
                                ],
                                [
                                    "relation_type" => "BROTHER_IN_LAW",
                                    "entity_name" => "Hugh Edwin Rodham Jr."
                                ],
                                [
                                    "relation_type" => "SISTER_IN_LAW",
                                    "entity_name" => "Megan Rodham"
                                ],
                                [
                                    "relation_type" => "SISTER_IN_LAW",
                                    "entity_name" => "Maria Victoria Rodham"
                                ],
                                [
                                    "relation_type" => "BROTHER_IN_LAW",
                                    "entity_name" => "Anthony Dean Rodham"
                                ],
                                [
                                    "relation_type" => "FRIEND",
                                    "entity_name" => "Barbara Joan Streisand"
                                ],
                                [
                                    "relation_type" => "FRIEND",
                                    "entity_name" => "Eugene Allan Ludwig"
                                ],
                                [
                                    "relation_type" => "NIECE",
                                    "entity_name" => "Fiona Rodham"
                                ],
                                [
                                    "relation_type" => "FRIEND",
                                    "entity_name" => "Kevin Spacey"
                                ],
                                [
                                    "relation_type" => "FRIEND",
                                    "entity_name" => "Harry Z. Thomason"
                                ],
                                [
                                    "relation_type" => "POLITICAL_ADVISER",
                                    "entity_name" => "James Carville"
                                ],
                                [
                                    "relation_type" => "FRIEND",
                                    "entity_name" => "Arthur French"
                                ],
                                [
                                    "relation_type" => "FRIEND",
                                    "entity_name" => "Samuel Richard Berger"
                                ],
                                [
                                    "relation_type" => "DAUGHTER",
                                    "entity_name" => "Chelsea Victoria Clinton"
                                ],
                                [
                                    "relation_type" => "FRIEND",
                                    "entity_name" => "Margaret A. Williams"
                                ],
                                [
                                    "relation_type" => "FRIEND",
                                    "entity_name" => "Gregory Bestor Craig"
                                ],
                                [
                                    "relation_type" => "NEPHEW",
                                    "entity_name" => "Simon Rodham"
                                ],
                                [
                                    "relation_type" => "MOTHER_IN_LAW",
                                    "entity_name" => "Dorothy Rodham"
                                ],
                                [
                                    "relation_type" => "HUSBAND",
                                    "entity_name" => "Hillary Diane Rodham Clinton"
                                ]
                            ],
                            "source" => [
                                "sourceName" => "IDMERIT"
                            ]
                        ],
                        [
                            "name" => "William Clinton III",
                            "id" => 167386088,
                            "dob" => [
                                "2002",
                                "2003"
                            ],
                            "status" => "",
                            "type" => "P",
                            "riskscore" => 75,
                            "matchScore" => 95,
                            "registered_events" => [
                                [
                                    "event_desc" => "William Clinton pleaded guilty to first-degree murder for the murder of Israeli citizen Efraim Gordon, who was shot to death in front of his aunt's home in Park Heights. He was charged with armed robbery, attempted carjacking, driving the get-away car during the murder and providing the gun used in Gordon's murder., 2022-11-21",
                                    "source" => [
                                        "sourceName" => "Acquire Media Article - d8d47de02d90fe9caf0cbf812f7179b8c49eb05b",
                                        "entityDt" => "2022-11-21",
                                        "format" => "Media",
                                        "headline" => "Suspect pleads guilty to murder of Efraim Gordon; another to be sentenced in December",
                                        "publicationSource" => "Jewish Times (Baltimore, MD)",
                                        "publisher" => "NewsBank",
                                        "sourceKy" => "fc2dca87c2c3ea855d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "MUR",
                                        "subCategory" => "PLE"
                                    ]
                                ],
                                [
                                    "event_desc" => "Baltimore police have charged three teenagers with first-degree murder, alleging that they were involved in the fatal shooting of a 31-year-old Israeli man in Northwest Baltimore last month.William Clinton III are being held without bail, police said.Police said video footage and physical evidence led them to Clinton and the two minors.On the same day, police say, Clinton also stole a vehicle. He is charged with theft and unlawful taking of a motor vehicle, according to online court records.Clinton was also charged with armed robbery and armed carjacking in two separate incidents in 2019. Court records show the cases were remanded to Juvenile Court., 2021-06-05",
                                    "source" => [
                                        "sourceName" => "Acquire Media Article - 9240f69e2ab47badde912f5ff0435e4679af8cad",
                                        "entityDt" => "2021-06-05",
                                        "format" => "Media",
                                        "headline" => "Baltimore police charge three teens with murder after fatal shooting of Israeli man",
                                        "publicationSource" => "Baltimore Sun (MD)",
                                        "publisher" => "Tribune Content Agency",
                                        "sourceKy" => "dbd8d0dbc4b0a6935d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "MUR",
                                        "subCategory" => "CHG"
                                    ]
                                ],
                                [
                                    "event_desc" => "William Clinton pleaded guilty to first-degree murder for the murder of Israeli citizen Efraim Gordon, who was shot to death in front of his aunt's home in Park Heights. He was charged with armed robbery, attempted carjacking, driving the get-away car during the murder and providing the gun used in Gordon's murder., 2022-11-21",
                                    "source" => [
                                        "sourceName" => "Acquire Media Article - d8d47de02d90fe9caf0cbf812f7179b8c49eb05b",
                                        "entityDt" => "2022-11-21",
                                        "format" => "Media",
                                        "headline" => "Suspect pleads guilty to murder of Efraim Gordon; another to be sentenced in December",
                                        "publicationSource" => "Jewish Times (Baltimore, MD)",
                                        "publisher" => "NewsBank",
                                        "sourceKy" => "fc2dca87c2c3ea855d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "IGN",
                                        "subCategory" => "PLE"
                                    ]
                                ],
                                [
                                    "event_desc" => "William Clinton pleaded guilty to first-degree murder for the murder of Israeli citizen Efraim Gordon, who was shot to death in front of his aunt's home in Park Heights. He was charged with armed robbery, attempted carjacking, driving the get-away car during the murder and providing the gun used in Gordon's murder., 2022-11-21",
                                    "source" => [
                                        "sourceName" => "Acquire Media Article - d8d47de02d90fe9caf0cbf812f7179b8c49eb05b",
                                        "entityDt" => "2022-11-21",
                                        "format" => "Media",
                                        "headline" => "Suspect pleads guilty to murder of Efraim Gordon; another to be sentenced in December",
                                        "publicationSource" => "Jewish Times (Baltimore, MD)",
                                        "publisher" => "NewsBank",
                                        "sourceKy" => "fc2dca87c2c3ea855d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "ROB",
                                        "subCategory" => "PLE"
                                    ]
                                ],
                                [
                                    "event_desc" => "Baltimore police have charged three teenagers with first-degree murder, alleging that they were involved in the fatal shooting of a 31-year-old Israeli man in Northwest Baltimore last month.William Clinton III are being held without bail, police said.Police said video footage and physical evidence led them to Clinton and the two minors.On the same day, police say, Clinton also stole a vehicle. He is charged with theft and unlawful taking of a motor vehicle, according to online court records.Clinton was also charged with armed robbery and armed carjacking in two separate incidents in 2019. Court records show the cases were remanded to Juvenile Court., 2021-06-05",
                                    "source" => [
                                        "sourceName" => "Acquire Media Article - 9240f69e2ab47badde912f5ff0435e4679af8cad",
                                        "entityDt" => "2021-06-05",
                                        "format" => "Media",
                                        "headline" => "Baltimore police charge three teens with murder after fatal shooting of Israeli man",
                                        "publicationSource" => "Baltimore Sun (MD)",
                                        "publisher" => "Tribune Content Agency",
                                        "sourceKy" => "dbd8d0dbc4b0a6935d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "TFT",
                                        "subCategory" => "CHG"
                                    ]
                                ],
                                [
                                    "event_desc" => "Baltimore police have charged three teenagers with first-degree murder, alleging that they were involved in the fatal shooting of a 31-year-old Israeli man in Northwest Baltimore last month.William Clinton III are being held without bail, police said.Police said video footage and physical evidence led them to Clinton and the two minors.On the same day, police say, Clinton also stole a vehicle. He is charged with theft and unlawful taking of a motor vehicle, according to online court records.Clinton was also charged with armed robbery and armed carjacking in two separate incidents in 2019. Court records show the cases were remanded to Juvenile Court., 2021-06-05",
                                    "source" => [
                                        "sourceName" => "Acquire Media Article - 9240f69e2ab47badde912f5ff0435e4679af8cad",
                                        "entityDt" => "2021-06-05",
                                        "format" => "Media",
                                        "headline" => "Baltimore police charge three teens with murder after fatal shooting of Israeli man",
                                        "publicationSource" => "Baltimore Sun (MD)",
                                        "publisher" => "Tribune Content Agency",
                                        "sourceKy" => "dbd8d0dbc4b0a6935d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "ROB",
                                        "subCategory" => "CHG"
                                    ]
                                ],
                                [
                                    "event_desc" => "Police have charged three teenagers with first-degree murder, alleging that they were involved in the fatal shooting of a 31-year-old Israeli man.  Efraim Gordon was fatally shot multiple times  in what police said appeared to be a robbery. Clinton also stole a vehicle. He is charged with theft and unlawful taking of a motor vehicle., 2021-06-04",
                                    "source" => [
                                        "sourceName" => "Acquire Media Article - b13e505540f466a1b2626dc55e99b69a2042d6e0",
                                        "entityDt" => "2021-06-04",
                                        "format" => "Media",
                                        "headline" => "Baltimore police charge three teens with murder after fatal shooting of Israeli man",
                                        "publicationSource" => "Baltimore Sun (MD)",
                                        "publisher" => "Tribune Content Agency",
                                        "sourceKy" => "213b6fdc12e6b36c5d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "ROB",
                                        "subCategory" => "ACC"
                                    ]
                                ]
                            ],
                            "addresses" => [
                                [
                                    "addr1" => "Park Heights",
                                    "city" => "Baltimore",
                                    "stateProv" => "Maryland",
                                    "countryCode" => "US"
                                ],
                                [
                                    "addr1" => "Glen",
                                    "city" => "Baltimore",
                                    "stateProv" => "Maryland",
                                    "countryCode" => "US"
                                ],
                                [
                                    "addr1" => "3700 block of Fords Lane",
                                    "city" => "Baltimore",
                                    "stateProv" => "Maryland",
                                    "countryCode" => "US"
                                ]
                            ],
                            "attributes" => [
                                [
                                    "code" => "id",
                                    "value" => "R139664439"
                                ]
                            ],
                            "aliases" => [
                                [
                                    "type" => "AKA",
                                    "name" => "William Clinton"
                                ]
                            ],
                            "positions" => [],
                            "relations" => [],
                            "source" => [
                                "sourceName" => "IDMERIT"
                            ]
                        ],
                        [
                            "name" => "Bill Clinton",
                            "id" => 197898851,
                            "dob" => [],
                            "status" => "",
                            "type" => "P",
                            "riskscore" => 55,
                            "matchScore" => 92,
                            "registered_events" => [
                                [
                                    "event_desc" => "A new round of court records from a lawsuit related to the late sex offender Jeffrey Epstein were released Monday, which include photos from an accuser as well as an exhibit that mentions discredited allegations she made about Bill Clinton, Donald Trump, Prince Andrew and Richard Branson.\r\nAt least 17 documents were unsealed. More than 200 documents have been released .The records are part of a defamation lawsuit brought by Virginia Giuffre, an alleged victim of Epstein, against his longtime companion Ghislaine Maxwell that the two settled in 2017. Epstein died by suicide in a Manhattan, New York jail while awaiting trial on federal sex trafficking charges.n those messages, Ransome made allegations that implicated former Presidents Bill Clinton and Donald Trump, Prince Andrew and Richard Branson. She also described alleged videotape evidence she claimed to possess that would back up her allegations but said she could not provide #JeffreyEpsteinList, 2024-01-09",
                                    "source" => [
                                        "sourceName" => "NewsBank Article - 196773781D530CB0",
                                        "sourceURL" => "https://www.whio.com/news/national/discredited-claims/QM674LYVKCIUPNF2BMFVVH3JNI/",
                                        "entityDt" => "2024-01-09",
                                        "format" => "Media",
                                        "headline" => "Discredited claims about Clinton, Trump mentioned in latest batch of Epstein docs",
                                        "publicationSource" => "CBS - 7 WHIO: Web Edition Articles (Dayton, OH)",
                                        "publisher" => "CBS - 7 WHIO: Web Edition Articles (Dayton, OH)",
                                        "sourceKy" => "1bbe71737b6ba8165d3f3d53eb346cc4"
                                    ],
                                    "categoryCodes" => [
                                        "category" => "SEX",
                                        "subCategory" => "ASC"
                                    ]
                                ]
                            ],
                            "addresses" => [
                                [
                                    "city" => "Manhattan",
                                    "stateProv" => "New York",
                                    "countryCode" => "US"
                                ]
                            ],
                            "attributes" => [
                                [
                                    "code" => "id",
                                    "value" => "R144054131"
                                ]
                            ],
                            "aliases" => "",
                            "positions" => [],
                            "relations" => [],
                            "source" => [
                                "sourceName" => "IDMERIT"
                            ]
                        ]
                    ],
                    "message" => "person found.",
                    "transaction_id" => "171292629066192e52a310dgEa2g",
                    "request_id" => "A0001WERWQZ"
                ]),
            ]
        ];

        return response()->json([
            'status_code' => 200,
            'response' => [
                'kyb_res' => $kybRes,
                'aml_res' => $amlRes,
            ]
        ]);
    }

    public function subscribeService(Request $request)
    {
        $cId = $request->kyx_id;
        $getUser = DB::table('kyx_master')->select('id', 'email', 'first_name')->where('id', $cId)->where('activation_status', 1)->where('soft_delete', 0)->first();

        if (!$getUser) {
            return response()->json([
                'status_code' => 201,
                'status' => 'error',
                'message' => 'User not found',
            ]);
        }
        $serviceId = $request->route('service');
        $serviceMap = [
            'aml' => 'IDMaml',
            'kyb' => 'IDMkyb',
            'trust' => 'IDMtrust',
            'social' => 'IDMsocial',
            'scan' => 'IDMscan',
            'kyc' => 'IDMkyc',
            'kyx' => 'IDMkyx',
            'verify' => 'AgeVerify',
            'live' => 'IDMlive',
        ];
        $service = $serviceMap[$serviceId] ?? null;

        if (!$service) {
            return response()->json([
                'status_code' => 201,
                'status' => 'error',
                'message' => 'Something Went to Wrong, Mail not Send.',
            ]);
        }
        Mail::to($getUser->email)->send(new subscriptionMail($getUser->email, $service, $getUser->first_name));
        return response()->json([
            'status_code' => 200,
            'status' => 'success',
            'message' => 'Your Subscription Request Send successfully',
        ]);
    }
}
