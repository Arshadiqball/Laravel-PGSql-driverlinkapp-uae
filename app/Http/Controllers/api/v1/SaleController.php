<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Sales;
use App\Models\SaleAttribute;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id'  => 'required|integer|exists:user_vehicles,id',
            'title'       => 'required|string|max:255',
            'price'       => 'required|string|max:255',
            'total_km'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'attributes'  => 'nullable|array',
            'attributes.*.key'   => 'required_with:attributes|string|max:255',
            'attributes.*.value' => 'required_with:attributes|string|max:255',
        ]);

        $user = getUserFromToken($request);

        DB::beginTransaction();

        try {
            $sale = Sales::create([
                'user_id'     => $user->id,
                'vehicle_id'  => $validated['vehicle_id'],
                'title'       => $validated['title'],
                'price'       => $validated['price'],
                'total_km'    => $validated['total_km'],
                'description' => $validated['description'] ?? null,
            ]);
            
            if (!empty($validated['attributes'])) {
                foreach ($validated['attributes'] as $attr) {
                    $sale->attributes()->create([
                        'key'   => $attr['key'],
                        'value' => $attr['value'],
                    ]);
                }
            }

            DB::commit();

            $sale->load('attributes');

            return $this->response(1, "Sale created successfully.", $sale, []);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->response(0, "Failed to create sale.", [], ['error' => $e->getMessage()]);
        }
    }

    public function list(Request $request)
    {
        try {
            $sales = Sales::with([
                'attributes',
                'vehicle.make',
                'vehicle.model',
                'vehicle.color',
            ])
            ->latest()
            ->get();

            $o_data = $sales->map(function ($sale) {
                return [
                    'id' => (string) $sale->id,
                    'title' => (string) $sale->title,
                    'price' => (string) $sale->price,
                    'total_km' => (string) $sale->total_km,
                    'description' => (string) ($sale->description ?? ''),
                    'status' => (string) ($sale->status ?? ''),
                    'created_at' => $sale->created_at ? $sale->created_at->format('d M, Y h:i A') : '',

                    'vehicle' => [
                        'id' => (string) $sale->vehicle?->id,
                        'year' => (string) $sale->vehicle?->year,
                        'vin' => (string) $sale->vehicle?->vin,
                        'plate_number' => (string) $sale->vehicle?->plate_number,
                        'picture' => (string) ($sale->vehicle?->picture ?? ''),
                        'make' => $sale->vehicle?->make ? (string) $sale->vehicle->make->name : '',
                        'model' => $sale->vehicle?->model ? (string) $sale->vehicle->model->model : '',
                        'color' => $sale->vehicle?->color ? (string) $sale->vehicle->color->color_name : '',
                    ],

                    'attributes' => $sale->attributes->map(function ($attr) {
                        return [
                            'key' => (string) $attr->key,
                            'value' => (string) $attr->value,
                        ];
                    }),
                ];
            });

            return $this->response(1, "Sales fetched successfully.", $o_data, []);
        } catch (\Exception $e) {
            return $this->response(0, "Failed to fetch sales.", [], ['error' => $e->getMessage()]);
        }
    }

    public function details(Request $request, $id)
    {
        try {
            $sale = Sales::with([
                'user',
                'attributes',
                'vehicle.make',
                'vehicle.model',
                'vehicle.color',
            ])->find($id);

            if (!$sale) {
                return $this->response(0, "Sale not found.", [], []);
            }

            $o_data = [
                'id' => (string) $sale->id,
                'title' => (string) $sale->title,
                'price' => (string) $sale->price,
                'total_km' => (string) $sale->total_km,
                'description' => (string) ($sale->description ?? ''),
                'status' => (string) ($sale->status ?? ''),
                'created_at' => $sale->created_at ? $sale->created_at->format('d M, Y h:i A') : '',

                'owner' => [
                    'id' => (string) $sale->user->id,
                    'name' => (string) $sale->user->name,
                    'email' => (string) $sale->user->email,
                ],

                'vehicle' => $sale->vehicle ? [
                    'id' => (string) $sale->vehicle->id,
                    'year' => (string) $sale->vehicle->year,
                    'vin' => (string) $sale->vehicle->vin,
                    'plate_number' => (string) $sale->vehicle->plate_number,
                    'picture' => (string) ($sale->vehicle->picture ?? ''),
                    'make' => $sale->vehicle->make ? (string) $sale->vehicle->make->name : '',
                    'model' => $sale->vehicle->model ? (string) $sale->vehicle->model->model : '',
                    'color' => $sale->vehicle->color ? (string) $sale->vehicle->color->color_name : '',
                ] : (object)[],

                'attributes' => $sale->attributes->map(function ($attr) {
                    return [
                        'key' => (string) $attr->key,
                        'value' => (string) $attr->value,
                    ];
                }),
            ];

            return $this->response(1, "Sale details fetched successfully.", $o_data, []);
        } catch (\Exception $e) {
            return $this->response(0, "Failed to fetch sale details.", [], ['error' => $e->getMessage()]);
        }
    }
}
