<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BroadcastingTrigger;
use App\Models\User;
use App\Models\Settings;
use App\Services\FirebaseService;
use App\Services\FirebasePushNotificationService;
use Illuminate\Support\Facades\DB;

class SendBroadcastingNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-broadcasting-notification {broadcasting_trigger_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send Broadcasting notification to all users within the notification radius';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $broadcasting_trigger_id = $this->argument('broadcasting_trigger_id');
        $broadcastingTrigger = BroadcastingTrigger::with(['user', 'alert'])->find($broadcasting_trigger_id);

        if (!$broadcastingTrigger) {
            $this->error('Broadcasting trigger not found');
            return;
        }

        $triggerUser = $broadcastingTrigger->user;
        if (!$triggerUser) {
            $this->error('Trigger user not found');
            return;
        }

        // Get notification radius from settings
        $settings = Settings::getInstance();
        $notificationRadius = floatval($settings->notification_radius ?? 5); // Default 5 KM

        $this->info("Finding users within {$notificationRadius} KM radius...");

        // Get nearby users query using Haversine formula
        $nearbyUsersQuery = $this->getNearbyUsers(
            $broadcastingTrigger->latitude,
            $broadcastingTrigger->longitude,
            $notificationRadius,
            $triggerUser->id
        );

        $totalNearby = $nearbyUsersQuery->count();
        if ($totalNearby === 0) {
            $this->info('No users found within the notification radius');
            return;
        }

        $this->info('Found ' . $totalNearby . ' users within radius');

        $notification_id = time();
        $alertType = $broadcastingTrigger->alert ? $broadcastingTrigger->alert->key : 'Broadcast';
        $alertIcon = $broadcastingTrigger->alert && !empty($broadcastingTrigger->alert->icon) ? $broadcastingTrigger->alert->icon : '';
        
        // Send notifications to all nearby users in chunks to reduce memory usage
        $nearbyUsersQuery->chunkById(50, function($users) use (&$notification_id, $triggerUser, $broadcastingTrigger, $alertType,$alertIcon) {
            foreach ($users as $user) {
                $this->sendNotificationToUser($user, $triggerUser, $broadcastingTrigger, $alertType, $notification_id, $alertIcon);
                $notification_id++;
            }
        });

        $this->info('Broadcasting notifications sent to ' . $totalNearby . ' nearby users.');
    }

    /**
     * Get nearby users using Haversine formula
     *
     * @param string $latitude
     * @param string $longitude
     * @param float $radius in kilometers
     * @param int $excludeUserId
     * @return \Illuminate\Support\Collection
     */
    private function getNearbyUsers($latitude, $longitude, $radius, $excludeUserId)
    {
        $lat = floatval($latitude);
        $lng = floatval($longitude);

        // Haversine formula to calculate distance in kilometers (use parameter binding)
        $haversine = '( 6371 * acos( cos( radians(?) ) * cos( radians( CAST(latitude AS DECIMAL(10,8)) ) ) * cos( radians( CAST(longitude AS DECIMAL(11,8)) ) - radians(?) ) + sin( radians(?) ) * sin( radians( CAST(latitude AS DECIMAL(10,8)) ) ) ) )';

        $users = User::select('*')
            ->selectRaw("{$haversine} AS distance", [$lat, $lng, $lat])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereRaw("trim(latitude) <> ''")
            ->whereRaw("trim(longitude) <> ''")
            ->where('id', '!=', $excludeUserId)
            ->where('active', 1) // Only active users
            ->whereRaw("{$haversine} <= ?", [$lat, $lng, $lat, $radius])
            ->orderBy('distance', 'asc');

        return $users; // Return query builder, not executed collection
    }

    /**
     * Send notification to a single user
     *
     * @param User $user
     * @param User $triggerUser
     * @param BroadcastingTrigger $broadcastingTrigger
     * @param string $alertType
     * @param int $notification_id
     */
    private function sendNotificationToUser($user, $triggerUser, $broadcastingTrigger, $alertType, $notification_id,$alertIcon)
    {
        $ntype = 'broadcasting_alert';
        $title = "📢 Broadcasting Alert: {$alertType}";
        $description = "{$triggerUser->name} has shared a broadcasting alert in your area.";

        // Firebase Realtime Notification
        $firebaseService = app(FirebaseService::class);
        $database = $firebaseService->getDatabase();
        
        if (!empty($user->firebase_user_key)) {
            $notification_data = [];
            $notification_data["Nottifications/" . $user->firebase_user_key . "/" . $notification_id] = [
                "title" => $title,
                "description" => $description,
                "notificationType" => $ntype,
                "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                "broadcasting_trigger_id" => (string) $broadcastingTrigger->id,
                "trigger_user_id" => (string) $triggerUser->id,
                "trigger_user_name" => $triggerUser->name,
                "alert_id" => (string) $broadcastingTrigger->alert_id,
                "alert_type" => $alertType,
                "alert_icon" => $alertIcon,
                "latitude" => $broadcastingTrigger->latitude,
                "longitude" => $broadcastingTrigger->longitude,
                "user_id" => (string) $user->id,
                "imageURL" => $triggerUser->profile_picture ?? '',
                "read" => "0",
                "seen" => "0",
            ];
            
            try {
                $database->getReference()->update($notification_data);
            } catch (\Exception $e) {
                $this->error('Firebase notification failed for user ' . $user->id . ': ' . $e->getMessage());
            }
        }

        // Push Notification
        if (!empty($user->user_device_token)) {
            $notificationService = app(FirebasePushNotificationService::class);
            
            try {
                $notificationService->sendNotification(
                    $user->user_device_token,
                    [
                        "title" => $title,
                        "body" => $description
                    ],
                    [
                        "type" => $ntype,
                        "notificationID" => (string)$notification_id,
                        "broadcasting_trigger_id" => (string) $broadcastingTrigger->id,
                        "trigger_user_id" => (string) $triggerUser->id,
                        "trigger_user_name" => $triggerUser->name,
                        "alert_id" => (string) $broadcastingTrigger->alert_id,
                        "alert_type" => $alertType,
                        "alert_icon" => $alertIcon,
                        "latitude" => $broadcastingTrigger->latitude,
                        "longitude" => $broadcastingTrigger->longitude,
                        "user_id" => (string) $user->id,
                        "imageURL" => $triggerUser->profile_picture ?? "",
                    ]
                );
            } catch (\Exception $e) {
                $this->error('Push notification failed for user ' . $user->id . ': ' . $e->getMessage());
            }
        }

        $this->info('Notification sent to user: ' . $user->name . ' (ID: ' . $user->id . ')');
    }
}
