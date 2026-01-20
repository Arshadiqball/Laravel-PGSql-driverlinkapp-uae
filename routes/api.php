<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\api\v1\{
    ConvoyController,
    HelpController,
    SaleController,
    StoryController,
    TowController,
    AuthController,
    UserVehicleController,
    AlertController,
    ProfileController,
    CMSPageController,
    ContactDetailController,
    UserQueryController,
    SOSController,
    BroadcastingController,
    SaftyTriggerController,
    NotificationController
};

Route::prefix('v1')->group(function () {
    Route::post('/update_user_device_token', [AuthController::class, 'update_user_device_token']);
    Route::post('/send_notification', [NotificationController::class, 'setPushNotification'])->name('send_notification');
    Route::post('/send_custom_notification', [NotificationController::class, 'setCustomNotification'])->name('send_custom_notification');
    Route::post('/login-with-email', [AuthController::class, 'login_with_email']);
    Route::post('/login-with-phone', [AuthController::class, 'login_with_phone']);
    Route::post('/verify-phone-otp', [AuthController::class, 'verify_phone_otp']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/social-login', [AuthController::class, 'social_login']);
    Route::post('/forgot-password', [AuthController::class, 'forgot_password']);
    Route::post('/reset-password-otp-verify', [AuthController::class, 'reset_password_otp_verify']);
    Route::post('/reset-forgot-password', [AuthController::class, 'reset_forgot_password']);
    Route::post('/resend-forgot-password-otp', [AuthController::class, 'resend_forgot_password_otp']);

    Route::middleware(['apiauth'])->group(function () {
        Route::post('/reset-password', [AuthController::class, 'reset_password']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/vehicle-info', [UserVehicleController::class, 'vehicleInfo']);

        Route::prefix('vehicles')->group(function (){
            Route::get('/', [UserVehicleController::class, 'vehicles']);
            Route::get('/get-current', [UserVehicleController::class, 'currentVehicle']);
            Route::post('/set-current', [UserVehicleController::class, 'setCurrentVehicle']);
            Route::post('/', [UserVehicleController::class, 'store']);
            Route::get('/{id}/details', [UserVehicleController::class, 'vehicleDetails']);
            Route::post('/{id}/update', [UserVehicleController::class, 'update']);
            Route::get('/{id}/delete', [UserVehicleController::class, 'destroy']);
        });

        Route::prefix('alerts')->group(function (){
            Route::get('/safety-hazard', [AlertController::class, 'safetyList']);
            Route::get('/broadcasting', [AlertController::class, 'BroadcastingList']);
            Route::get('/sos', [AlertController::class, 'SOSList']);
            Route::get('/obstacle', [AlertController::class, 'obstacleList']);
            Route::get('/weather', [AlertController::class, 'weatherList']);
            Route::get('/sale-attributes', [AlertController::class, 'saleList']);
        });

        Route::post('/help', [HelpController::class, 'store']);
        Route::post('/tow', [TowController::class, 'store']);

        Route::prefix('sale')->group(function (){
            Route::post('/', [SaleController::class, 'store']);
            Route::get('/list', [SaleController::class, 'list']);
            Route::get('/{id}/details', [SaleController::class, 'details']);
        });

        Route::prefix('story')->group(function (){
            Route::post('/', [StoryController::class, 'store']);
            Route::get('/list', [StoryController::class, 'list']);
            Route::post('/like', [StoryController::class, 'likeStory']);
            Route::post('/unlike', [StoryController::class, 'unlikeStory']);
            Route::get('/{id}/details', [StoryController::class, 'details']);
        });

        Route::prefix('profile')->group(function (){
            Route::get('/details', [ProfileController::class, 'details']);
            Route::post('/update', [ProfileController::class, 'update']);
            Route::post('/verify-email-otp', [ProfileController::class, 'verifyEmailOtp']);
            Route::post('/verify-phone-otp', [ProfileController::class, 'verifyPhoneOtp']);
            Route::get('/toggle-notification-sound', [ProfileController::class, 'toggleNotificationSound']);
            Route::get('/story-list', [ProfileController::class, 'stories']);
            Route::get('/tow-list', [ProfileController::class, 'tows']);
            Route::get('/help-list', [ProfileController::class, 'helps']);
            Route::get('/convoy-list', [ProfileController::class, 'convoys']);
        });

        Route::prefix('convoy')->group(function (){
            Route::post('/', [ConvoyController::class, 'store']);
            Route::get('/list', [ConvoyController::class, 'list']);
            Route::get('/{id}/details', [ConvoyController::class, 'details']);
            Route::get('/{id}/join', [ConvoyController::class, 'join']);
            Route::get('/{id}/leave', [ConvoyController::class, 'leave']);
            
            // Music routes
            Route::post('/music/upload', [ConvoyController::class, 'upload_music']);
            Route::post('/music/list', [ConvoyController::class, 'get_convoy_music']);
            Route::post('/music/play', [ConvoyController::class, 'set_music_playing']);
            Route::post('/music/stop', [ConvoyController::class, 'stop_music']);
            Route::post('/music/delete', [ConvoyController::class, 'delete_music']);
        });

        Route::prefix('cms-pages')->group(function (){
            Route::get('/list', [CMSPageController::class, 'index']);
            Route::get('/{id}/details', [CMSPageController::class, 'show']);
            Route::get('/contact-details', [ContactDetailController::class, 'index']);
            Route::get('/faqs', [CMSPageController::class, 'faqs']);
        });

        Route::post('/query', [UserQueryController::class, 'store']);

        Route::post('sos_trigger', [SOSController::class, 'trigger_sos']);
        Route::post('sos_history', [SOSController::class, 'get_sos_history']);
        Route::post('sos_update_status', [SOSController::class, 'update_sos_status']);
        Route::post('sos_active_triggers', [SOSController::class, 'get_active_sos_triggers']);
        
        Route::post('broadcasting_trigger', [BroadcastingController::class, 'trigger_broadcasting']);
        Route::post('broadcasting_history', [BroadcastingController::class, 'get_broadcasting_history']);
        Route::post('broadcasting_update_status', [BroadcastingController::class, 'update_broadcasting_status']);
        Route::post('broadcasting_active_triggers', [BroadcastingController::class, 'get_active_broadcasting_triggers']);
        
        Route::post('safty_trigger', [SaftyTriggerController::class, 'trigger_safty']);
        Route::post('safty_history', [SaftyTriggerController::class, 'get_safty_history']);
        // Settings
        Route::get('/settings', [\App\Http\Controllers\admin\SettingsController::class, 'get_settings']);
    });

    // Public settings (no authentication required)
    Route::get('/settings/public', [\App\Http\Controllers\admin\SettingsController::class, 'get_public_settings']);
});