@extends('layouts.admin')
@section('title', 'Edit Email Template - ' . $emailTemplate->name)

@section('content')
<div class="mb-6">
    <div class="flex items-center gap-3 mb-4">
        <a href="{{ route('admin.email-templates.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 transition-colors">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Templates
        </a>
    </div>
    <h1 class="text-2xl font-bold text-gray-900">Edit: {{ $emailTemplate->name }}</h1>
    <p class="text-sm text-gray-500 mt-1">Slug: <code class="bg-gray-100 px-2 py-0.5 rounded text-xs">{{ $emailTemplate->slug }}</code></p>
</div>

<form method="POST" action="{{ route('admin.email-templates.update', $emailTemplate) }}" x-data="{ showPreview: false }">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Editor --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="space-y-5">
                    {{-- Name --}}
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Template Name</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $emailTemplate->name) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Subject --}}
                    <div>
                        <label for="subject" class="block text-sm font-medium text-gray-700 mb-1">Email Subject</label>
                        <input type="text" name="subject" id="subject" value="{{ old('subject', $emailTemplate->subject) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @error('subject') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Body --}}
                    <div>
                        <label for="body" class="block text-sm font-medium text-gray-700 mb-1">Email Body (HTML)</label>
                        <textarea name="body" id="body" rows="16"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm font-mono focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('body', $emailTemplate->body) }}</textarea>
                        @error('body') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Active Toggle --}}
                    <div class="flex items-center gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="sr-only peer"
                                   {{ old('is_active', $emailTemplate->is_active) ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                        </label>
                        <span class="text-sm font-medium text-gray-700">Template Active</span>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-3">
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors shadow-sm">
                    Save Changes
                </button>
                <button type="button" @click="showPreview = !showPreview"
                        class="px-6 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition-colors">
                    <span x-text="showPreview ? 'Hide Preview' : 'Show Preview'"></span>
                </button>
            </div>
        </div>

        {{-- Sidebar Info --}}
        <div class="space-y-6">
            {{-- Available Variables --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-sm font-semibold text-gray-900 mb-3">Available Variables</h3>
                <p class="text-xs text-gray-500 mb-3">Use these placeholders in subject and body:</p>
                <div class="space-y-1.5">
                    @if($emailTemplate->variables)
                        @foreach($emailTemplate->variables as $variable)
                            <div class="flex items-center">
                                <code class="text-xs bg-indigo-50 text-indigo-700 px-2 py-1 rounded font-mono">@{{ {{ $variable }} }}</code>
                            </div>
                        @endforeach
                    @endif
                    <hr class="my-2">
                    <p class="text-xs text-gray-500 mb-1">Global variables (always available):</p>
                    <div class="flex items-center">
                        <code class="text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded font-mono">@{{ site_name }}</code>
                    </div>
                    <div class="flex items-center">
                        <code class="text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded font-mono">@{{ support_email }}</code>
                    </div>
                    <div class="flex items-center">
                        <code class="text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded font-mono">@{{ support_phone }}</code>
                    </div>
                </div>
            </div>

            {{-- Template Info --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-sm font-semibold text-gray-900 mb-3">Template Info</h3>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500">Category</dt>
                        <dd class="font-medium text-gray-900 mt-0.5">{{ ucfirst($emailTemplate->category) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Slug</dt>
                        <dd class="font-mono text-xs text-gray-900 mt-0.5">{{ $emailTemplate->slug }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Created</dt>
                        <dd class="text-gray-900 mt-0.5">{{ $emailTemplate->created_at?->format('M d, Y H:i') ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Last Updated</dt>
                        <dd class="text-gray-900 mt-0.5">{{ $emailTemplate->updated_at?->diffForHumans() ?? 'N/A' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    {{-- Preview Panel --}}
    <div x-show="showPreview" x-transition class="mt-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-sm font-semibold text-gray-900 mb-4">Email Preview (Dark Fintech Theme)</h3>
            <div class="border border-gray-200 rounded-xl overflow-hidden" style="background-color:#050816;">
                <div style="padding:20px 16px;">
                    <div style="max-width:600px;margin:0 auto;background-color:#0f172a;border:1px solid #1e293b;border-radius:12px;overflow:hidden;">
                        {{-- Header: Logo left, Illustration right --}}
                        <div style="padding:24px 32px;background-color:#0f172a;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="vertical-align:middle;width:50%;">
                                        @if(isset($siteLogo) && $siteLogo)
                                            <img src="{{ $siteLogo }}" alt="{{ $siteName ?? 'Bridgenetic' }}" style="height:36px;max-width:160px;" />
                                        @else
                                            <span style="font-size:20px;font-weight:700;color:#ffffff;">{{ $siteName ?? 'Bridgenetic' }}</span>
                                        @endif
                                    </td>
                                    <td style="vertical-align:middle;text-align:right;width:50%;">
                                        <img src="/illustrition.png" alt="" style="height:100px;max-width:200px;display:inline-block;" />
                                    </td>
                                </tr>
                            </table>
                        </div>
                        {{-- Accent line --}}
                        <div style="height:2px;background-color:#4f46e5;"></div>
                        {{-- Body --}}
                        <div style="padding:32px;background-color:#0f172a;">
                            {!! $emailTemplate->body !!}
                        </div>
                        {{-- Footer --}}
                        <div style="padding:24px 32px;background-color:#0f172a;border-top:1px solid #1e293b;">
                            <p style="margin:0 0 8px;color:#94a3b8;font-size:12px;">{{ $siteName ?? 'Bridgenetic' }} - Modern payment infrastructure for growing businesses.</p>
                            <p style="margin:0 0 8px;color:#64748b;font-size:11px;">You are receiving this email because you have an account with {{ $siteName ?? 'Bridgenetic' }}. <a href="#" style="color:#818cf8;text-decoration:underline;">Unsubscribe</a></p>
                            <p style="margin:0;color:#64748b;font-size:11px;">&copy; {{ date('Y') }} {{ $siteName ?? 'Bridgenetic' }}. All rights reserved.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
