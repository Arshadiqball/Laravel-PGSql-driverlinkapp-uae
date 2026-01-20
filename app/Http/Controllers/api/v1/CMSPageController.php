<?php

namespace App\Http\Controllers\api\v1;

use App\Models\CMSPage;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\FAQ;

class CMSPageController extends Controller
{
    public function index()
    {
        $pages = CMSPage::select(
            'id', 
            'title', 
            'content', 
            'status', 
            'image', 
            'created_at', 
            'updated_at'
            )->orderBy('title', 'asc')->get();

        return $this->response(
            1,
            'CMS pages fetched successfully.',
            $pages,
            []
        );
    }

    public function show($id)
    {
        $page = CMSPage::select('id', 'title', 'content', 'status', 'image', 'created_at', 'updated_at')
                       ->find($id);

        if (!$page) {
            return $this->response(
                0,
                'CMS page not found.',
                [],
                []
            );
        }

        return $this->response(
            1,
            'CMS page details fetched successfully.',
            $page,
            []
        );
    }

    public function faqs(Request $request)
    {
        $faqs = FAQ::select('id', 'question', 'answer', 'status', 'created_at', 'updated_at')
                    ->when($request->has('status'), function ($query) use ($request) {
                        $query->where('status', $request->status);
                    }, function ($query) {
                        $query->where('status', 1);
                    })
                    ->orderBy('created_at', 'desc')
                    ->get();

        return $this->response(
            1,
            'FAQs fetched successfully.',
            $faqs,
            []
        );
    }
}
