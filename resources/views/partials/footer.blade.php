<!-- Footer -->
<footer class="bg-dark-900 border-t border-white/10 pt-16 pb-8"
        x-data="{ shown: false }"
        x-intersect.once="shown = true"
        :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
        class="transition-all duration-500 ease-out">
    <div class="w-full mx-auto px-6 sm:px-8 lg:px-12 xl:px-16">
        <!-- Footer Link Columns -->
        <div class="grid grid-cols-2 md:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-10 mb-12">
            <!-- Products Column -->
            <div>
                <h4 class="text-white font-semibold text-base mb-4">Products</h4>
                <ul class="space-y-1">
                    <li><a href="{{ route('pages.products') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Virtual Accounts</a></li>
                    <li><a href="{{ route('pages.products') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Payment Collection</a></li>
                    <li><a href="{{ route('pages.products') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Merchant Wallets</a></li>
                    <li><a href="{{ route('pages.products') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Withdrawals</a></li>
                    <li><a href="{{ route('pages.products') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Webhooks</a></li>
                    <li><a href="{{ route('pages.products') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Settlements</a></li>
                </ul>
            </div>

            <!-- Developers Column -->
            <div>
                <h4 class="text-white font-semibold text-base mb-4">Developers</h4>
                <ul class="space-y-1">
                    <li><a href="{{ route('pages.documentation') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">API Documentation</a></li>
                    <li><a href="{{ route('pages.developers') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">API Reference</a></li>
                    <li><a href="{{ route('pages.developers') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">SDKs & Libraries</a></li>
                    <li><a href="{{ route('pages.developers') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Sandbox Environment</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Changelog</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Status Page</a></li>
                </ul>
            </div>

            <!-- Company Column -->
            <div>
                <h4 class="text-white font-semibold text-base mb-4">Company</h4>
                <ul class="space-y-1">
                    <li><a href="{{ route('pages.company') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">About Us</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Careers</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Blog</a></li>
                    <li><a href="{{ route('pages.company') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Contact</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Partners</a></li>
                </ul>
            </div>

            <!-- Legal Column -->
            <div>
                <h4 class="text-white font-semibold text-base mb-4">Legal</h4>
                <ul class="space-y-1">
                    <li><a href="{{ route('pages.privacy') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Privacy Policy</a></li>
                    <li><a href="{{ route('pages.terms') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Terms of Service</a></li>
                    <li><a href="{{ route('pages.cookie-policy') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Cookie Policy</a></li>
                    <li><a href="{{ route('pages.aml-policy') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">AML Policy</a></li>
                    <li><a href="{{ route('pages.compliance') }}" class="text-gray-400 hover:text-white text-sm transition-colors duration-200 inline-block py-2 min-h-[44px] min-w-[44px]">Compliance</a></li>
                </ul>
            </div>
        </div>

        <!-- Footer Bottom: Copyright and Social Icons -->
        <div class="border-t border-white/10 pt-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <!-- Copyright Notice -->
            <div>
                <p class="text-gray-400 text-sm">&copy; {{ date('Y') }} {{ $siteName ?? 'Bridgenetic' }}. All rights reserved.</p>
                @if(($contactEmail ?? '') || ($supportPhone ?? ''))
                    <div class="flex items-center gap-4 mt-2">
                        @if($contactEmail ?? '')
                            <a href="mailto:{{ $contactEmail }}" class="text-gray-500 hover:text-white text-xs transition-colors flex items-center gap-1.5">
                                <i class="fas fa-envelope text-[10px]"></i> {{ $contactEmail }}
                            </a>
                        @endif
                        @if($supportPhone ?? '')
                            <a href="tel:{{ $supportPhone }}" class="text-gray-500 hover:text-white text-xs transition-colors flex items-center gap-1.5">
                                <i class="fas fa-phone text-[10px]"></i> {{ $supportPhone }}
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Social Media Icons -->
            <div class="flex items-center gap-2">
                <a href="#" target="_blank" rel="noopener" class="text-gray-400 hover:text-white transition-colors duration-200 inline-flex items-center justify-center w-11 h-11 rounded-lg hover:bg-white/5" aria-label="Follow us on X (Twitter)">
                    <i class="fa-brands fa-x-twitter text-lg"></i>
                </a>
                <a href="#" target="_blank" rel="noopener" class="text-gray-400 hover:text-white transition-colors duration-200 inline-flex items-center justify-center w-11 h-11 rounded-lg hover:bg-white/5" aria-label="Follow us on LinkedIn">
                    <i class="fa-brands fa-linkedin text-lg"></i>
                </a>
                <a href="#" target="_blank" rel="noopener" class="text-gray-400 hover:text-white transition-colors duration-200 inline-flex items-center justify-center w-11 h-11 rounded-lg hover:bg-white/5" aria-label="View our GitHub">
                    <i class="fa-brands fa-github text-lg"></i>
                </a>
            </div>
        </div>
    </div>
</footer>
