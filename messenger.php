<?php

require_once 'vendor/autoload.php'; 

use BotMan\BotMan\BotMan;
use BotMan\BotMan\BotManFactory;
use BotMan\BotMan\Drivers\DriverManager;

// Important Variables
$page_id = '';
$verification_token = '';
$access_token = '';

// Messenger API URL
$url = 'https://graph.facebook.com/v20.0/'.$page_id.'/messages?access_token='.$access_token;

// Initialize Guzzle
$client = new GuzzleHttp\Client();

// For Conditions
$mode = $_GET['mode'];

if($mode == "botman"){
    // Botman Config
    $config = [
        // Your driver-specific configuration
        'facebook' => [
            'token' => $page_id,
            'app_secret' => $access_token,
            'verification'=> $verification_token,
        ]
    ];

    // Load facebook driver
    DriverManager::loadDriver(\BotMan\Drivers\Facebook\FacebookDriver::class);

    // Create BotMan instance
    $botman = BotManFactory::create($config);

    try{
        $botman->hears('hello', function (BotMan $bot) {
            $bot->reply('Hello yourself.');
        });

        // Start listening
        $botman->listen();
    }
    catch (\Exception $e){
        $botman->reply('Oops! Something went wrong. Please try again later.');
        // echo $e;
    }
}
else if($mode == "info") {
    // https://developers.facebook.com/docs/messenger-platform/conversations/
    $user_id = '';
    $conversation_id = '';

    $message_id_1 = "";
    $message_id_2 = "";

    // Get ALL Conversations
    // $url_info = 'https://graph.facebook.com/v20.0/'.$page_id.'/conversations?&access_token='.$access_token;

    // Get conversations with specific user (based on PSID)
    // $url_info = 'https://graph.facebook.com/v20.0/'.$page_id.'/conversations?platform=MESSENGER&user_id='.$user_id.'&access_token='.$access_token;
    
    // Get messages based on conversation ID
    // $url_info = 'https://graph.facebook.com/v20.0/'.$conversation_id.'/?fields=messages&access_token='.$access_token;
    
    // Get information on message
    $url_info = 'https://graph.facebook.com/v20.0/'.$message_id_2.'/?fields=id,created_time,from,to,message&access_token='.$access_token;

    try {
        $res = $client->request('GET', $url_info);

        echo $res->getStatusCode();
        echo "<br>";
        echo $res->getHeader('content-type')[0];
        echo "<br>";
        echo $res->getBody();
    }
    catch (\GuzzleHttp\Exception\BadResponseException $e){
        echo $e->getResponse()->getBody()->getContents();
    }
}
else if($mode == "message") {
    $recipient_id = '';

    $message = "Hello. Testing.";

    try {
        $res = $client->request('POST', $url,[
            'headers' => ['Content-type: application/x-www-form-urlencoded'],
            'form_params' => [
                'recipient' => ['id' => $recipient_id],
                'messaging_type' => 'RESPONSE',
                'message' => ['text' => $message]
            ],
            'timeout' => 20, // Response timeout
            'connect_timeout' => 20, // Connection timeout
        ]);

        echo $res->getStatusCode();
        echo "<br>";
        echo $res->getHeader('content-type')[0];
        echo "<br>";
        echo $res->getBody();
    }
    catch (\GuzzleHttp\Exception\BadResponseException $e){
        echo $e->getResponse()->getBody()->getContents();
    }
}
else {
    // Facebook API Verification
    $mode = $_GET['hub_mode'];
    $challenge = $_GET['hub_challenge'];
    $verify_token = $_GET['hub_verify_token'];

    if ($verify_token == $verification_token){
        echo $challenge;
        exit();
    }

    // Get API Response from FB
    $response = file_get_contents('php://input');
    file_put_contents('log.txt', $response);

    // Save response values in text files
    $response = json_decode($response, true);
    $message = $response['entry'][0]['messaging'][0]['message']['text'];
    $recipient_id = $response['entry'][0]['messaging'][0]['sender']['id'];
    file_put_contents('sender.txt', $recipient_id);

    if(strpos($message, "Hello") !== false) {
        $reply_message = "You have typed: Hello. Hello to you too!!!";
    }
    else if(strpos($message, "Help") !== false) {
        $reply_message = "Good day! Please refer to our help desk for assistance. Thank you!";
    }
    else if(strpos($message, "Test") !== false) {
        $reply_message = "Test message...";
    }
    else {
        $reply_message = "Typed: \"".$message."\".";
    }

    // SEND POST REQUEST
    try {
        if($message != ""){
            $res = $client->request('POST', $url,[
                'headers' => [
                    'Content-type: application/x-www-form-urlencoded',
                    'X-PHP-Response-Code' => 200
                ],
                'form_params' => [
                    'recipient' => ['id' => $recipient_id],
                    'message' => ['text' => $reply_message],
                    'messaging_type' => 'RESPONSE'
                ],
                'timeout' => 20, // Response timeout
                'connect_timeout' => 20, // Connection timeout
            ]);
    
            return $res->getStatusCode();
        }
    }
    catch (\GuzzleHttp\Exception\BadResponseException $e){
        file_put_contents('logs/error.txt', $e->getResponse()->getBody()->getContents());
        return $e->getResponse()->getBody()->getContents();
    }
}

?>
