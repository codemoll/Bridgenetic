@extends('layouts.admin')
@section('title', 'Compose Email')

@section('content')
<div x-data="emailComposer()">
    {{-- Page Header --}}
    <div class="mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Compose Email</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Send emails to merchants using your branded templates</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.email-templates.index') }}" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <i class="fas fa-palette mr-1.5"></i>Templates
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 flex items-center gap-3 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl">
            <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check text-green-600 dark:text-green-400 text-sm"></i>
            </div>
            <p class="text-sm text-green-700 dark:text-green-300 font-medium">{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 flex items-center gap-3 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl">
            <div class="w-8 h-8 bg-red-100 dark:bg-red-900/40 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="fas fa-times text-red-600 dark:text-red-400 text-sm"></i>
            </div>
            <p class="text-sm text-red-700 dark:text-red-300 font-medium">{{ session('error') }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.email.send') }}" @submit.prevent="confirmSend($event)">
        @csrf

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            {{-- Main Compose Area --}}
            <div class="xl:col-span-2 space-y-6">
                {{-- Step 1: Choose Template or Custom --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-5 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 bg-indigo-50 dark:bg-indigo-900/30 rounded-lg flex items-center justify-center">
                                <i class="fas fa-file-alt text-indigo-600 dark:text-indigo-400 text-sm"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Email Type</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Choose a template or write custom content</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-5">
                        <div class="grid grid-cols-2 gap-3 mb-4">
                            <button type="button" @click="emailType = 'custom'"
                                    :class="emailType === 'custom' ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300' : 'border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700'"
                                    class="p-4 rounded-xl border text-left transition-all">
                                <i class="fas fa-pen-fancy text-lg mb-2" :class="emailType === 'custom' ? 'text-indigo-500' : 'text-gray-400'"></i>
                                <p class="text-sm font-medium">Custom Email</p>
                                <p class="text-xs mt-0.5 opacity-70">Write your own content</p>
                            </button>
                            <button type="button" @click="emailType = 'template'"
                                    :class="emailType === 'template' ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300' : 'border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700'"
                                    class="p-4 rounded-xl border text-left transition-all">
                                <i class="fas fa-layer-group text-lg mb-2" :class="emailType === 'template' ? 'text-indigo-500' : 'text-gray-400'"></i>
                                <p class="text-sm font-medium">Use Template</p>
                                <p class="text-xs mt-0.5 opacity-70">Send a pre-built template</p>
                            </button>
                        </div>

                        {{-- Template Selection --}}
                        <div x-show="emailType === 'template'" x-transition x-cloak>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Select Template</label>
                            <select name="template_slug" x-model="selectedTemplate"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                <option value="">-- Select a template --</option>
                                @foreach($templates as $template)
                                    <option value="{{ $template->slug }}">{{ $template->name }} ({{ ucfirst($template->category) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Step 2: Subject & Body --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-5 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 bg-blue-50 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                                <i class="fas fa-envelope text-blue-600 dark:text-blue-400 text-sm"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Email Content</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Subject line and message body</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-5 space-y-5">
                        {{-- Subject --}}
                        <div>
                            <label for="subject" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Subject Line</label>
                            <input type="text" name="subject" id="subject" value="{{ old('subject') }}" required x-model="subject"
                                   placeholder="Enter email subject..."
                                   class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                            <p class="mt-1 text-xs text-gray-400" x-show="subject.length > 0"><span x-text="subject.length"></span>/500 characters</p>
                            @error('subject') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Body --}}
                        <div>
                            <label for="body" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Message Body</label>
                            <div class="border border-gray-200 dark:border-gray-600 rounded-xl overflow-hidden">
                                {{-- Toolbar --}}
                                <div class="flex items-center gap-1 px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-600">
                                    <button type="button" @click="insertTag('<strong>', '</strong>')" class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-600 dark:text-gray-400" title="Bold">
                                        <i class="fas fa-bold text-xs"></i>
                                    </button>
                                    <button type="button" @click="insertTag('<em>', '</em>')" class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-600 dark:text-gray-400" title="Italic">
                                        <i class="fas fa-italic text-xs"></i>
                                    </button>
                                    <button type="button" @click="insertTag('<a href=&quot;#&quot;>', '</a>')" class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-600 dark:text-gray-400" title="Link">
                                        <i class="fas fa-link text-xs"></i>
                                    </button>
                                    <button type="button" @click="insertTag('<br>', '')" class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-600 dark:text-gray-400" title="Line Break">
                                        <i class="fas fa-level-down-alt text-xs"></i>
                                    </button>
                                    <div class="w-px h-4 bg-gray-300 dark:bg-gray-600 mx-1"></div>
                                    <button type="button" @click="insertVar('merchant_name')" class="px-2 py-1 rounded text-xs bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 font-mono">
                                        @{{merchant_name}}
                                    </button>
                                    <button type="button" @click="insertVar('site_name')" class="px-2 py-1 rounded text-xs bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 font-mono">
                                        @{{site_name}}
                                    </button>
                                </div>
                                <textarea name="body" id="body" rows="10" required x-ref="bodyEditor" x-model="body"
                                          placeholder="Write your email content here..."
                                          class="w-full px-4 py-3 text-sm text-gray-900 dark:text-gray-200 bg-white dark:bg-gray-800 border-0 focus:ring-0 resize-y">{{ old('body') }}</textarea>
                            </div>
                            @error('body') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Step 3: Recipients --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-5 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 bg-green-50 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                                <i class="fas fa-users text-green-600 dark:text-green-400 text-sm"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Recipients</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Choose who receives this email</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                            <button type="button" @click="recipientType = 'all'"
                                    :class="recipientType === 'all' ? 'border-green-500 bg-green-50 dark:bg-green-900/20' : 'border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700'"
                                    class="p-4 rounded-xl border text-left transition-all">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">All Active Merchants</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $totalMerchants }} merchants</p>
                                    </div>
                                    <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center" :class="recipientType === 'all' ? 'border-green-500 bg-green-500' : 'border-gray-300 dark:border-gray-600'">
                                        <i class="fas fa-check text-white text-[8px]" x-show="recipientType === 'all'"></i>
                                    </div>
                                </div>
                            </button>
                            <button type="button" @click="recipientType = 'selected'"
                                    :class="recipientType === 'selected' ? 'border-green-500 bg-green-50 dark:bg-green-900/20' : 'border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700'"
                                    class="p-4 rounded-xl border text-left transition-all">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">Select Merchants</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Choose specific recipients</p>
                                    </div>
                                    <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center" :class="recipientType === 'selected' ? 'border-green-500 bg-green-500' : 'border-gray-300 dark:border-gray-600'">
                                        <i class="fas fa-check text-white text-[8px]" x-show="recipientType === 'selected'"></i>
                                    </div>
                                </div>
                            </button>
                        </div>

                        {{-- Merchant Selection List --}}
                        <div x-show="recipientType === 'selected'" x-transition x-cloak>
                            <div class="mb-3">
                                <input type="text" x-model="merchantSearch" placeholder="Search merchants..."
                                       class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                            </div>
                            <div class="border border-gray-200 dark:border-gray-600 rounded-xl max-h-56 overflow-y-auto">
                                @foreach($merchants as $merchant)
                                    <label class="flex items-center gap-3 px-4 py-3 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/50 border-b border-gray-100 dark:border-gray-700 last:border-0 transition-colors"
                                           x-show="'{{ strtolower($merchant->business_name . ' ' . $merchant->business_email) }}'.includes(merchantSearch.toLowerCase())">
                                        <input type="checkbox" value="{{ $merchant->id }}" x-model="selectedMerchants"
                                               class="w-4 h-4 text-indigo-600 rounded border-gray-300 dark:border-gray-600 focus:ring-indigo-500">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $merchant->business_name }}</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $merchant->business_email }}</p>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            <div class="flex items-center justify-between mt-3">
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    <span x-text="selectedMerchants.length" class="font-semibold text-indigo-600 dark:text-indigo-400"></span> selected
                                </p>
                                <button type="button" @click="selectedMerchants = []" class="text-xs text-gray-500 hover:text-red-500 transition-colors">Clear all</button>
                            </div>
                        </div>

                        <input type="hidden" name="recipients" :value="recipientType === 'all' ? 'all' : selectedMerchants.join(',')">
                    </div>
                </div>

                {{-- Send Button --}}
                <div class="flex items-center gap-4">
                    <button type="submit"
                            class="inline-flex items-center px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-semibold transition-all shadow-sm hover:shadow-md">
                        <i class="fas fa-paper-plane mr-2"></i>
                        Send Email
                    </button>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Sending to <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="recipientType === 'all' ? '{{ $totalMerchants }}' : selectedMerchants.length"></span> merchant(s)
                    </p>
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">
                {{-- Live Preview --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="fas fa-eye text-indigo-500"></i> Live Preview
                        </h3>
                    </div>
                    <div class="p-4">
                        <div class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-600" style="background-color:#050816;">
                            <div style="padding:12px;">
                                <div style="max-width:100%;background-color:#0f172a;border:1px solid #1e293b;border-radius:8px;overflow:hidden;">
                                    {{-- Mini Header --}}
                                    <div style="padding:12px 16px;display:flex;align-items:center;justify-content:space-between;">
                                        <span style="font-size:11px;font-weight:700;color:#ffffff;">{{ $siteName ?? 'Bridgenetic' }}</span>
                                        <img src="/illustrition.png" style="height:30px;" alt="">
                                    </div>
                                    <div style="height:2px;background-color:#4f46e5;"></div>
                                    {{-- Mini Body --}}
                                    <div style="padding:16px;font-size:10px;color:#cbd5e1;line-height:1.5;">
                                        <p style="margin:0 0 4px;font-size:12px;font-weight:700;color:#ffffff;" x-text="subject || 'Email Subject'"></p>
                                        <p style="margin:0;font-size:10px;color:#94a3b8;">Hello Merchant Name,</p>
                                        <p style="margin:6px 0 0;font-size:9px;color:#64748b;" x-text="body ? body.substring(0, 80) + '...' : 'Your message content will appear here...'"></p>
                                    </div>
                                    {{-- Mini Footer --}}
                                    <div style="padding:8px 16px;border-top:1px solid #1e293b;">
                                        <p style="margin:0;font-size:8px;color:#64748b;">{{ $siteName ?? 'Bridgenetic' }} - Unsubscribe</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-2 text-center">Emails use your branded dark template with header, footer, and unsubscribe link</p>
                    </div>
                </div>

                {{-- Quick Info --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                        <i class="fas fa-info-circle text-blue-500"></i> How it works
                    </h3>
                    <ul class="space-y-3 text-xs text-gray-600 dark:text-gray-400">
                        <li class="flex items-start gap-2.5">
                            <span class="w-5 h-5 bg-indigo-100 dark:bg-indigo-900/30 rounded-full flex items-center justify-center flex-shrink-0 text-[10px] font-bold text-indigo-600 dark:text-indigo-400">1</span>
                            <span>Choose custom content or a pre-built template</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="w-5 h-5 bg-indigo-100 dark:bg-indigo-900/30 rounded-full flex items-center justify-center flex-shrink-0 text-[10px] font-bold text-indigo-600 dark:text-indigo-400">2</span>
                            <span>Write your subject and message body</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="w-5 h-5 bg-indigo-100 dark:bg-indigo-900/30 rounded-full flex items-center justify-center flex-shrink-0 text-[10px] font-bold text-indigo-600 dark:text-indigo-400">3</span>
                            <span>Select recipients (all or specific merchants)</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="w-5 h-5 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center flex-shrink-0 text-[10px] font-bold text-green-600 dark:text-green-400">4</span>
                            <span>Email is sent with your branded template (header, footer, unsubscribe)</span>
                        </li>
                    </ul>
                </div>

                {{-- Variables --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                        <i class="fas fa-code text-purple-500"></i> Variables
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">Click to insert into body:</p>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" @click="insertVar('merchant_name')" class="px-2.5 py-1 rounded-lg text-xs bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 dark:hover:text-indigo-400 font-mono transition-colors">merchant_name</button>
                        <button type="button" @click="insertVar('business_name')" class="px-2.5 py-1 rounded-lg text-xs bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 dark:hover:text-indigo-400 font-mono transition-colors">business_name</button>
                        <button type="button" @click="insertVar('site_name')" class="px-2.5 py-1 rounded-lg text-xs bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 dark:hover:text-indigo-400 font-mono transition-colors">site_name</button>
                        <button type="button" @click="insertVar('support_email')" class="px-2.5 py-1 rounded-lg text-xs bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 dark:hover:text-indigo-400 font-mono transition-colors">support_email</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function emailComposer() {
    return {
        emailType: 'custom',
        selectedTemplate: '',
        recipientType: 'all',
        selectedMerchants: [],
        merchantSearch: '',
        subject: '{{ old("subject", "") }}',
        body: '{{ old("body", "") }}',

        insertTag(open, close) {
            const el = this.$refs.bodyEditor;
            const start = el.selectionStart;
            const end = el.selectionEnd;
            const text = el.value;
            const selected = text.substring(start, end);
            el.value = text.substring(0, start) + open + selected + close + text.substring(end);
            this.body = el.value;
            el.focus();
            el.setSelectionRange(start + open.length, start + open.length + selected.length);
        },

        insertVar(name) {
            const el = this.$refs.bodyEditor;
            const pos = el.selectionStart;
            const text = el.value;
            const variable = '{{' + name + '}}';
            el.value = text.substring(0, pos) + variable + text.substring(pos);
            this.body = el.value;
            el.focus();
            el.setSelectionRange(pos + variable.length, pos + variable.length);
        },

        confirmSend(event) {
            let count = this.recipientType === 'all' ? {{ $totalMerchants }} : this.selectedMerchants.length;
            if (count === 0) {
                alert('Please select at least one recipient.');
                return;
            }
            if (!this.subject.trim()) {
                alert('Please enter a subject line.');
                return;
            }
            if (!this.body.trim()) {
                alert('Please enter email content.');
                return;
            }
            if (confirm('Send this email to ' + count + ' merchant(s)?')) {
                event.target.submit();
            }
        }
    }
}
</script>
@endsection
