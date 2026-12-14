<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\TrainingProgram;
use App\Support\SiteContent;
use Illuminate\View\View;

class TrainingController extends Controller
{
    public function index(): View
    {
        $page = Page::where('slug', 'listing-teacher-training')->where('status', 'published')->firstOrFail();

        return view('training.index', [
            'listingIntro' => $page->body,
            'title' => $page->seo_title ?: $page->title,
            'description' => $page->seo_description,
            'programs' => TrainingProgram::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }

    public function show(string $slug): View
    {
        $program = TrainingProgram::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('training.show', [
            'program' => $program,
            'title' => $program->seo_title ?: $program->title.' | Nepal Yoga',
            'description' => $program->seo_description ?: ($program->description),
            'shareImage' => SiteContent::image($program->image),
        ]);
    }
}
