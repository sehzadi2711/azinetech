<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Elastic\Elasticsearch\ClientBuilder;
use Faker\Factory as FakerFactory;

class ElasticSearchController extends Controller {

    public function testElastic(Request $request)
    {
        $elasticsearch = app('elasticsearch');
        $params = [
            'index' => 'rin2',  
            'id'    => '2',    
            'body'  => [
                'title' => 'First Test Code',
                'des'   => 'xyz'
            ]
        ];
        $response = $elasticsearch->index($params);
        if (isset($response['result']) && $response['result'] == 'created') {
            $insertedDocument = $elasticsearch->get([
                'index' => 'my_index',
                'id'    => 'my_id'
            ]);

            return response()->json([
                'message' => 'Document indexed successfully',
                'inserted_document' => $insertedDocument['_source']
            ]);
        } else {
            return response()->json(['error' => 'Failed to index document', 'response' => $response]);
        }
    }
    public function testDataInsert(Request $request)
    {
        $elasticsearch = app('elasticsearch');
        $data = DB::table('kyx_logs_sandbox')->get();
        $dataArray = $data->toArray();
        foreach ($dataArray as $record) {
            $recordArray = (array) $record;

            $params = [
                'index' => 'idmkyx_1',  
                'id'    => $recordArray['id'], 
                'body'  => $recordArray
            ];

            $response = $elasticsearch->index($params);
        }
        return response()->json(['message' => 'Data indexed successfully']);
    }
    public function getDataByIndexName(Request $request)
    {
        $elasticsearch = app('elasticsearch');
        $getParams = [
            'index' => 'idmkyx_1',  
            'id'    => '8',     
        ];
        $getResponse = $elasticsearch->get($getParams);
        return response()->json([
            'message' => 'Document indexed and retrieved successfully',
            'retrieved_document' => $getResponse['_source']
        ]);
    }
    public function getDataBySearchReqId(Request $request)
    {
        ini_set('max_execution_time', -1); 
        $elasticsearch = app('elasticsearch');
        $params = ['index' => 'idmkyx_1'];
        if ($elasticsearch->indices()->exists($params)) {
            $elasticsearch->indices()->delete($params);
        }
        $params = [
            'index' => 'idmkyx_1',
            'body'  => [
                'settings' => [
                    'number_of_shards' => 1,
                    'number_of_replicas' => 0
                ],
                'mappings' => [
                    'properties' => [
                        'trans_id' => [
                            'type' => 'text'
                        ],
                        'request_id' => [
                            'type' => 'text'
                        ],
                        'service' => [
                            'type' => 'keyword'
                        ],
                        'user_id' => [
                            'type' => 'text'
                        ],
                        'customer_id' => [
                            'type' => 'text'
                        ],
                        'request_at' => [
                            'type' => 'date'
                        ],
                        'trans_status' => [
                            'type' => 'keyword'
                        ]
                    ]
                ]
            ]
        ];
        $elasticsearch->indices()->create($params);

        $data = DB::table('kyx_logs_sandbox')->orderBy('request_at', 'desc')->limit(26000)->get();
        $dataArray = $data->toArray();

        foreach ($dataArray as $record) {
            $recordArray = (array) $record;
            if (isset($recordArray['request_at'])) {
                $recordArray['request_at'] = Carbon::parse($recordArray['request_at'])->toIso8601String();
            }
            $params = [
                'index' => 'idmkyx_1',  
                'id'    => $recordArray['id'], 
                'body'  => $recordArray
            ];

            $elasticsearch->index($params);
        }
        return response()->json(['message' => 'Data indexed successfully']);
    }
    public function getDataBySearch(Request $request)
    {
        $elasticsearch = app('elasticsearch');
        $query = [
            'bool' => [
                'must' => [],
                'filter' => []
            ]
        ];
        if ($request->has('service')) {
            $query['bool']['filter'][] = [
                'term' => [
                    'service' => $request->input('service')
                ]
            ];
        }
        if ($request->has('trans_status')) {
            $query['bool']['filter'][] = [
                'term' => [
                    'trans_status' => $request->input('trans_status')
                ]
            ];
        }
    
        if ($request->has('start_date') && $request->has('end_date')) {
            $query['bool']['filter'][] = [
                'range' => [
                    'request_at' => [
                        'gte' => $request->input('start_date'),
                        'lte' => $request->input('end_date')
                    ]
                ]
            ];
        }
        if ($request->has('trans_id')) {
            $query['bool']['must'][] = [
                'match' => [
                    'trans_id' => $request->input('trans_id')
                ]
            ];
        }
        if ($request->has('request_id')) {
            $query['bool']['must'][] = [
                'match' => [
                    'request_id' => $request->input('request_id')
                ]
            ];
        }
        if ($request->has('customer_id')) {
            $query['bool']['must'][] = [
                'match' => [
                    'customer_id' => $request->input('customer_id')
                ]
            ];
        }
        if ($request->has('user_id')) {
            $query['bool']['must'][] = [
                'match' => [
                    'user_id' => $request->input('user_id')
                ]
            ];
        }
        $batchSize = 10000;
        $allHits = []; 
        for ($i = 0; $i < 2; $i++) {
            $params = [
                'index' => 'idmkyx_1',
                'body'  => [
                    'size' => $i * $batchSize,
                    'sort' => [
                        'request_at' => 'desc'
                    ],
                    'query' => $query
                ]
            ];
            $response = $elasticsearch->search($params);
            $hits = $response['hits']['hits'];
            foreach ($hits as $hit) {
                $allHits[] = $hit;
            }
        }
        return response()->json($allHits);
    }
    // public function InsertRecordinDB(Request $request)
    // {
    //     ini_set('max_execution_time', 1000); 
    //     $faker = FakerFactory::create();
    //     $id = 22705;

    //     for ($i = 0; $i < 25000; $i++) {
    //         $transId = $this->generateTransId($faker);
    //         $record = [
    //             'id' => ++$id,
    //             'request_id' => $faker->randomElement(['0001TestDev', '001Test_QA', '123456']),
    //             'trans_id' => $transId,
    //             'customer_id' => 2,
    //             'user_id' => 1,
    //             'service' => $faker->randomElement(['kyb', 'kyc', 'aml','trust','social']),
    //             'trans_status' => $faker->randomElement(['success', 'warning']),
    //             'request_at' => $faker->dateTimeThisYear->format('Y-m-d H:i:s'),
    //         ];
    //         DB::table('kyx_logs_sandbox')->insert($record);
    //         $i++;
    //         if ($i % 1000 == 0) {
    //             echo 'Inserted successfully ' . ($i + 1) . ' records<br>';
    //         }
    //     }
    //     return response()->json(['message' => 'Data generated and inserted successfully']);
    // }
    // private function generateTransId($faker)
    // {
    //     $part1 = $faker->randomNumber(9, true);
    //     $part2 = $faker->regexify('[a-z0-9]{12}');
    //     $part3 = $faker->regexify('[A-Z]{2}');
    //     return $part1 . $part2 . $part3;
    // }
}