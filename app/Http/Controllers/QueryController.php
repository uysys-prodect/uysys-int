<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class QueryController extends Controller
{
    public function handleQuery(Request $request)
    {
        $query = $request->input('query');

        // TEMPORARY MOCK (we will replace with real LLM later)
        $sampleChart = [
            "title" => [
                "text" => "Sample Data Chart"
            ],
            "tooltip" => [],
            "xAxis" => [
                "data" => ["Region A", "Region B", "Region C"]
            ],
            "yAxis" => [],
            "series" => [
                [
                    "type" => "bar",
                    "data" => [150, 320, 280]
                ]
            ]
        ];

        return response()->json([
            "query" => $query,
            "chartSpec" => $sampleChart,
            "narrative" => "This is a sample response. The real AI analysis will appear here.",
            "recommendations" => [
                "Once Facebook Ads is connected, the system will give real insights.",
                "Ask any question about performance or regions."
            ]
        ]);
    }
}
