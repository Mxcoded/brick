<?php

namespace Modules\Website\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Website\Models\Policy;

class PolicyController extends Controller
{
    public function privacy()
    {
        return $this->show('privacy-policy');
    }

    public function terms()
    {
        return $this->show('terms-of-service');
    }

    public function cancellation()
    {
        return $this->show('cancellation-and-refund-policy');
    }

    private function show(string $slug)
    {
        $policy = Policy::where('slug', $slug)->firstOrFail();

        $meta_description = str_replace(
            ['DRAFT — FOR LEGAL REVIEW', "\r", "\n"],
            ['', ' ', ' '],
            strip_tags($policy->body)
        );

        return view('website::policies.show', [
            'policy' => $policy,
            'meta_description' => trim(mb_substr($meta_description, 0, 160)),
            'meta_keywords' => '',
            'og_title' => site_title($policy->title),
        ]);
    }
}
