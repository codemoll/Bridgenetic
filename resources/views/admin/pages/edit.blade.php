@extends('layouts.admin')
@section('title', 'Edit: ' . $page->title)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="{{ route('admin.pages.index') }}" class="flex items-center justify-center w-10 h-10 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Page</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ $page->title }}</p>
            </div>
        </div>
        <a href="{{ url('/' . $page->slug) }}" target="_blank"
           class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition">
            <i class="fas fa-external-link-alt mr-2 text-xs"></i> View Page
        </a>
    </div>

    <!-- Success Message -->
    @if(session('success'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-green-50 dark:bg-green-500/10 border border-green-200 dark:border-green-500/30">
            <i class="fas fa-check-circle text-green-500"></i>
            <p class="text-sm font-medium text-green-700 dark:text-green-400">{{ session('success') }}</p>
        </div>
    @endif

    <!-- Editor Form -->
    <form method="POST" action="{{ route('admin.pages.update', $page) }}" id="pageForm">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <!-- Main Content Area -->
            <div class="lg:col-span-3 space-y-6">
                <!-- Title -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <label for="title" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Page Title</label>
                    <input type="text" name="title" id="title" value="{{ old('title', $page->title) }}" required
                           class="w-full px-4 py-3 bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white text-lg font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                    @error('title')
                        <p class="mt-2 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Rich Text Editor -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <label for="content" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Page Content</label>
                    <textarea name="content" id="content" class="hidden">{{ old('content', $page->content) }}</textarea>
                    @error('content')
                        <p class="mt-2 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Publish Settings -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">Publish Settings</h3>

                    <!-- Status Toggle -->
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Status</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" {{ $page->is_active ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 dark:bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>

                    <!-- URL Slug -->
                    <div class="mb-4">
                        <span class="text-xs text-gray-500 dark:text-gray-400">URL Slug</span>
                        <p class="text-sm font-mono text-gray-700 dark:text-gray-300 mt-1 bg-gray-50 dark:bg-gray-700 px-3 py-2 rounded-lg">/{{ $page->slug }}</p>
                    </div>

                    <!-- Last Updated -->
                    <div class="mb-6">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Last Updated</span>
                        <p class="text-sm text-gray-700 dark:text-gray-300 mt-1">{{ $page->updated_at->format('M d, Y \a\t h:i A') }}</p>
                    </div>

                    <!-- Save Button -->
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center px-4 py-3 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition shadow-sm">
                        <i class="fas fa-save mr-2"></i> Save Changes
                    </button>
                </div>

                <!-- SEO Settings -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">SEO Settings</h3>
                    <div>
                        <label for="meta_description" class="block text-xs text-gray-500 dark:text-gray-400 mb-1.5">Meta Description</label>
                        <textarea name="meta_description" id="meta_description" rows="4"
                                  maxlength="300"
                                  placeholder="Brief description for search engines..."
                                  class="w-full px-3 py-2.5 bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition resize-none">{{ old('meta_description', $page->meta_description) }}</textarea>
                        <p class="mt-1 text-xs text-gray-400">{{ strlen($page->meta_description ?? '') }}/300 characters</p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('styles')
<style>
    .tox-tinymce { border-radius: 0.75rem !important; border-color: rgba(229, 231, 235, 1) !important; }
    .dark .tox-tinymce { border-color: rgba(75, 85, 99, 1) !important; }
    .dark .tox .tox-edit-area__iframe { background-color: #1f2937 !important; }
    .dark .tox .tox-toolbar__primary { background-color: #374151 !important; }
    .dark .tox .tox-toolbar__overflow { background-color: #374151 !important; }
    .dark .tox .tox-statusbar { background-color: #374151 !important; border-color: #4b5563 !important; }
    .dark .tox .tox-statusbar__text-container { color: #9ca3af !important; }
    .dark .tox .tox-tbtn { color: #d1d5db !important; }
    .dark .tox .tox-tbtn:hover { background-color: #4b5563 !important; }
    .dark .tox .tox-menubar { background-color: #374151 !important; }
    .dark .tox .tox-mbtn { color: #d1d5db !important; }
</style>
@endpush

@push('scripts')
<!-- TinyMCE CDN -->
<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const isDark = document.documentElement.classList.contains('dark');

    tinymce.init({
        selector: '#content',
        height: 600,
        menubar: 'file edit view insert format tools table',
        plugins: [
            'advlist', 'autolink', 'lists', 'link', 'charmap', 'preview',
            'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
            'insertdatetime', 'table', 'wordcount', 'help'
        ],
        toolbar: 'undo redo | blocks | bold italic underline strikethrough | ' +
                 'forecolor backcolor | alignleft aligncenter alignright alignjustify | ' +
                 'bullist numlist outdent indent | link table | ' +
                 'removeformat code fullscreen | help',
        content_style: isDark
            ? 'body { font-family: Inter, system-ui, sans-serif; font-size: 15px; line-height: 1.7; color: #e5e7eb; background-color: #1f2937; padding: 20px; } h1,h2,h3,h4,h5,h6 { color: #f9fafb; margin-top: 1.5em; margin-bottom: 0.5em; } a { color: #818cf8; } ul,ol { padding-left: 1.5em; } p { margin-bottom: 1em; }'
            : 'body { font-family: Inter, system-ui, sans-serif; font-size: 15px; line-height: 1.7; color: #374151; padding: 20px; } h1,h2,h3,h4,h5,h6 { color: #111827; margin-top: 1.5em; margin-bottom: 0.5em; } a { color: #4f46e5; } ul,ol { padding-left: 1.5em; } p { margin-bottom: 1em; }',
        skin: isDark ? 'oxide-dark' : 'oxide',
        content_css: isDark ? 'dark' : 'default',
        branding: false,
        promotion: false,
        resize: true,
        statusbar: true,
        elementpath: true,
        setup: function(editor) {
            editor.on('change', function() {
                editor.save();
            });
        }
    });
});
</script>
@endpush
