<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use GuzzleHttp\Client;

class ChatGPTController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:chatgpt-use', ['only' => ['index', 'ask']]);
    }

    public function index()
    {
        return view('chatgpt.index');
    }

    public function ask(Request $request)
    {
        $prompt = $request->input('prompt'); 
        $response = $this->askToChatGPT($prompt);
        return view('chatgpt.response', ['response' => $response]);
    }

    private function askToChatGPT($prompt)
    {
        usleep(1000000);

        $apiKey = env('OPENAI_API_KEY');
        if (! is_string($apiKey) || $apiKey === '') {
            return response()->json('Missing OPENAI_API_KEY in .env', 422);
        }

        $client = new Client();
        $url = 'https://api.openai.com/v1/chat/completions';
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$apiKey,
        ];
        $body = [
            'model' => 'gpt-3.5-turbo',
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ];
        $response = $client->post($url, [
            'headers' => $headers, 
            'json' => $body,
        ]);
        $result = json_decode($response->getBody(), true);
        return response()->json($result['choices'][0]['message']['content']);
    }
}



