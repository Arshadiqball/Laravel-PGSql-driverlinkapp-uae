<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Alert;

class AlertController extends Controller
{
    public function safetyList()
    {
        $alerts = Alert::with('children')->where(['type' => 'safety', 'status' => 1])->get();
        return $this->response(1, "Safety and Hazard data fetched successfully!", $alerts, []);
    }

    public function BroadcastingList()
    {
        $alerts = Alert::with('children')->where(['type' => 'broadcast', 'status' => 1])->get();
        return $this->response(1, "Broadcasting data fetched successfully!", $alerts, []);
    }

    public function SOSList()
    {
        $alerts = Alert::with('children')->where(['type' => 'sos', 'status' => 1])->get();
        return $this->response(1, "SOS data fetched successfully!", $alerts, []);
    }

    public function obstacleList()
    {
        $alerts = Alert::with('children')->where(['type' => 'obstacle', 'status' => 1])->get();
        return $this->response(1, "Obstacle data fetched successfully!", $alerts, []);
    }

    public function weatherList()
    {
        $alerts = Alert::with('children')->where(['type' => 'weather', 'status' => 1])->get();
        return $this->response(1, "Weather data fetched successfully!", $alerts, []);
    }

    public function saleList()
    {
        $alerts = Alert::where(['type' => 'sale', 'status' => 1])->get();
        return $this->response(1, "Sale attributes fetched successfully!", $alerts, []);
    }
}
