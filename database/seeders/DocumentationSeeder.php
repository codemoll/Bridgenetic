<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class DocumentationSeeder extends Seeder
{
    public function run(): void
    {
        Page::where('slug', 'documentation')->delete();

        Page::create([
            'slug' => 'documentation',
            'title' => 'API Documentation',
            'meta_description' => 'Bridgenetic API Documentation - Complete reference for integrating virtual accounts, payments, webhooks, and more.',
            'content' => file_get_contents(__DIR__ . '/documentation-content.html'),
            'is_active' => true,
        ]);
    }
}
