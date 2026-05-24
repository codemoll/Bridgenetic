<?php

namespace Tests\Feature;

use App\Models\Page;
use Tests\TestCase;

class PageRoutesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Ensure the documentation page exists for tests that need it
        Page::firstOrCreate(
            ['slug' => 'documentation'],
            [
                'title' => 'API Documentation',
                'meta_description' => 'Bridgenetic API Documentation',
                'content' => '<h1>API Documentation</h1>',
                'is_active' => true,
            ]
        );
    }

    public function test_products_page_returns_200(): void
    {
        $this->get('/products')->assertStatus(200)->assertViewIs('pages.products');
    }

    public function test_developers_page_returns_200(): void
    {
        $this->get('/developers')->assertStatus(200)->assertViewIs('pages.developers');
    }

    public function test_pricing_page_returns_200(): void
    {
        $this->get('/pricing')->assertStatus(200)->assertViewIs('pages.pricing');
    }

    public function test_documentation_page_returns_200(): void
    {
        $this->get('/documentation')->assertStatus(200)->assertViewIs('pages.documentation');
    }

    public function test_company_page_returns_200(): void
    {
        $this->get('/company')->assertStatus(200)->assertViewIs('pages.company');
    }

    public function test_login_page_displays_bridgenetic_branding(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Bridgenetic');
    }

    public function test_register_page_displays_bridgenetic_branding(): void
    {
        $this->get('/register')->assertStatus(200)->assertSee('Bridgenetic');
    }

    public function test_homepage_navbar_contains_correct_links(): void
    {
        $this->get('/')->assertStatus(200)
            ->assertSee('/products')
            ->assertSee('/developers')
            ->assertSee('/pricing')
            ->assertSee('/documentation')
            ->assertSee('/company');
    }
}
