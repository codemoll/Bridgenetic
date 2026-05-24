@extends('layouts.public')

@section('content')
<!-- Hero Banner -->
<section class="relative overflow-hidden py-20 sm:py-28 lg:py-36">
    <!-- Background gradient orbs -->
    <div class="absolute inset-0 pointer-events-none">
        <div class="absolute top-0 left-1/4 w-[500px] h-[500px] bg-accent-purple/[0.07] rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 right-1/4 w-[400px] h-[400px] bg-accent-blue/[0.05] rounded-full blur-[100px]"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-accent-purple/10 border border-accent-purple/20 mb-6">
            <i class="fa-solid fa-cube text-accent-purple text-sm"></i>
            <span class="text-sm font-medium text-accent-purple">Payment Products</span>
        </div>
        <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-bold tracking-tight mb-6">
            <span class="bg-gradient-to-r from-white via-white to-gray-400 bg-clip-text text-transparent">Complete Payment</span>
            <br>
            <span class="bg-gradient-to-r from-accent-purple to-accent-blue bg-clip-text text-transparent">Infrastructure</span>
        </h1>
        <p class="max-w-2xl mx-auto text-lg sm:text-xl text-gray-400 leading-relaxed">
            Everything you need to accept, manage, and settle payments across Africa. Built for developers, designed for scale.
        </p>
    </div>
</section>

<!-- Virtual Accounts Section -->
<section class="py-16 sm:py-20 lg:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-accent-purple/10 border border-accent-purple/20 mb-4">
                    <span class="text-xs font-medium text-accent-purple uppercase tracking-wider">Virtual Accounts</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-white mb-4">
                    Dedicated Virtual Accounts for Every Customer
                </h2>
                <p class="text-gray-400 text-lg leading-relaxed mb-6">
                    Generate unique virtual bank accounts for each of your customers. Automatically reconcile incoming payments and eliminate manual tracking.
                </p>
                <ul class="space-y-3">
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-purple mt-1"></i>
                        <span class="text-gray-300">Instant account generation via API</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-purple mt-1"></i>
                        <span class="text-gray-300">Automatic payment reconciliation</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-purple mt-1"></i>
                        <span class="text-gray-300">Multi-currency support</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-purple mt-1"></i>
                        <span class="text-gray-300">Real-time deposit notifications</span>
                    </li>
                </ul>
            </div>
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8 sm:p-10">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-accent-purple to-accent-blue rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-building-columns text-white text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-display text-lg font-semibold text-white">Virtual Accounts</h3>
                        <p class="text-sm text-gray-400">Automated collection</p>
                    </div>
                </div>
                <div class="space-y-4">
                    <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05]">
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-sm text-gray-400">Account Number</span>
                            <span class="text-xs text-accent-purple font-medium">Active</span>
                        </div>
                        <span class="text-white font-mono text-lg">8012345678</span>
                    </div>
                    <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05]">
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-sm text-gray-400">Bank Name</span>
                            <span class="text-xs text-green-400 font-medium">Verified</span>
                        </div>
                        <span class="text-white font-medium">Wema Bank (VFD)</span>
                    </div>
                    <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05]">
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-sm text-gray-400">Customer Reference</span>
                        </div>
                        <span class="text-white font-mono">cust_7x8k2m9p</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Payment Collection Section -->
<section class="py-16 sm:py-20 lg:py-24 relative">
    <div class="absolute inset-0 bg-gradient-to-b from-transparent via-accent-purple/[0.02] to-transparent pointer-events-none"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div class="order-2 lg:order-1">
                <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8 sm:p-10">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-12 h-12 bg-gradient-to-br from-accent-blue to-accent-cyan rounded-xl flex items-center justify-center">
                            <i class="fa-solid fa-money-bill-transfer text-white text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-display text-lg font-semibold text-white">Payment Methods</h3>
                            <p class="text-sm text-gray-400">Multiple channels</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05] flex items-center gap-3">
                            <i class="fa-solid fa-building text-accent-blue"></i>
                            <span class="text-gray-300 text-sm">Bank Transfer</span>
                        </div>
                        <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05] flex items-center gap-3">
                            <i class="fa-solid fa-credit-card text-accent-purple"></i>
                            <span class="text-gray-300 text-sm">Card Payments</span>
                        </div>
                        <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05] flex items-center gap-3">
                            <i class="fa-solid fa-mobile-screen text-accent-cyan"></i>
                            <span class="text-gray-300 text-sm">Mobile Money</span>
                        </div>
                        <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05] flex items-center gap-3">
                            <i class="fa-solid fa-qrcode text-green-400"></i>
                            <span class="text-gray-300 text-sm">USSD</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="order-1 lg:order-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-accent-blue/10 border border-accent-blue/20 mb-4">
                    <span class="text-xs font-medium text-accent-blue uppercase tracking-wider">Payment Collection</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-white mb-4">
                    Accept Payments via Bank Transfer, Cards & Mobile Money
                </h2>
                <p class="text-gray-400 text-lg leading-relaxed mb-6">
                    Offer your customers multiple ways to pay. From bank transfers to card payments and mobile money — all unified under a single API.
                </p>
                <ul class="space-y-3">
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-blue mt-1"></i>
                        <span class="text-gray-300">Unified API for all payment methods</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-blue mt-1"></i>
                        <span class="text-gray-300">Instant payment confirmation</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-blue mt-1"></i>
                        <span class="text-gray-300">PCI-DSS compliant card processing</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Merchant Wallets Section -->
<section class="py-16 sm:py-20 lg:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-accent-cyan/10 border border-accent-cyan/20 mb-4">
                    <span class="text-xs font-medium text-accent-cyan uppercase tracking-wider">Merchant Wallets</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-white mb-4">
                    Real-Time Balance Tracking & Management
                </h2>
                <p class="text-gray-400 text-lg leading-relaxed mb-6">
                    Monitor your funds in real time. Track every inflow and outflow with a comprehensive wallet ledger designed for transparency.
                </p>
                <ul class="space-y-3">
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-cyan mt-1"></i>
                        <span class="text-gray-300">Real-time balance updates</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-cyan mt-1"></i>
                        <span class="text-gray-300">Detailed transaction ledger</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-cyan mt-1"></i>
                        <span class="text-gray-300">Multi-currency wallet support</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-cyan mt-1"></i>
                        <span class="text-gray-300">Programmatic fund management</span>
                    </li>
                </ul>
            </div>
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8 sm:p-10">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-accent-cyan to-accent-blue rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-wallet text-white text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-display text-lg font-semibold text-white">Wallet Overview</h3>
                        <p class="text-sm text-gray-400">Live balance</p>
                    </div>
                </div>
                <div class="space-y-4">
                    <div class="bg-dark-800/50 rounded-xl p-5 border border-white/[0.05]">
                        <span class="text-sm text-gray-400 block mb-1">Available Balance</span>
                        <span class="text-3xl font-bold text-white font-display">₦2,450,000</span>
                        <span class="text-sm text-green-400 ml-2">+12.5%</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05]">
                            <span class="text-xs text-gray-400 block mb-1">Today's Inflow</span>
                            <span class="text-lg font-semibold text-green-400">+₦340,000</span>
                        </div>
                        <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05]">
                            <span class="text-xs text-gray-400 block mb-1">Pending</span>
                            <span class="text-lg font-semibold text-yellow-400">₦85,000</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Automated Settlements Section -->
<section class="py-16 sm:py-20 lg:py-24 relative">
    <div class="absolute inset-0 bg-gradient-to-b from-transparent via-accent-blue/[0.02] to-transparent pointer-events-none"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div class="order-2 lg:order-1">
                <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8 sm:p-10">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-accent-cyan rounded-xl flex items-center justify-center">
                            <i class="fa-solid fa-arrow-right-arrow-left text-white text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-display text-lg font-semibold text-white">Settlement Schedule</h3>
                            <p class="text-sm text-gray-400">Automated payouts</p>
                        </div>
                    </div>
                    <div class="space-y-3">
                        <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05] flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-2 h-2 rounded-full bg-green-400"></div>
                                <span class="text-gray-300 text-sm">Daily Settlement</span>
                            </div>
                            <span class="text-green-400 text-sm font-medium">Active</span>
                        </div>
                        <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05] flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-2 h-2 rounded-full bg-accent-blue"></div>
                                <span class="text-gray-300 text-sm">Last Payout</span>
                            </div>
                            <span class="text-white text-sm font-medium">₦1,200,000</span>
                        </div>
                        <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05] flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-2 h-2 rounded-full bg-accent-purple"></div>
                                <span class="text-gray-300 text-sm">Next Settlement</span>
                            </div>
                            <span class="text-white text-sm font-medium">Tomorrow, 9:00 AM</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="order-1 lg:order-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-green-500/10 border border-green-500/20 mb-4">
                    <span class="text-xs font-medium text-green-400 uppercase tracking-wider">Automated Settlements</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-white mb-4">
                    Automatic Settlement to Your Bank Account
                </h2>
                <p class="text-gray-400 text-lg leading-relaxed mb-6">
                    Set your preferred settlement schedule and let Bridgenetic handle the rest. Funds are automatically transferred to your bank account on time, every time.
                </p>
                <ul class="space-y-3">
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1"></i>
                        <span class="text-gray-300">Configurable settlement schedules</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1"></i>
                        <span class="text-gray-300">Same-day or next-day payouts</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-green-400 mt-1"></i>
                        <span class="text-gray-300">Detailed settlement reports</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Webhooks Section -->
<section class="py-16 sm:py-20 lg:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-accent-indigo/10 border border-accent-indigo/20 mb-4">
                    <span class="text-xs font-medium text-accent-indigo uppercase tracking-wider">Webhooks</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-white mb-4">
                    Real-Time Event Notifications
                </h2>
                <p class="text-gray-400 text-lg leading-relaxed mb-6">
                    Stay informed about every transaction event as it happens. Receive instant webhook notifications for deposits, settlements, and status changes.
                </p>
                <ul class="space-y-3">
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-indigo mt-1"></i>
                        <span class="text-gray-300">Instant event delivery</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-indigo mt-1"></i>
                        <span class="text-gray-300">Automatic retries with exponential backoff</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-indigo mt-1"></i>
                        <span class="text-gray-300">Signature verification for security</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-check text-accent-indigo mt-1"></i>
                        <span class="text-gray-300">Comprehensive event logging</span>
                    </li>
                </ul>
            </div>
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8 sm:p-10">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-accent-indigo to-accent-purple rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-bolt text-white text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-display text-lg font-semibold text-white">Webhook Events</h3>
                        <p class="text-sm text-gray-400">Real-time notifications</p>
                    </div>
                </div>
                <div class="space-y-3">
                    <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05]">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-mono text-accent-purple">deposit.received</span>
                            <span class="text-xs text-green-400">200 OK</span>
                        </div>
                        <span class="text-xs text-gray-500 font-mono">2 seconds ago</span>
                    </div>
                    <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05]">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-mono text-accent-blue">settlement.completed</span>
                            <span class="text-xs text-green-400">200 OK</span>
                        </div>
                        <span class="text-xs text-gray-500 font-mono">15 minutes ago</span>
                    </div>
                    <div class="bg-dark-800/50 rounded-xl p-4 border border-white/[0.05]">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-mono text-accent-cyan">account.created</span>
                            <span class="text-xs text-green-400">200 OK</span>
                        </div>
                        <span class="text-xs text-gray-500 font-mono">1 hour ago</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-20 sm:py-28 relative">
    <div class="absolute inset-0 pointer-events-none">
        <div class="absolute bottom-0 left-1/2 -translate-x-1/2 w-[800px] h-[400px] bg-gradient-to-t from-accent-purple/[0.08] to-transparent rounded-full blur-[100px]"></div>
    </div>
    <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-white mb-6">
            Ready to Transform Your Payment Infrastructure?
        </h2>
        <p class="text-lg sm:text-xl text-gray-400 mb-10 max-w-2xl mx-auto">
            Join hundreds of businesses using Bridgenetic to collect payments, manage wallets, and automate settlements.
        </p>
        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="{{ route('register') }}" class="inline-flex items-center gap-2 px-8 py-4 bg-gradient-to-r from-accent-purple to-accent-blue text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-accent-purple/30 transition-all duration-300">
                Get Started Free
                <i class="fa-solid fa-arrow-right"></i>
            </a>
            <a href="{{ route('pages.developers') }}" class="inline-flex items-center gap-2 px-8 py-4 bg-white/[0.05] border border-white/[0.1] text-white font-semibold rounded-xl hover:bg-white/[0.08] transition-all duration-300">
                View API Docs
                <i class="fa-solid fa-code"></i>
            </a>
        </div>
    </div>
</section>
@endsection
