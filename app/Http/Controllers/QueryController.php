<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use GuzzleHttp\Client;

class QueryController extends Controller
{
    // Main query handler - sends prompt to OpenAI, calls connectors based on returned tool call,
    // stores ephemeral data in cache, asks OpenAI to analyze and return chartSpec & narrative.
    public function handleQuery(Request $request)
    {
        $user = $request->user();
        $queryText = $request->input('query');
        $sessionId = $request->session()->getId() ?? 'session_' . $user->id;

        // 1) Ask LLM to produce a function call (tool) for fetching data
        $initialPrompt = [
            ['role'=>'system', 'content'=>"You are an analytics assistant. Given a user query, determine which connected provider to call and return a JSON with 'tool' and 'args' fields. If no external call needed, return tool=null."],
            ['role'=>'user', 'content'=>$queryText]
        ];

        $llmToolResponse = $this->callOpenAI($initialPrompt, 400);

        // Try to decode JSON from model (best-effort)
        $toolCall = $this->extractJson($llmToolResponse) ?? null;

        if(!$toolCall || empty($toolCall['tool'])) {
            // fallback - return mock
            return response()->json([
                'query' => $queryText,
                'chartSpec' => $this->mockChart(),
                'narrative' => 'LLM did not return a tool call. This is a mock response.',
                'recommendations' => ['Connect a provider and try again.']
            ]);
        }

        // 2) Based on tool, call connector (only facebook example shown)
        $provider = $toolCall['tool'];
        $args = $toolCall['args'] ?? [];

        $data = [];
        if($provider === 'fetch_facebook_ads') {
            // call connector endpoint or internal service - assume we have a route to fetch
            // Here we make an internal HTTP call to our own API (you may refactor to service class)
            $client = new Client();
            // Example: call internal API (protected) - requires user's token; in production use service layer
            $response = $client->post(url('/api/connect/facebook/test'), [
                'json' => ['args' => $args, 'session' => $sessionId],
                'headers' => ['Accept' => 'application/json']
            ]);
            $data = json_decode((string)$response->getBody(), true);
        }

        // 3) Store data ephemeral in cache with TTL 30 minutes
        Cache::put("session:{$sessionId}:last_data", $data, now()->addMinutes(30));

        // 4) Ask LLM to analyze the (aggregated) data and return chartSpec, narrative and recommendations.
        $analysisPrompt = [
            ['role'=>'system', 'content'=>"You are an analytics assistant that returns a strict JSON with fields: chartSpec, narrative, recommendations. chartSpec must be a valid ECharts option object."],
            ['role'=>'user', 'content'=>"Analyze this data and return JSON: " . json_encode($data)]
        ];

        $analysisResponse = $this->callOpenAI($analysisPrompt, 1200);
        $analysisJson = $this->extractJson($analysisResponse) ?? null;

        if(!$analysisJson) {
            return response()->json([
                'query' => $queryText,
                'chartSpec' => $this->mockChart(),
                'narrative' => 'LLM analysis failed to return JSON. This is a mock response.',
                'recommendations' => []
            ]);
        }

        return response()->json([
            'query' => $queryText,
            'chartSpec' => $analysisJson['chartSpec'] ?? $this->mockChart(),
            'narrative' => $analysisJson['narrative'] ?? 'No narrative returned.',
            'recommendations' => $analysisJson['recommendations'] ?? []
        ]);
    }

    private function callOpenAI(array $messages, $maxTokens=500)
    {
        $apiKey = env('OPENAI_API_KEY');
        $client = new Client(['base_uri'=>'https://api.openai.com/']);
        try {
            $resp = $client->post('v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json'
                ],
                'json' => [
                    'model' => 'gpt-4o-mini', // adjust model name as needed
                    'messages' => $messages,
                    'max_tokens' => $maxTokens,
                    'temperature' => 0.2
                ]
            ]);
            $body = json_decode((string)$resp->getBody(), true);
            if(isset($body['choices'][0]['message']['content'])) {
                return $body['choices'][0]['message']['content'];
            }
        } catch(\Exception $e) {
            // log and return null
            \Log::error('OpenAI call failed: ' . $e->getMessage());
        }
        return null;
    }

    private function extractJson($text)
    {
        if(!$text) return null;
        // extract first JSON substring
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if($start === false || $end === false) return null;
        $jsonStr = substr($text, $start, $end - $start + 1);
        $decoded = json_decode($jsonStr, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function mockChart()
    {
        return [
            "title" => ["text" => "Sample Data Chart"],
            "tooltip" => new \stdClass(),
            "xAxis" => ["data" => ["Region A", "Region B", "Region C"]],
            "yAxis" => [new \stdClass()],
            "series" => [["type"=>"bar","data"=>[150,320,280]]]
        ];
    }
}
