<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Models\UserVehicle;
use App\Models\Manufacturer;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use App\Models\ColorHexCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Validator;

class UserVehicleController extends Controller
{
    public function store(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'make_id' => 'required|integer',
            'model_id' => 'required|integer',
            'color_id' => 'required|integer',
            'year' => 'required|string|max:4',
            'vin' => 'required|string|unique:user_vehicles,vin|max:255',
            'plate_number' => 'required|string|unique:user_vehicles,plate_number|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $firstError = $validator->errors()->first();
            $message = $firstError ?: "Kindly fill all the mandatory fields";
            $errors = $validator->messages();
        }else{
            $validated = $validator->validated();
            $user = getUserFromToken($request);
            $oldVehicles = UserVehicle::where(['user_id' => $user->id, 'status' => 1])->get();

            $vehicle = [
                'user_id' => $user->id,
                'make_id' => $validated['make_id'],
                'model_id' => $validated['model_id'],
                'color_id' => $validated['color_id'],
                'year' => $validated['year'],
                'vin' => $validated['vin'],
                'plate_number' => $validated['plate_number'],
                'is_current'   => $oldVehicles->count() <= 0 ? 1 : 0,
            ];

            if($oldVehicles->count() <= 0)
            {
                $vehicle['is_current'] = 1;
            }

            if ($request->hasFile('image')) {
                $fileName = time() . '_' . uniqid() . '.' . $request->file('image')->getClientOriginalExtension();

                $path = $request->file('image')->storeAs(
                    config('global.vehicle_image_upload_dir'),
                    $fileName,
                    config('global.upload_bucket')
                );
                $vehicle['picture'] = Storage::disk(config('global.upload_bucket'))->url($path);
            }

            $vehicle = UserVehicle::create($vehicle);

            $status  = "1";
            $message = 'Vehicle added successfully.';
            $errors  = (object)[];
            $o_data   = convert_all_elements_to_string($vehicle->toArray());
        }

        return $this->response($status, $message, $o_data, $errors);
    }

    public function vehicles(Request $request)
    {
        $vehicles = UserVehicle::with(['make', 'model', 'color'])->where('user_id', getUserFromToken($request)->id)->orderByDesc('id')->get();

        return response()->json([
            'status' => "1",
            'message' => 'User vehicles fetched successfully.',
            'errors' => (object)[],
            'oData' => convert_all_elements_to_string($vehicles->toArray()),
        ]);
    }

    public function vehicleDetails(Request $request, $id)
    {
        $vehicle = UserVehicle::with(['make', 'model', 'color'])->where('id', $id)->first();

        return response()->json([
            'status' => "1",
            'message' => 'Vehicle Details fetched successfully.',
            'errors' => (object)[],
            'oData' => convert_all_elements_to_string($vehicle->toArray()),
        ]);
    }

    public function vehicleInfo()
    {
        $manufacturers = Manufacturer::with('models')->get();
        $vehicleTypes = VehicleType::all();
        $colors = ColorHexCode::all();

        return response()->json([
            'status' => '1',
            'message' => 'Data fetched successfully.',
            'errors' => (object)[],
            'oData' => [
                'manufacturers' => convert_all_elements_to_string($manufacturers->toArray()),
                'vehicle_types' => convert_all_elements_to_string($vehicleTypes->toArray()),
                'colors' => convert_all_elements_to_string($colors->toArray()),
            ]
        ]);
    }

    public function setCurrentVehicle(Request $request){
        $user = getUserFromToken($request);

        $validated = $request->validate([
            'vehicle_id' => [
                'required',
                'integer',
                Rule::exists('user_vehicles', 'id')->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                }),
            ],
        ]);

        UserVehicle::where('user_id', $user->id)->update(['is_current' => 0]);

        $vehicle = UserVehicle::where('id', $validated['vehicle_id'])
            ->where('user_id', $user->id)
            ->first();
        
        if (!$vehicle) {
            return $this->response(0, "Vehicle not found for this user.", [], []);
        }

        $vehicle->update(['is_current' => 1]);

        return $this->response(1, "Current vehicle updated successfully.", $vehicle, []);
    }

    public function currentVehicle(Request $request)
    {
        $vehicle = UserVehicle::with('user', 'make', 'model', 'color')->where(
            [
                'user_id' => getUserFromToken($request)->id,
                'status' => 1, 
                'is_current' => 1
            ])->first();

        return $this->response(1, "Vehicle fetched successfully.", $vehicle, []);
    }

    public function update(Request $request, $id)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $user = getUserFromToken($request);

        $validator = Validator::make($request->all(), [
            'make_id' => 'sometimes|integer',
            'model_id' => 'sometimes|integer',
            'color_id' => 'sometimes|integer',
            'year' => 'sometimes|string|max:4',
            'vin' => 'sometimes|string|max:255|unique:user_vehicles,vin,' . $id,
            'plate_number' => 'sometimes|string|max:255|unique:user_vehicles,plate_number,' . $id,
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $firstError = $validator->errors()->first();
            $message = $firstError ?: "Kindly fill all the mandatory fields";
            $errors = $validator->messages();
        }else{
            $vehicle = UserVehicle::where('id', $id)
                ->where('user_id', $user->id)
                ->first();

            if (!$vehicle) {
                return response()->json([
                    'status' => "0",
                    'message' => 'Vehicle not found.',
                    'errors' => (object)[],
                    'oData' => (object)[],
                ]);
            }

            $vehicleData = $validator->validated();

            if ($request->hasFile('image')) {
                $fileName = time() . '_' . uniqid() . '.' . $request->file('image')->getClientOriginalExtension();
                $path = $request->file('image')->storeAs(
                    config('global.vehicle_image_upload_dir'),
                    $fileName,
                    config('global.upload_bucket')
                );
                $vehicleData['picture'] = Storage::disk(config('global.upload_bucket'))->url($path);
            }

            $vehicle->update($vehicleData);

            $status  = "1";
            $message = 'Vehicle updated successfully.';
            $errors  = (object)[];
            $o_data   = convert_all_elements_to_string($vehicle->toArray());
        }

        return $this->response($status, $message, $o_data, $errors);
    }

    public function destroy(Request $request, $id)
    {
        $user = getUserFromToken($request);

        $vehicle = UserVehicle::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$vehicle) {
            return response()->json([
                'status' => "0",
                'message' => 'Vehicle not found.',
                'errors' => (object)[],
                'oData' => (object)[],
            ]);
        }

        $vehicle->delete();

        return response()->json([
            'status' => "1",
            'message' => 'Vehicle deleted successfully.',
            'errors' => (object)[],
            'oData' => (object)[],
        ]);
    }
}
