<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SaftyTrigger;
use App\Models\User;
use App\Models\Settings;
use App\Services\FirebaseService;
use App\Services\FirebasePushNotificationService;
use Illuminate\Support\Facades\DB;

class SendSaftNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-saft-notification {trigger_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $sos_trigger_id = $this->argument('trigger_id');
        $sosTrigger = SaftyTrigger::with(['user', 'alert','convey','convey.members','convey.members.user'])->find($sos_trigger_id);

        if (!$sosTrigger) {
            $this->error('Safty trigger not found');
            return;
        }

        $triggerUser = $sosTrigger->user;
        if (!$triggerUser) {
            $this->error('Trigger user not found');
            return;
        }
        if($sosTrigger->convey && $sosTrigger->convey->members->count() > 0){
            $this->info('Sending notifications to convey members...');
            $notification_id = time();
            $alertType = $sosTrigger->alert ? $sosTrigger->alert->key : 'Emergency';
            $alertIcon = $sosTrigger->alert && !empty($sosTrigger->alert->icon) ? $sosTrigger->alert->icon : '';
            foreach($sosTrigger->convey->members as $member){
                if($member->user && $member->user->id != $triggerUser->id){
                    $this->sendNotificationToUser($member->user, $triggerUser, $sosTrigger, $alertType, $notification_id,$alertIcon);
                    $notification_id++;
                }
            }
            $this->info('SOS notifications sent to convey members.');
            return;
        }

        // Get notification radius from settings
        $settings = Settings::getInstance();
        $notificationRadius = floatval($settings->notification_radius ?? 5); // Default 5 KM

        $this->info("Finding users within {$notificationRadius} KM radius...");

        // Get nearby users query using Haversine formula
        $nearbyUsersQuery = $this->getNearbyUsers(
            $sosTrigger->latitude,
            $sosTrigger->longitude,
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
        $alertType = $sosTrigger->alert ? $sosTrigger->alert->key : 'Bad Driver';
        $alertIcon = $sosTrigger->alert && !empty($sosTrigger->alert->icon) ? $sosTrigger->alert->icon : '';
        
        // Send notifications to all nearby users in chunks to reduce memory usage
        $nearbyUsersQuery->chunkById(50, function($users) use (&$notification_id, $triggerUser, $sosTrigger, $alertType,$alertIcon) {
            foreach ($users as $user) {
                $this->sendNotificationToUser($user, $triggerUser, $sosTrigger, $alertType, $notification_id, $alertIcon);
                $notification_id++;
            }
        });

        $this->info('Safty notifications sent to ' . $totalNearby . ' nearby users.');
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
     * @param SOSTrigger $sosTrigger
     * @param string $alertType
     * @param int $notification_id
     */
    private function sendNotificationToUser($user, $triggerUser, $sosTrigger, $alertType, $notification_id,$alertIcon)
    {
        $ntype = 'safty_alert';
        $title = "🚨 Safty Alert: {$alertType}";
        $description = "{$triggerUser->name} has triggered an Safty alert nearby";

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
                "safty_trigger_id" => (string) $sosTrigger->id,
                "trigger_user_id" => (string) $triggerUser->id,
                "trigger_user_name" => $triggerUser->name,
                "alert_id" => (string) $sosTrigger->alert_id,
                'plate_number'=>(string)$sosTrigger->plate_number,
                "type" => $sosTrigger->type,
                "alert_type" => $alertType,
                "alert_icon" => $alertIcon,
                "latitude" => $sosTrigger->latitude,
                "longitude" => $sosTrigger->longitude,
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
                        "safty_trigger_id" => (string) $sosTrigger->id,
                        "trigger_user_id" => (string) $triggerUser->id,
                        "trigger_user_name" => $triggerUser->name,
                        "alert_id" => (string) $sosTrigger->alert_id,
                        "type" => $sosTrigger->type,
                        'plate_number'=>(string)$sosTrigger->plate_number,
                        "alert_type" => $alertType,
                        "alert_icon" => $alertIcon,
                        "latitude" => $sosTrigger->latitude,
                        "longitude" => $sosTrigger->longitude,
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
