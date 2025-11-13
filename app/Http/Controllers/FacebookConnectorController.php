<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use App\Models\Connection;
use Illuminate\Support\Facades\Crypt;
use GuzzleHttp\Client;

class FacebookConnectorController extends Controller
{
    public function redirect(Request $request)
    {
        // redirect user to Facebook OAuth
        return Socialite::driver('facebook')
            ->scopes(['ads_read','ads_management','business_management'])
            ->redirect();
    }

    public function callback(Request $request)
    {
        $fbUser = Socialite::driver('facebook')->user();

        // store encrypted token and basic meta
        $conn = Connection::updateOrCreate(
            ['user_id' => $request->user()->id, 'provider' => 'facebook', 'provider_account_id' => $fbUser->id],
            [
                'label' => 'Facebook - ' . $fbUser->name,
                'encrypted_token' => Crypt::encryptString(json_encode([
                    'access_token' => $fbUser->token,
                    'refresh_token' => $fbUser->refreshToken ?? null,
                    'expires_in' => $fbUser->expiresIn ?? null
                ])),
                'meta' => json_encode(['name' => $fbUser->name])
            ]
        );

        return redirect('/'); // redirect to frontend app; adjust as needed
    }

    public function testConnection(Request $request)
    {
        // For demo: fetch basic ads insights using stored token
        $user = $request->user();
        $conn = Connection::where('user_id', $user->id)->where('provider', 'facebook')->first();
        if(!$conn) {
            return response()->json(['error' => 'No facebook connection found'], 404);
        }

        $tokenJson = Crypt::decryptString($conn->encrypted_token);
        $tokens = json_decode($tokenJson, true);
        $accessToken = $tokens['access_token'] ?? null;
        if(!$accessToken) {
            return response()->json(['error' => 'No access token'], 400);
        }

        // Example fetch - replace {ad_account_id} with appropriate id in real implementation
        $client = new Client();
        try {
            $res = $client->get('https://graph.facebook.com/v17.0/me', [
                'query' => ['access_token' => $accessToken]
            ]);
            $body = json_decode((string)$res->getBody(), true);
            // return a simple sample structure for LLM consumption
            return response()->json([
                'success' => true,
                'sample' => ['account_info' => $body]
            ]);
        } catch(\Exception $e) {
            return response()->json(['error' => 'Facebook API call failed: ' . $e->getMessage()], 500);
        }
    }
}
