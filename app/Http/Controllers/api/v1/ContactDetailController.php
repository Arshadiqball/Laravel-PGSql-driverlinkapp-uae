<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Models\ContactDetail;

class ContactDetailController extends Controller
{
    public function index()
    {
        $contactDetails = ContactDetail::where('status', 1)->get();

        $links = [];

        foreach($contactDetails as $details)
        {
            if($details->name != 'email'){
                $links[strtolower($details->name).'_link'] = $details->value;
            }else{
                $links['email'] = $details->value;
            }
        }

        return $this->response(
            1,
            "Contact details fetched successfully.",
            $links,
            []
        );
    }
}
