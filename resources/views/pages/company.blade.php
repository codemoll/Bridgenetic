@extends('layouts.public')

@section('content')
<!-- Hero Banner -->
<section class="relative py-20 sm:py-28 overflow-hidden">
    <!-- Background decorative elements -->
    <div class="absolute inset-0 pointer-events-none">
        <div class="absolute top-0 left-1/4 w-[500px] h-[500px] bg-accent-purple/[0.07] rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 right-1/4 w-[400px] h-[400px] bg-accent-blue/[0.05] rounded-full blur-[100px]"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-accent-purple/10 border border-accent-purple/20 text-accent-purple text-sm font-medium mb-6">
            <i class="fa-solid fa-building"></i>
            About Bridgenetic
        </span>
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold font-display mb-6">
            <span class="bg-gradient-to-r from-white via-white to-gray-400 bg-clip-text text-transparent">Building the Future of</span>
            <br>
            <span class="bg-gradient-to-r from-accent-purple to-accent-blue bg-clip-text text-transparent">African Payments</span>
        </h1>
        <p class="text-lg sm:text-xl text-gray-400 max-w-3xl mx-auto leading-relaxed">
            Bridgenetic is on a mission to modernize payment infrastructure for African businesses, enabling seamless financial connectivity across the continent.
        </p>
    </div>
</section>

<!-- Mission & Vision -->
<section class="relative py-16 sm:py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Mission Card -->
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-2xl p-8 sm:p-10 transition-all duration-300 hover:border-accent-purple/30 hover:shadow-lg hover:shadow-accent-purple/10">
                <div class="w-14 h-14 bg-accent-purple/10 rounded-xl flex items-center justify-center mb-6">
                    <i class="fa-solid fa-rocket text-accent-purple text-2xl"></i>
                </div>
                <h2 class="text-2xl sm:text-3xl font-bold font-display mb-4">
                    <span class="bg-gradient-to-r from-accent-purple to-accent-blue bg-clip-text text-transparent">Our Mission</span>
                </h2>
                <p class="text-gray-400 leading-relaxed text-lg">
                    To modernize payment infrastructure for African businesses by providing reliable, developer-friendly APIs that enable seamless financial transactions. We believe every business, from startups to enterprises, deserves access to world-class payment technology.
                </p>
            </div>

            <!-- Vision Card -->
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-2xl p-8 sm:p-10 transition-all duration-300 hover:border-accent-blue/30 hover:shadow-lg hover:shadow-accent-blue/10">
                <div class="w-14 h-14 bg-accent-blue/10 rounded-xl flex items-center justify-center mb-6">
                    <i class="fa-solid fa-eye text-accent-blue text-2xl"></i>
                </div>
                <h2 class="text-2xl sm:text-3xl font-bold font-display mb-4">
                    <span class="bg-gradient-to-r from-accent-blue to-accent-cyan bg-clip-text text-transparent">Our Vision</span>
                </h2>
                <p class="text-gray-400 leading-relaxed text-lg">
                    A connected Africa where businesses of all sizes can send, receive, and manage payments effortlessly. We envision a continent where financial infrastructure is no longer a barrier to growth, but a catalyst for innovation.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Values Grid -->
<section class="relative py-16 sm:py-20">
    <!-- Background accent -->
    <div class="absolute inset-0 pointer-events-none">
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-accent-purple/[0.04] rounded-full blur-[150px]"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl sm:text-4xl font-bold font-display mb-4">
                <span class="bg-gradient-to-r from-white to-gray-300 bg-clip-text text-transparent">Our Core Values</span>
            </h2>
            <p class="text-gray-400 text-lg max-w-2xl mx-auto">
                The principles that guide everything we build and every decision we make.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Value: Innovation -->
            <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                <div class="w-12 h-12 bg-accent-purple/10 rounded-lg flex items-center justify-center mb-4">
                    <i class="fa-solid fa-lightbulb text-accent-purple text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Innovation</h3>
                <p class="text-gray-400 text-sm leading-relaxed">We constantly push boundaries to deliver cutting-edge payment solutions that anticipate the needs of African businesses.</p>
            </div>

            <!-- Value: Security -->
            <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-blue/10 hover:border-accent-blue/30">
                <div class="w-12 h-12 bg-accent-blue/10 rounded-lg flex items-center justify-center mb-4">
                    <i class="fa-solid fa-shield-halved text-accent-blue text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Security</h3>
                <p class="text-gray-400 text-sm leading-relaxed">Every transaction is protected with enterprise-grade encryption and compliance standards, ensuring your funds are always safe.</p>
            </div>

            <!-- Value: Transparency -->
            <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-cyan/10 hover:border-accent-cyan/30">
                <div class="w-12 h-12 bg-accent-cyan/10 rounded-lg flex items-center justify-center mb-4">
                    <i class="fa-solid fa-eye text-accent-cyan text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Transparency</h3>
                <p class="text-gray-400 text-sm leading-relaxed">No hidden fees, no surprises. We believe in clear communication and honest pricing for all our services.</p>
            </div>

            <!-- Value: Reliability -->
            <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                <div class="w-12 h-12 bg-accent-purple/10 rounded-lg flex items-center justify-center mb-4">
                    <i class="fa-solid fa-server text-accent-purple text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Reliability</h3>
                <p class="text-gray-400 text-sm leading-relaxed">99.9% uptime guaranteed. Our infrastructure is built to handle millions of transactions without missing a beat.</p>
            </div>

            <!-- Value: Inclusivity -->
            <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-blue/10 hover:border-accent-blue/30">
                <div class="w-12 h-12 bg-accent-blue/10 rounded-lg flex items-center justify-center mb-4">
                    <i class="fa-solid fa-users text-accent-blue text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Inclusivity</h3>
                <p class="text-gray-400 text-sm leading-relaxed">From solo entrepreneurs to large enterprises, our platform is designed to serve businesses at every stage of growth.</p>
            </div>

            <!-- Value: Speed -->
            <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-cyan/10 hover:border-accent-cyan/30">
                <div class="w-12 h-12 bg-accent-cyan/10 rounded-lg flex items-center justify-center mb-4">
                    <i class="fa-solid fa-bolt text-accent-cyan text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Speed</h3>
                <p class="text-gray-400 text-sm leading-relaxed">Real-time payment processing and instant notifications. We move at the speed your business demands.</p>
            </div>
        </div>
    </div>
</section>

<!-- Team Overview -->
<section class="relative py-16 sm:py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-2xl p-8 sm:p-12">
            <div class="text-center max-w-3xl mx-auto">
                <div class="w-16 h-16 bg-gradient-to-br from-accent-purple to-accent-blue rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg shadow-accent-purple/20">
                    <i class="fa-solid fa-people-group text-white text-2xl"></i>
                </div>
                <h2 class="text-3xl sm:text-4xl font-bold font-display mb-4">
                    <span class="bg-gradient-to-r from-white to-gray-300 bg-clip-text text-transparent">Our Team</span>
                </h2>
                <p class="text-gray-400 text-lg leading-relaxed mb-6">
                    Bridgenetic is built by a passionate team of engineers, designers, and fintech experts who understand the unique challenges of African payment systems. With deep expertise in banking infrastructure, API design, and regulatory compliance, we're committed to delivering solutions that work.
                </p>
                <p class="text-gray-500 text-base">
                    Our team spans multiple countries across Africa, bringing diverse perspectives and local knowledge to every product decision we make.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Contact Information -->
<section class="relative py-16 sm:py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl sm:text-4xl font-bold font-display mb-4">
                <span class="bg-gradient-to-r from-white to-gray-300 bg-clip-text text-transparent">Get in Touch</span>
            </h2>
            <p class="text-gray-400 text-lg max-w-2xl mx-auto">
                Have questions or want to partner with us? We'd love to hear from you.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Email -->
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 text-center transition-all duration-300 hover:border-accent-purple/30 hover:shadow-lg hover:shadow-accent-purple/10">
                <div class="w-12 h-12 bg-accent-purple/10 rounded-lg flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-envelope text-accent-purple text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Email Us</h3>
                <a href="mailto:hello@bridgenetic.com" class="text-gray-400 hover:text-accent-purple transition-colors">hello@bridgenetic.com</a>
            </div>

            <!-- Location -->
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 text-center transition-all duration-300 hover:border-accent-blue/30 hover:shadow-lg hover:shadow-accent-blue/10">
                <div class="w-12 h-12 bg-accent-blue/10 rounded-lg flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-location-dot text-accent-blue text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Location</h3>
                <p class="text-gray-400">Lagos, Nigeria</p>
            </div>

            <!-- Social Links -->
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 text-center transition-all duration-300 hover:border-accent-cyan/30 hover:shadow-lg hover:shadow-accent-cyan/10">
                <div class="w-12 h-12 bg-accent-cyan/10 rounded-lg flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-share-nodes text-accent-cyan text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-4">Follow Us</h3>
                <div class="flex items-center justify-center gap-4">
                    <a href="#" class="w-10 h-10 bg-white/5 border border-white/10 rounded-lg flex items-center justify-center text-gray-400 hover:text-accent-purple hover:border-accent-purple/30 transition-all" aria-label="Twitter">
                        <i class="fa-brands fa-x-twitter text-lg"></i>
                    </a>
                    <a href="#" class="w-10 h-10 bg-white/5 border border-white/10 rounded-lg flex items-center justify-center text-gray-400 hover:text-accent-blue hover:border-accent-blue/30 transition-all" aria-label="LinkedIn">
                        <i class="fa-brands fa-linkedin-in text-lg"></i>
                    </a>
                    <a href="#" class="w-10 h-10 bg-white/5 border border-white/10 rounded-lg flex items-center justify-center text-gray-400 hover:text-white hover:border-white/30 transition-all" aria-label="GitHub">
                        <i class="fa-brands fa-github text-lg"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="relative py-16 sm:py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="relative bg-gradient-to-br from-accent-purple/10 to-accent-blue/10 border border-white/10 rounded-2xl p-8 sm:p-12 text-center overflow-hidden">
            <!-- Background glow -->
            <div class="absolute inset-0 pointer-events-none">
                <div class="absolute top-0 right-0 w-[300px] h-[300px] bg-accent-purple/[0.08] rounded-full blur-[100px]"></div>
                <div class="absolute bottom-0 left-0 w-[200px] h-[200px] bg-accent-blue/[0.06] rounded-full blur-[80px]"></div>
            </div>

            <div class="relative">
                <h2 class="text-3xl sm:text-4xl font-bold font-display mb-4">
                    <span class="bg-gradient-to-r from-white to-gray-300 bg-clip-text text-transparent">Ready to Get Started?</span>
                </h2>
                <p class="text-gray-400 text-lg max-w-2xl mx-auto mb-8">
                    Join hundreds of businesses already using Bridgenetic to power their payments. Create your account today and start building.
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-2 px-8 py-3.5 bg-gradient-to-r from-accent-purple to-accent-blue text-white font-semibold rounded-xl shadow-lg shadow-accent-purple/25 hover:shadow-xl hover:shadow-accent-purple/30 hover:scale-[1.02] transition-all duration-300">
                        Create Free Account
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="mailto:hello@bridgenetic.com" class="inline-flex items-center gap-2 px-8 py-3.5 bg-white/5 border border-white/10 text-white font-semibold rounded-xl hover:bg-white/10 hover:border-white/20 transition-all duration-300">
                        <i class="fa-solid fa-envelope"></i>
                        Contact Sales
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
