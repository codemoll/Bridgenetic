<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\SystemSetting;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * Display a legal/informational page by slug (terms-of-service, privacy-policy).
     */
    public function showLegalPage(string $slug): View
    {
        $page = Page::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $siteLogo = SystemSetting::get('site_logo', '/logowhite.png');

        if ($slug === 'documentation') {
            return view('pages.documentation', compact('page', 'siteLogo'));
        }

        return view('pages.legal', compact('page', 'siteLogo'));
    }

    public function products(): View
    {
        return view('pages.products', [
            'title' => 'Products - Bridgenetic',
            'description' => 'Explore Bridgenetic payment infrastructure products: virtual accounts, payment collection, merchant wallets, settlements, and webhooks.',
        ]);
    }

    public function developers(): View
    {
        return view('pages.developers', [
            'title' => 'Developers - Bridgenetic',
            'description' => 'REST API documentation, SDKs, webhook integration guides, and code examples for Bridgenetic payment APIs.',
        ]);
    }

    public function pricing(): View
    {
        return view('pages.pricing', [
            'title' => 'Pricing - Bridgenetic',
            'description' => 'Simple, transparent pricing for Bridgenetic payment infrastructure. No hidden fees.',
        ]);
    }

    public function company(): View
    {
        return view('pages.company', [
            'title' => 'Company - Bridgenetic',
            'description' => 'Learn about Bridgenetic\'s mission to modernize payment infrastructure for African businesses.',
        ]);
    }
}
