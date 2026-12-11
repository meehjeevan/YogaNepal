<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Teacher;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(): View
    {
        $page = Page::where('slug', 'listing-teachers')->where('status', 'published')->firstOrFail();

        return view('teachers.index', [
            'listingIntro' => $page->body,
            'title' => $page->seo_title ?: $page->title,
            'description' => $page->seo_description,
            'teachers' => Teacher::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }
}
