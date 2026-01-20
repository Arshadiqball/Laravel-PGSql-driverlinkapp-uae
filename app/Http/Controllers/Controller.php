<?php

namespace App\Http\Controllers;

abstract class Controller
{
    public function response($status, $message, $o_data, $errors)
    {
        if (is_object($o_data) && method_exists($o_data, 'toArray')) {
            $o_data = $o_data->toArray();
        }

        $o_data = convert_all_elements_to_string($o_data);

        return response()->json([
            'status' => (string)$status,
            'message' => (string)$message,
            'oData' => is_array($o_data) ? $o_data : ($o_data ? [$o_data] : []),
            'errors' => (object)$errors,
        ]);
    }
}
