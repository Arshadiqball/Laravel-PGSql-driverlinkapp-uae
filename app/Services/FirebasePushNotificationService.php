<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\RequestException;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FirebasePushNotificationService
{
    protected $firebaseAuthService;
    protected $httpClient;
    protected $messaging;

    public function __construct(FirebaseAuthService $firebaseAuthService)
    {
        $this->firebaseAuthService = $firebaseAuthService;
        $this->httpClient = new Client();
        $factory = (new Factory)
            ->withServiceAccount(base_path(env('FIREBASE_CREDENTIALS')));
            
        $this->messaging = $factory->createMessaging();
    }

    public function sendNotification($targetToken, $title, $body)
    {
        try {
            \Log::info($title);
            $accessToken = $this->firebaseAuthService->getAccessToken();
            
            $response = $this->httpClient->post('https://fcm.googleapis.com/v1/projects/'.env('FIREBASE_PROJECT_ID').'/messages:send', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'message' => [
                        'token' => $targetToken,
                        'notification' => $title,
                        'data'=>$body,
                        'apns' => [
                            'headers' => [
                                'apns-priority' => '10', // Ensure high priority
                            ],
                            'payload' => [
                                'aps' => [
                                    'content-available' => 1, // Ensures background notification
                                ],
                            ],
                        ],
                    ],
                ],
            ]);
           // printr($response->getBody()->getContents());
            return $response->getBody()->getContents();
        } 
        catch (ClientException $e) {
            // Handle ClientException (e.g., 4xx errors)
            // $response = $e->getResponse();
            \Log::info($e->getMessage());
            // echo "Client error: " . $response->getBody()->getContents();
            return '';//$e->getResponse().$e->getLine();
        } catch (RequestException $e) {
            // Handle other Request exceptions (e.g., network issues)
            //echo "Request error: " . $e->getMessage();
            return null;
        } catch (\Exception $e) {
            // Catch any other unexpected errors
            //echo "Unexpected error: " . $e->getMessage();
            return null;
        }
    }
    
    public function sendNotificationToTokens($tokens, $notification, $data = [])
    {
        try {
            $message = CloudMessage::new()
                ->withNotification(Notification::create($notification['title'], $notification['body']))
                ->withData($data);
                
            $result = $this->messaging->sendMulticast($message, $tokens);
            return ['success' => true, 'result' => $result];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    public function subscribeToTopic(array $tokens, $topic)
    {
        try {
            $accessToken = $this->firebaseAuthService->getAccessToken();
    
            // Split tokens into batches of 1000
            $tokenChunks = array_chunk($tokens, 1000);
    
            foreach ($tokenChunks as $chunk) {
                $response = $this->httpClient->post("https://iid.googleapis.com/iid/v1:batchAdd", [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                        'Content-Type' => 'application/json',
                    ],
                    'json' => [
                        'to' => '/topics/' . $topic,
                        'registration_tokens' => $chunk,
                    ],
                ]);
    
                $result = json_decode($response->getBody()->getContents(), true);
    
                // Handle errors if some tokens fail
                if (isset($result['error'])) {
                    \Log::error("FCM Subscription Error: " . json_encode($result));
                }
            }
    
            return ['success' => true, 'message' => 'Tokens successfully subscribed to topic'];
        } 
        catch (\Exception $e) {
            return ['error' => 'Subscription failed: ' . $e->getMessage()];
        }
    }
    
    public function sendNotificationToTopic($topic, $title, $body)
    {
        try {
            $accessToken = $this->firebaseAuthService->getAccessToken();
    
            $response = $this->httpClient->post('https://fcm.googleapis.com/v1/projects/' . env('FIREBASE_PROJECT_ID') . '/messages:send', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'message' => [
                        'topic' => $topic,
                        'notification' => [
                            'title' => $title['title'],
                            'body' => $title['body'],
                        ],
                        'data' => convert_all_elements_to_string($body),
                        'android' => [
                            'priority' => 'high',
                        ],
                        'apns' => [
                            'headers' => [
                                'apns-priority' => '10',
                            ],
                            'payload' => [
                                'aps' => [
                                    'content-available' => 1,
                                ],
                            ],
                        ],
                    ],
                ],
            ]);
    
            return json_decode($response->getBody()->getContents(), true);
        } 
        catch (\Exception $e) {
            return ['error' => 'Notification failed: ' . $e->getMessage()];
        }
    }
    
    public function unsubscribeFromTopic(array $tokens, $topic)
    {
        try {
            $accessToken = $this->firebaseAuthService->getAccessToken();
    
            // Split tokens into batches of 1000
            $tokenChunks = array_chunk($tokens, 1000);
    
            foreach ($tokenChunks as $chunk) {
                $response = $this->httpClient->post("https://iid.googleapis.com/iid/v1:batchRemove", [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                        'Content-Type' => 'application/json',
                    ],
                    'json' => [
                        'to' => '/topics/' . $topic,
                        'registration_tokens' => $chunk,
                    ],
                ]);
    
                $result = json_decode($response->getBody()->getContents(), true);
    
                // Handle errors if some tokens fail
                if (isset($result['error'])) {
                    \Log::error("FCM Unsubscribe Error: " . json_encode($result));
                }
            }
    
            return ['success' => true, 'message' => 'Tokens successfully unsubscribed from topic'];
        } 
        catch (\Exception $e) {
            return ['error' => 'Unsubscription failed: ' . $e->getMessage()];
        }
    }





    public function sendNotificationsss($targetToken, $title, $body)
    {
        try {
            $accessToken = $this->firebaseAuthService->getAccessToken();
            
            // Prepare the Firebase Cloud Messaging API request
            $response = $this->httpClient->post('https://fcm.googleapis.com/v1/projects/'.env('FIREBASE_PROJECT_ID').'/messages:send', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'message' => [
                        'token' => $targetToken,
                        'notification' => [
                            'title' => "test",
                            'body' => "desc",
                        ],
                    ],
                ],
            ]);
            printr($response); exit;
            
            $resp= $response->getBody()->getContents();
            printr(json_decode($resp));
        } catch (RequestException $e) {
            printr($e->getMessage());
            // Handle exceptions, e.g., log errors or throw a custom exception
            return null; // Or handle differently based on your application's needs
        }
    }

    public function sendNotificationOld($targetToken, $title, $body)
    {
        $accessToken = $this->authService->getAccessToken();

        $client = new Client();
        $response = $client->post('https://fcm.googleapis.com/v1/projects/'.env('FIREBASE_PROJECT_ID').'/messages:send', [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'message' => [
                    'token' => $targetToken,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                ],
            ],
        ]);

        return $response->getBody()->getContents();
    }
}