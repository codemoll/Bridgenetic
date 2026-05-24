@extends('layouts.public')

@section('content')
<!-- Hero Banner -->
<section class="relative py-24 md:py-32 overflow-hidden">
    <!-- Background effects -->
    <div class="absolute inset-0 pointer-events-none">
        <div class="absolute top-0 right-1/4 w-[500px] h-[500px] bg-accent-purple/[0.07] rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-1/4 w-[400px] h-[400px] bg-accent-blue/[0.05] rounded-full blur-[100px]"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-accent-purple/10 border border-accent-purple/20 mb-6">
            <i class="fa-solid fa-code text-accent-purple text-sm"></i>
            <span class="text-sm font-medium text-accent-purple">Developer Platform</span>
        </div>
        <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold font-display mb-6">
            Build with <span class="bg-gradient-to-r from-accent-purple to-accent-blue bg-clip-text text-transparent">Bridgenetic's APIs</span>
        </h1>
        <p class="text-lg md:text-xl text-gray-400 max-w-3xl mx-auto mb-10">
            Integrate powerful payment infrastructure into your applications with our RESTful APIs, comprehensive SDKs, and real-time webhooks.
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 px-8 py-4 bg-gradient-to-r from-accent-purple to-accent-blue text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-accent-purple/30 transition-all duration-300">
                <i class="fa-solid fa-rocket"></i>
                Get API Keys
            </a>
            <a href="{{ route('pages.documentation') }}" class="inline-flex items-center justify-center gap-2 px-8 py-4 bg-white/[0.05] border border-white/[0.1] text-white font-semibold rounded-xl hover:bg-white/[0.08] transition-all duration-300">
                <i class="fa-solid fa-book"></i>
                View Documentation
            </a>
        </div>
    </div>
</section>

<!-- REST API Overview -->
<section class="py-20 md:py-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-4xl font-bold font-display mb-4">RESTful API</h2>
            <p class="text-gray-400 text-lg max-w-2xl mx-auto">
                A modern, versioned REST API with predictable JSON responses and comprehensive error handling.
            </p>
        </div>

        <div class="grid md:grid-cols-3 gap-8">
            <!-- JSON Responses -->
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8 hover:border-accent-purple/30 transition-all duration-300">
                <div class="w-14 h-14 bg-gradient-to-br from-accent-purple/20 to-accent-blue/20 rounded-xl flex items-center justify-center mb-6">
                    <i class="fa-solid fa-brackets-curly text-accent-purple text-xl"></i>
                </div>
                <h3 class="text-xl font-semibold mb-3">JSON Responses</h3>
                <p class="text-gray-400 leading-relaxed">
                    All API endpoints return structured JSON responses with consistent formatting, pagination metadata, and descriptive error messages.
                </p>
            </div>

            <!-- Versioned Endpoints -->
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8 hover:border-accent-purple/30 transition-all duration-300">
                <div class="w-14 h-14 bg-gradient-to-br from-accent-purple/20 to-accent-blue/20 rounded-xl flex items-center justify-center mb-6">
                    <i class="fa-solid fa-code-branch text-accent-blue text-xl"></i>
                </div>
                <h3 class="text-xl font-semibold mb-3">Versioned Endpoints</h3>
                <p class="text-gray-400 leading-relaxed">
                    API versioning via URL path (<code class="text-accent-purple">/api/v1/</code>) ensures backward compatibility as we evolve the platform.
                </p>
            </div>

            <!-- Resource-Based -->
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8 hover:border-accent-purple/30 transition-all duration-300">
                <div class="w-14 h-14 bg-gradient-to-br from-accent-purple/20 to-accent-blue/20 rounded-xl flex items-center justify-center mb-6">
                    <i class="fa-solid fa-sitemap text-accent-cyan text-xl"></i>
                </div>
                <h3 class="text-xl font-semibold mb-3">Resource-Based</h3>
                <p class="text-gray-400 leading-relaxed">
                    Intuitive resource-oriented URLs following REST conventions. Create, read, update, and manage payment resources with standard HTTP methods.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Authentication Section -->
<section class="py-20 md:py-28 border-t border-white/[0.05]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-16 items-center">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-accent-blue/10 border border-accent-blue/20 mb-6">
                    <i class="fa-solid fa-key text-accent-blue text-xs"></i>
                    <span class="text-xs font-medium text-accent-blue">Security</span>
                </div>
                <h2 class="text-3xl md:text-4xl font-bold font-display mb-6">API Key + Signature Authentication</h2>
                <p class="text-gray-400 text-lg mb-8 leading-relaxed">
                    Every API request is secured with a two-layer authentication model combining API keys for identification and HMAC signatures for request integrity verification.
                </p>

                <div class="space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="w-8 h-8 bg-accent-purple/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-fingerprint text-accent-purple text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold mb-1">API Key Identification</h4>
                            <p class="text-gray-400 text-sm">Each request includes your unique API key in the header to identify your merchant account.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="w-8 h-8 bg-accent-blue/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-shield-halved text-accent-blue text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold mb-1">HMAC Signature Verification</h4>
                            <p class="text-gray-400 text-sm">Request payloads are signed with your secret key using HMAC-SHA256, preventing tampering and replay attacks.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="w-8 h-8 bg-accent-cyan/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-lock text-accent-cyan text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold mb-1">TLS Encryption</h4>
                            <p class="text-gray-400 text-sm">All API communication is encrypted over HTTPS/TLS 1.2+ ensuring data privacy in transit.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Auth code example -->
            <div class="bg-dark-800 rounded-xl p-6 font-mono text-sm overflow-x-auto">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-white/[0.08]">
                    <div class="w-3 h-3 rounded-full bg-red-500/60"></div>
                    <div class="w-3 h-3 rounded-full bg-yellow-500/60"></div>
                    <div class="w-3 h-3 rounded-full bg-green-500/60"></div>
                    <span class="ml-2 text-gray-500 text-xs">Authentication Headers</span>
                </div>
<pre class="text-gray-300 leading-relaxed"><span class="text-accent-purple">// Required headers for every API request</span>
<span class="text-accent-blue">X-API-Key:</span> your_api_key_here
<span class="text-accent-blue">X-Signature:</span> hmac_sha256(request_body, secret_key)
<span class="text-accent-blue">X-Timestamp:</span> 1700000000
<span class="text-accent-blue">Content-Type:</span> application/json</pre>
            </div>
        </div>
    </div>
</section>

<!-- Webhook Integration -->
<section class="py-20 md:py-28 border-t border-white/[0.05]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-16 items-center">
            <!-- Webhook info -->
            <div class="order-2 lg:order-1">
                <div class="bg-dark-800 rounded-xl p-6 font-mono text-sm overflow-x-auto">
                    <div class="flex items-center gap-2 mb-4 pb-4 border-b border-white/[0.08]">
                        <div class="w-3 h-3 rounded-full bg-red-500/60"></div>
                        <div class="w-3 h-3 rounded-full bg-yellow-500/60"></div>
                        <div class="w-3 h-3 rounded-full bg-green-500/60"></div>
                        <span class="ml-2 text-gray-500 text-xs">Webhook Payload Example</span>
                    </div>
<pre class="text-gray-300 leading-relaxed">{
  <span class="text-accent-blue">"event"</span>: <span class="text-green-400">"deposit.completed"</span>,
  <span class="text-accent-blue">"timestamp"</span>: <span class="text-orange-400">1700000000</span>,
  <span class="text-accent-blue">"data"</span>: {
    <span class="text-accent-blue">"transaction_id"</span>: <span class="text-green-400">"txn_abc123"</span>,
    <span class="text-accent-blue">"amount"</span>: <span class="text-orange-400">50000</span>,
    <span class="text-accent-blue">"currency"</span>: <span class="text-green-400">"NGN"</span>,
    <span class="text-accent-blue">"status"</span>: <span class="text-green-400">"completed"</span>
  },
  <span class="text-accent-blue">"signature"</span>: <span class="text-green-400">"hmac_sha256_hash..."</span>
}</pre>
                </div>
            </div>

            <div class="order-1 lg:order-2">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-green-500/10 border border-green-500/20 mb-6">
                    <i class="fa-solid fa-bell text-green-400 text-xs"></i>
                    <span class="text-xs font-medium text-green-400">Real-time Events</span>
                </div>
                <h2 class="text-3xl md:text-4xl font-bold font-display mb-6">Webhook Integration</h2>
                <p class="text-gray-400 text-lg mb-8 leading-relaxed">
                    Receive real-time notifications for payment events. Our webhook system ensures reliable delivery with automatic retries and signature verification.
                </p>

                <div class="space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="w-8 h-8 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-bolt text-green-400 text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold mb-1">Real-time Notifications</h4>
                            <p class="text-gray-400 text-sm">Instant HTTP POST callbacks when deposits, withdrawals, or account events occur.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="w-8 h-8 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-rotate text-green-400 text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold mb-1">Automatic Retry Logic</h4>
                            <p class="text-gray-400 text-sm">Failed deliveries are retried with exponential backoff up to 5 times over 24 hours.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="w-8 h-8 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-check-double text-green-400 text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold mb-1">Signature Verification</h4>
                            <p class="text-gray-400 text-sm">Every webhook includes an HMAC signature so you can verify it originated from Bridgenetic.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Code Examples (Tabbed) -->
<section class="py-20 md:py-28 border-t border-white/[0.05]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-4xl font-bold font-display mb-4">Code Examples</h2>
            <p class="text-gray-400 text-lg max-w-2xl mx-auto">
                Get started quickly with examples in your preferred language. Create virtual accounts and initiate deposits in minutes.
            </p>
        </div>

        <!-- Tabbed Code Interface -->
        <div class="max-w-4xl mx-auto" x-data="{ activeTab: 'php' }">
            <!-- Tab Buttons -->
            <div class="flex gap-1 p-1 bg-dark-800 rounded-xl mb-6 w-fit mx-auto">
                <button @click="activeTab = 'php'"
                    :class="activeTab === 'php' ? 'bg-accent-purple text-white shadow-lg shadow-accent-purple/20' : 'text-gray-400 hover:text-white'"
                    class="px-6 py-2.5 rounded-lg font-medium text-sm transition-all duration-200">
                    <i class="fa-brands fa-php mr-2"></i>PHP
                </button>
                <button @click="activeTab = 'node'"
                    :class="activeTab === 'node' ? 'bg-accent-purple text-white shadow-lg shadow-accent-purple/20' : 'text-gray-400 hover:text-white'"
                    class="px-6 py-2.5 rounded-lg font-medium text-sm transition-all duration-200">
                    <i class="fa-brands fa-node-js mr-2"></i>Node.js
                </button>
                <button @click="activeTab = 'python'"
                    :class="activeTab === 'python' ? 'bg-accent-purple text-white shadow-lg shadow-accent-purple/20' : 'text-gray-400 hover:text-white'"
                    class="px-6 py-2.5 rounded-lg font-medium text-sm transition-all duration-200">
                    <i class="fa-brands fa-python mr-2"></i>Python
                </button>
            </div>

            <!-- PHP Example -->
            <div x-show="activeTab === 'php'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                <div class="bg-dark-800 rounded-xl p-6 font-mono text-sm overflow-x-auto">
                    <div class="flex items-center justify-between mb-4 pb-4 border-b border-white/[0.08]">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-red-500/60"></div>
                            <div class="w-3 h-3 rounded-full bg-yellow-500/60"></div>
                            <div class="w-3 h-3 rounded-full bg-green-500/60"></div>
                            <span class="ml-2 text-gray-500 text-xs">create-virtual-account.php</span>
                        </div>
                    </div>
<pre class="text-gray-300 leading-relaxed"><span class="text-gray-500">&lt;?php</span>

<span class="text-accent-purple">$apiKey</span> = <span class="text-green-400">'your_api_key'</span>;
<span class="text-accent-purple">$secretKey</span> = <span class="text-green-400">'your_secret_key'</span>;

<span class="text-accent-purple">$payload</span> = <span class="text-accent-blue">json_encode</span>([
    <span class="text-green-400">'customer_name'</span> => <span class="text-green-400">'John Doe'</span>,
    <span class="text-green-400">'customer_email'</span> => <span class="text-green-400">'john@example.com'</span>,
    <span class="text-green-400">'bank_code'</span> => <span class="text-green-400">'058'</span>,
    <span class="text-green-400">'currency'</span> => <span class="text-green-400">'NGN'</span>,
]);

<span class="text-accent-purple">$signature</span> = <span class="text-accent-blue">hash_hmac</span>(<span class="text-green-400">'sha256'</span>, <span class="text-accent-purple">$payload</span>, <span class="text-accent-purple">$secretKey</span>);

<span class="text-accent-purple">$ch</span> = <span class="text-accent-blue">curl_init</span>(<span class="text-green-400">'https://api.bridgenetic.com/api/v1/virtual-accounts'</span>);
<span class="text-accent-blue">curl_setopt_array</span>(<span class="text-accent-purple">$ch</span>, [
    <span class="text-accent-blue">CURLOPT_POST</span> => <span class="text-orange-400">true</span>,
    <span class="text-accent-blue">CURLOPT_RETURNTRANSFER</span> => <span class="text-orange-400">true</span>,
    <span class="text-accent-blue">CURLOPT_HTTPHEADER</span> => [
        <span class="text-green-400">'Content-Type: application/json'</span>,
        <span class="text-green-400">'X-API-Key: '</span> . <span class="text-accent-purple">$apiKey</span>,
        <span class="text-green-400">'X-Signature: '</span> . <span class="text-accent-purple">$signature</span>,
    ],
    <span class="text-accent-blue">CURLOPT_POSTFIELDS</span> => <span class="text-accent-purple">$payload</span>,
]);

<span class="text-accent-purple">$response</span> = <span class="text-accent-blue">json_decode</span>(<span class="text-accent-blue">curl_exec</span>(<span class="text-accent-purple">$ch</span>), <span class="text-orange-400">true</span>);
<span class="text-accent-blue">curl_close</span>(<span class="text-accent-purple">$ch</span>);

<span class="text-accent-blue">echo</span> <span class="text-accent-purple">$response</span>[<span class="text-green-400">'data'</span>][<span class="text-green-400">'account_number'</span>];
<span class="text-gray-500">// Output: "0123456789"</span></pre>
                </div>
            </div>

            <!-- Node.js Example -->
            <div x-show="activeTab === 'node'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                <div class="bg-dark-800 rounded-xl p-6 font-mono text-sm overflow-x-auto">
                    <div class="flex items-center justify-between mb-4 pb-4 border-b border-white/[0.08]">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-red-500/60"></div>
                            <div class="w-3 h-3 rounded-full bg-yellow-500/60"></div>
                            <div class="w-3 h-3 rounded-full bg-green-500/60"></div>
                            <span class="ml-2 text-gray-500 text-xs">create-virtual-account.js</span>
                        </div>
                    </div>
<pre class="text-gray-300 leading-relaxed"><span class="text-accent-blue">const</span> crypto = <span class="text-accent-blue">require</span>(<span class="text-green-400">'crypto'</span>);

<span class="text-accent-blue">const</span> apiKey = <span class="text-green-400">'your_api_key'</span>;
<span class="text-accent-blue">const</span> secretKey = <span class="text-green-400">'your_secret_key'</span>;

<span class="text-accent-blue">const</span> payload = <span class="text-accent-blue">JSON</span>.<span class="text-accent-blue">stringify</span>({
    <span class="text-accent-purple">customer_name</span>: <span class="text-green-400">'John Doe'</span>,
    <span class="text-accent-purple">customer_email</span>: <span class="text-green-400">'john@example.com'</span>,
    <span class="text-accent-purple">bank_code</span>: <span class="text-green-400">'058'</span>,
    <span class="text-accent-purple">currency</span>: <span class="text-green-400">'NGN'</span>,
});

<span class="text-accent-blue">const</span> signature = crypto
    .<span class="text-accent-blue">createHmac</span>(<span class="text-green-400">'sha256'</span>, secretKey)
    .<span class="text-accent-blue">update</span>(payload)
    .<span class="text-accent-blue">digest</span>(<span class="text-green-400">'hex'</span>);

<span class="text-accent-blue">const</span> response = <span class="text-accent-blue">await</span> <span class="text-accent-blue">fetch</span>(
    <span class="text-green-400">'https://api.bridgenetic.com/api/v1/virtual-accounts'</span>,
    {
        <span class="text-accent-purple">method</span>: <span class="text-green-400">'POST'</span>,
        <span class="text-accent-purple">headers</span>: {
            <span class="text-green-400">'Content-Type'</span>: <span class="text-green-400">'application/json'</span>,
            <span class="text-green-400">'X-API-Key'</span>: apiKey,
            <span class="text-green-400">'X-Signature'</span>: signature,
        },
        <span class="text-accent-purple">body</span>: payload,
    }
);

<span class="text-accent-blue">const</span> data = <span class="text-accent-blue">await</span> response.<span class="text-accent-blue">json</span>();
console.<span class="text-accent-blue">log</span>(data.data.account_number);
<span class="text-gray-500">// Output: "0123456789"</span></pre>
                </div>
            </div>

            <!-- Python Example -->
            <div x-show="activeTab === 'python'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                <div class="bg-dark-800 rounded-xl p-6 font-mono text-sm overflow-x-auto">
                    <div class="flex items-center justify-between mb-4 pb-4 border-b border-white/[0.08]">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-red-500/60"></div>
                            <div class="w-3 h-3 rounded-full bg-yellow-500/60"></div>
                            <div class="w-3 h-3 rounded-full bg-green-500/60"></div>
                            <span class="ml-2 text-gray-500 text-xs">create_virtual_account.py</span>
                        </div>
                    </div>
<pre class="text-gray-300 leading-relaxed"><span class="text-accent-blue">import</span> hmac
<span class="text-accent-blue">import</span> hashlib
<span class="text-accent-blue">import</span> json
<span class="text-accent-blue">import</span> requests

api_key = <span class="text-green-400">'your_api_key'</span>
secret_key = <span class="text-green-400">'your_secret_key'</span>

payload = json.<span class="text-accent-blue">dumps</span>({
    <span class="text-green-400">'customer_name'</span>: <span class="text-green-400">'John Doe'</span>,
    <span class="text-green-400">'customer_email'</span>: <span class="text-green-400">'john@example.com'</span>,
    <span class="text-green-400">'bank_code'</span>: <span class="text-green-400">'058'</span>,
    <span class="text-green-400">'currency'</span>: <span class="text-green-400">'NGN'</span>,
})

signature = hmac.<span class="text-accent-blue">new</span>(
    secret_key.<span class="text-accent-blue">encode</span>(),
    payload.<span class="text-accent-blue">encode</span>(),
    hashlib.sha256
).<span class="text-accent-blue">hexdigest</span>()

response = requests.<span class="text-accent-blue">post</span>(
    <span class="text-green-400">'https://api.bridgenetic.com/api/v1/virtual-accounts'</span>,
    <span class="text-accent-purple">headers</span>={
        <span class="text-green-400">'Content-Type'</span>: <span class="text-green-400">'application/json'</span>,
        <span class="text-green-400">'X-API-Key'</span>: api_key,
        <span class="text-green-400">'X-Signature'</span>: signature,
    },
    <span class="text-accent-purple">data</span>=payload,
)

data = response.<span class="text-accent-blue">json</span>()
<span class="text-accent-blue">print</span>(data[<span class="text-green-400">'data'</span>][<span class="text-green-400">'account_number'</span>])
<span class="text-gray-500"># Output: "0123456789"</span></pre>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-20 md:py-28 border-t border-white/[0.05]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="relative bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-3xl p-12 md:p-16 text-center overflow-hidden">
            <!-- Background glow -->
            <div class="absolute inset-0 pointer-events-none">
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[400px] h-[400px] bg-accent-purple/[0.08] rounded-full blur-[100px]"></div>
            </div>

            <div class="relative">
                <h2 class="text-3xl md:text-4xl font-bold font-display mb-4">Ready to Start Building?</h2>
                <p class="text-gray-400 text-lg max-w-2xl mx-auto mb-8">
                    Create your free account, generate API keys, and start integrating Bridgenetic's payment infrastructure in minutes.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 px-8 py-4 bg-gradient-to-r from-accent-purple to-accent-blue text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-accent-purple/30 transition-all duration-300">
                        <i class="fa-solid fa-user-plus"></i>
                        Create Free Account
                    </a>
                    <a href="{{ route('pages.documentation') }}" class="inline-flex items-center justify-center gap-2 px-8 py-4 bg-white/[0.05] border border-white/[0.1] text-white font-semibold rounded-xl hover:bg-white/[0.08] transition-all duration-300">
                        <i class="fa-solid fa-book-open"></i>
                        Read the Docs
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
