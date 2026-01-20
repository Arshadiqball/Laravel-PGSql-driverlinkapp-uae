<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\FirebaseService;
use App\Services\FirebasePushNotificationService;

class SendTaggedIssueResolvedNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-tagged-issue-resolved-notification {order_item_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send notification to seller and buyer when a tagged issue is resolved';

    public function handle()
    {
        $order_item_id = $this->argument('order_item_id');
        $orderItem = OrderItem::with(['product', 'seller', 'order.user'])->find($order_item_id);

        if (!$orderItem) {
            $this->error('Order item not found');
            return;
        }

        $seller = $orderItem->seller;
        $product = $orderItem->product;
        $buyer = $orderItem->order ? $orderItem->order->user : null;

        if (!$seller) {
            $this->error('Seller not found');
            return;
        }

        if (!$buyer) {
            $this->error('Buyer not found');
            return;
        }

        if (!$product) {
            $this->error('Product not found');
            return;
        }

        $notification_id = time();

        // Send notification to seller
        $this->sendNotificationToSeller($seller, $product, $orderItem, $notification_id);

        // Send notification to buyer
        $this->sendNotificationToBuyer($buyer, $product, $orderItem, $notification_id);

        $this->info('Tagged issue resolved notifications sent to seller and buyer.');
    }

    private function sendNotificationToSeller($seller, $product, $orderItem, $notification_id)
    {
        $ntype = 'tagged_issue_resolved_seller';
        $title = "Tagged issue resolved 🙌🏼";
        $description = "The tagged issue reported regarding your item has been resolved. No further action is required.";

        // Firebase Realtime Notification
        $firebaseService = app(FirebaseService::class);
        $database = $firebaseService->getDatabase();
        if (!empty($seller->firebase_user_key)) {
            $notification_data = [];
            $notification_data["Nottifications/" . $seller->firebase_user_key . "/" . $notification_id] = [
                "title" => $title,
                "description" => $description,
                "notificationType" => $ntype,
                "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                "product_id" => (string) $product->id,
                "order_item_id" => (string) $orderItem->id,
                "order_id" => (string) $orderItem->order_id,
                "user_id" => (string) $seller->id,
                "imageURL" => '',
                "read" => "0",
                "seen" => "0",
            ];
            $database->getReference()->update($notification_data);
        }

        // Push Notification
        if (!empty($seller->user_device_token)) {
            $notificationService = app(FirebasePushNotificationService::class);
            $notificationService->sendNotification(
                $seller->user_device_token,
                [
                    "title" => $title,
                    "body" => $description
                ],
                [
                    "type" => $ntype,
                    "notificationID" => (string)$notification_id,
                    "product_id" => (string) $product->id,
                    "order_item_id" => (string) $orderItem->id,
                    "order_id" => (string) $orderItem->order_id,
                    "user_id" => (string) $seller->id,
                    "imageURL" => "",
                ]
            );
        }

        $this->info('Notification sent to seller.');
    }

    private function sendNotificationToBuyer($buyer, $product, $orderItem, $notification_id)
    {
        $ntype = 'tagged_issue_resolved_buyer';
        $title = "Your Tagged issue has been resolved ✅";
        $description = "The issue you reported has been reviewed and resolved by our team. Thank you for your patience!";

        // Firebase Realtime Notification
        $firebaseService = app(FirebaseService::class);
        $database = $firebaseService->getDatabase();
        if (!empty($buyer->firebase_user_key)) {
            $notification_data = [];
            $notification_data["Nottifications/" . $buyer->firebase_user_key . "/" . $notification_id] = [
                "title" => $title,
                "description" => $description,
                "notificationType" => $ntype,
                "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                "product_id" => (string) $product->id,
                "order_item_id" => (string) $orderItem->id,
                "order_id" => (string) $orderItem->order_id,
                "user_id" => (string) $buyer->id,
                "imageURL" => '',
                "read" => "0",
                "seen" => "0",
            ];
            $database->getReference()->update($notification_data);
        }

        // Push Notification
        if (!empty($buyer->user_device_token)) {
            $notificationService = app(FirebasePushNotificationService::class);
            $notificationService->sendNotification(
                $buyer->user_device_token,
                [
                    "title" => $title,
                    "body" => $description
                ],
                [
                    "type" => $ntype,
                    "notificationID" => (string)$notification_id,
                    "product_id" => (string) $product->id,
                    "order_item_id" => (string) $orderItem->id,
                    "order_id" => (string) $orderItem->order_id,
                    "user_id" => (string) $buyer->id,
                    "imageURL" => "",
                ]
            );
        }

        $this->info('Notification sent to buyer.');
    }
}