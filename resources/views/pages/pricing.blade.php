@extends('layouts.public')

@section('content')
<!-- Hero Banner -->
<section class="relative py-20 md:py-28 overflow-hidden">
    <!-- Background effects -->
    <div class="absolute inset-0 pointer-events-none">
        <div class="absolute top-0 left-1/4 w-[500px] h-[500px] bg-accent-purple/[0.07] rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 right-1/4 w-[400px] h-[400px] bg-accent-blue/[0.05] rounded-full blur-[100px]"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-accent-purple/10 border border-accent-purple/20 mb-6">
            <i class="fa-solid fa-tag text-accent-purple text-sm"></i>
            <span class="text-sm font-medium text-accent-purple">Transparent Pricing</span>
        </div>
        <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold font-display mb-6">
            Simple, <span class="bg-gradient-to-r from-accent-purple to-accent-blue bg-clip-text text-transparent">Transparent</span> Pricing
        </h1>
        <p class="text-lg md:text-xl text-gray-400 max-w-3xl mx-auto">
            No hidden fees. No surprises. Choose the plan that fits your business and scale as you grow. Pay only for what you use.
        </p>
    </div>
</section>

<!-- Pricing Tiers -->
<section class="relative py-16 md:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 lg:gap-10">

            <!-- Starter Tier -->
            <div class="relative bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8 flex flex-col transition-all duration-300 hover:border-white/[0.15] hover:shadow-lg hover:shadow-accent-purple/5">
                <div class="mb-6">
                    <div class="w-12 h-12 bg-accent-blue/10 rounded-xl flex items-center justify-center mb-4">
                        <i class="fa-solid fa-rocket text-accent-blue text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold font-display text-white mb-2">Starter</h3>
                    <p class="text-gray-400 text-sm">For small businesses getting started with digital payments.</p>
                </div>

                <div class="mb-6">
                    <div class="flex items-baseline gap-1">
                        <span class="text-4xl font-bold text-white">1.5%</span>
                        <span class="text-gray-400 text-sm">per transaction</span>
                    </div>
                    <p class="text-gray-500 text-sm mt-1">+ ₦10 flat fee</p>
                </div>

                <ul class="space-y-3 mb-8 flex-grow">
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Up to 5 virtual accounts</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Basic payment collection</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Webhook notifications</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Email support</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Standard settlement (T+1)</span>
                    </li>
                </ul>

                <a href="{{ route('register') }}" class="block w-full text-center px-6 py-3 rounded-xl border border-white/[0.15] text-white font-semibold hover:bg-white/[0.05] transition-all duration-300">
                    Get Started
                </a>
            </div>

            <!-- Growth Tier (Recommended) -->
            <div class="relative bg-white/[0.03] backdrop-blur-xl border-2 border-accent-purple/50 rounded-2xl p-8 flex flex-col shadow-lg shadow-accent-purple/10 scale-[1.02] md:scale-105">
                <!-- Popular badge -->
                <div class="absolute -top-4 left-1/2 -translate-x-1/2">
                    <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-gradient-to-r from-accent-purple to-accent-blue text-white text-xs font-semibold shadow-lg shadow-accent-purple/30">
                        <i class="fa-solid fa-star text-[10px]"></i>
                        Most Popular
                    </span>
                </div>

                <div class="mb-6 mt-2">
                    <div class="w-12 h-12 bg-accent-purple/10 rounded-xl flex items-center justify-center mb-4">
                        <i class="fa-solid fa-chart-line text-accent-purple text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold font-display text-white mb-2">Growth</h3>
                    <p class="text-gray-400 text-sm">For growing businesses that need more power and flexibility.</p>
                </div>

                <div class="mb-6">
                    <div class="flex items-baseline gap-1">
                        <span class="text-4xl font-bold text-white">1.2%</span>
                        <span class="text-gray-400 text-sm">per transaction</span>
                    </div>
                    <p class="text-gray-500 text-sm mt-1">+ ₦5 flat fee</p>
                </div>

                <ul class="space-y-3 mb-8 flex-grow">
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Unlimited virtual accounts</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Advanced payment collection</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Webhook notifications + retries</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Priority email & chat support</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Same-day settlement (T+0)</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Merchant wallet & sub-accounts</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Custom webhook endpoints</span>
                    </li>
                </ul>

                <a href="{{ route('register') }}" class="block w-full text-center px-6 py-3 rounded-xl bg-gradient-to-r from-accent-purple to-accent-blue text-white font-semibold hover:shadow-lg hover:shadow-accent-purple/30 transition-all duration-300">
                    Get Started
                </a>
            </div>

            <!-- Enterprise Tier -->
            <div class="relative bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8 flex flex-col transition-all duration-300 hover:border-white/[0.15] hover:shadow-lg hover:shadow-accent-purple/5">
                <div class="mb-6">
                    <div class="w-12 h-12 bg-accent-cyan/10 rounded-xl flex items-center justify-center mb-4">
                        <i class="fa-solid fa-building text-accent-cyan text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold font-display text-white mb-2">Enterprise</h3>
                    <p class="text-gray-400 text-sm">For large organizations with custom requirements and high volume.</p>
                </div>

                <div class="mb-6">
                    <div class="flex items-baseline gap-1">
                        <span class="text-4xl font-bold text-white">Custom</span>
                    </div>
                    <p class="text-gray-500 text-sm mt-1">Volume-based pricing</p>
                </div>

                <ul class="space-y-3 mb-8 flex-grow">
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Everything in Growth</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Dedicated account manager</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Custom API rate limits</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">24/7 phone & Slack support</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">Instant settlement</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">SLA guarantees (99.99% uptime)</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1 text-sm"></i>
                        <span class="text-gray-300 text-sm">White-label options</span>
                    </li>
                </ul>

                <a href="{{ route('register') }}" class="block w-full text-center px-6 py-3 rounded-xl border border-white/[0.15] text-white font-semibold hover:bg-white/[0.05] transition-all duration-300">
                    Contact Sales
                </a>
            </div>

        </div>
    </div>
</section>

<!-- Feature Comparison Table -->
<section class="relative py-16 md:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl md:text-4xl font-bold font-display mb-4">Compare Plans</h2>
            <p class="text-gray-400 text-lg max-w-2xl mx-auto">See which plan is right for your business with a detailed feature breakdown.</p>
        </div>

        <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-white/[0.08]">
                            <th class="px-6 py-4 text-sm font-semibold text-gray-300">Feature</th>
                            <th class="px-6 py-4 text-sm font-semibold text-gray-300 text-center">Starter</th>
                            <th class="px-6 py-4 text-sm font-semibold text-accent-purple text-center">Growth</th>
                            <th class="px-6 py-4 text-sm font-semibold text-gray-300 text-center">Enterprise</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.05]">
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-300">Virtual Accounts</td>
                            <td class="px-6 py-4 text-sm text-gray-400 text-center">Up to 5</td>
                            <td class="px-6 py-4 text-sm text-gray-400 text-center">Unlimited</td>
                            <td class="px-6 py-4 text-sm text-gray-400 text-center">Unlimited</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-300">Payment Collection</td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-300">Webhook Notifications</td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-300">Webhook Retries</td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-xmark text-gray-600"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-300">Merchant Wallet</td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-xmark text-gray-600"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-300">Settlement Speed</td>
                            <td class="px-6 py-4 text-sm text-gray-400 text-center">T+1</td>
                            <td class="px-6 py-4 text-sm text-gray-400 text-center">T+0</td>
                            <td class="px-6 py-4 text-sm text-gray-400 text-center">Instant</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-300">Dedicated Account Manager</td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-xmark text-gray-600"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-xmark text-gray-600"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-300">SLA Guarantee</td>
                            <td class="px-6 py-4 text-sm text-gray-400 text-center">99.9%</td>
                            <td class="px-6 py-4 text-sm text-gray-400 text-center">99.95%</td>
                            <td class="px-6 py-4 text-sm text-gray-400 text-center">99.99%</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-300">White-label Options</td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-xmark text-gray-600"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-xmark text-gray-600"></i></td>
                            <td class="px-6 py-4 text-center"><i class="fa-solid fa-check text-green-400"></i></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="relative py-16 md:py-24">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl md:text-4xl font-bold font-display mb-4">Frequently Asked Questions</h2>
            <p class="text-gray-400 text-lg">Got questions? We've got answers.</p>
        </div>

        <div class="space-y-4" x-data="{ openFaq: null }">
            <!-- FAQ Item 1 -->
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-xl overflow-hidden">
                <button @click="openFaq = openFaq === 1 ? null : 1" class="w-full flex items-center justify-between px-6 py-4 text-left">
                    <span class="text-white font-medium">Are there any hidden fees?</span>
                    <i class="fa-solid fa-chevron-down text-gray-400 text-sm transition-transform duration-300" :class="{ 'rotate-180': openFaq === 1 }"></i>
                </button>
                <div x-show="openFaq === 1" x-collapse class="px-6 pb-4">
                    <p class="text-gray-400 text-sm">No. What you see is what you pay. Our pricing is fully transparent with no setup fees, no monthly minimums, and no hidden charges. You only pay the transaction fee when money moves.</p>
                </div>
            </div>

            <!-- FAQ Item 2 -->
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-xl overflow-hidden">
                <button @click="openFaq = openFaq === 2 ? null : 2" class="w-full flex items-center justify-between px-6 py-4 text-left">
                    <span class="text-white font-medium">Can I switch plans later?</span>
                    <i class="fa-solid fa-chevron-down text-gray-400 text-sm transition-transform duration-300" :class="{ 'rotate-180': openFaq === 2 }"></i>
                </button>
                <div x-show="openFaq === 2" x-collapse class="px-6 pb-4">
                    <p class="text-gray-400 text-sm">Absolutely. You can upgrade or downgrade your plan at any time. Changes take effect immediately and billing is prorated for the remainder of your cycle.</p>
                </div>
            </div>

            <!-- FAQ Item 3 -->
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-xl overflow-hidden">
                <button @click="openFaq = openFaq === 3 ? null : 3" class="w-full flex items-center justify-between px-6 py-4 text-left">
                    <span class="text-white font-medium">What payment methods are supported?</span>
                    <i class="fa-solid fa-chevron-down text-gray-400 text-sm transition-transform duration-300" :class="{ 'rotate-180': openFaq === 3 }"></i>
                </button>
                <div x-show="openFaq === 3" x-collapse class="px-6 pb-4">
                    <p class="text-gray-400 text-sm">We support bank transfers via virtual accounts, direct debit, and card payments. All plans include access to our full range of payment collection methods.</p>
                </div>
            </div>

            <!-- FAQ Item 4 -->
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-xl overflow-hidden">
                <button @click="openFaq = openFaq === 4 ? null : 4" class="w-full flex items-center justify-between px-6 py-4 text-left">
                    <span class="text-white font-medium">How do I get started with Enterprise?</span>
                    <i class="fa-solid fa-chevron-down text-gray-400 text-sm transition-transform duration-300" :class="{ 'rotate-180': openFaq === 4 }"></i>
                </button>
                <div x-show="openFaq === 4" x-collapse class="px-6 pb-4">
                    <p class="text-gray-400 text-sm">Contact our sales team by registering an account and requesting an Enterprise upgrade. We'll work with you to create a custom plan tailored to your volume and requirements.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="relative py-16 md:py-24">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-10 md:p-14">
            <h2 class="text-3xl md:text-4xl font-bold font-display mb-4">Ready to Get Started?</h2>
            <p class="text-gray-400 text-lg mb-8 max-w-2xl mx-auto">
                Join hundreds of businesses using Bridgenetic to power their payment infrastructure. Start collecting payments in minutes.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ route('register') }}" class="inline-flex items-center gap-2 px-8 py-3.5 rounded-xl bg-gradient-to-r from-accent-purple to-accent-blue text-white font-semibold hover:shadow-lg hover:shadow-accent-purple/30 transition-all duration-300">
                    Create Free Account
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
                <a href="{{ route('pages.developers') }}" class="inline-flex items-center gap-2 px-8 py-3.5 rounded-xl border border-white/[0.15] text-white font-semibold hover:bg-white/[0.05] transition-all duration-300">
                    View API Docs
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
