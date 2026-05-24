<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        Page::updateOrCreate(
            ['slug' => 'terms-of-service'],
            [
                'title' => 'Terms of Service',
                'meta_description' => 'Bridgenetic Terms of Service - Read our terms and conditions governing the use of our payment infrastructure platform.',
                'content' => $this->getTermsContent(),
                'is_active' => true,
            ]
        );

        Page::updateOrCreate(
            ['slug' => 'privacy-policy'],
            [
                'title' => 'Privacy Policy',
                'meta_description' => 'Bridgenetic Privacy Policy - Learn how we collect, use, and protect your personal and business information.',
                'content' => $this->getPrivacyContent(),
                'is_active' => true,
            ]
        );

        Page::updateOrCreate(
            ['slug' => 'cookie-policy'],
            [
                'title' => 'Cookie Policy',
                'meta_description' => 'Bridgenetic Cookie Policy - Learn how we use cookies and similar technologies on our payment infrastructure platform.',
                'content' => $this->getCookiePolicyContent(),
                'is_active' => true,
            ]
        );

        Page::updateOrCreate(
            ['slug' => 'aml-policy'],
            [
                'title' => 'Anti-Money Laundering (AML) Policy',
                'meta_description' => 'Bridgenetic AML Policy - Our commitment to preventing money laundering and terrorist financing in compliance with CBN regulations.',
                'content' => $this->getAmlPolicyContent(),
                'is_active' => true,
            ]
        );

        Page::updateOrCreate(
            ['slug' => 'compliance'],
            [
                'title' => 'Regulatory Compliance',
                'meta_description' => 'Bridgenetic Compliance - Our regulatory framework, certifications, and commitment to operating within Nigerian and international financial regulations.',
                'content' => $this->getComplianceContent(),
                'is_active' => true,
            ]
        );

        Page::updateOrCreate(
            ['slug' => 'documentation'],
            [
                'title' => 'API Documentation',
                'meta_description' => 'Bridgenetic API Documentation - Complete reference for integrating virtual accounts, payments, webhooks, and more.',
                'content' => $this->getDocumentationContent(),
                'is_active' => true,
            ]
        );
    }

    private function getTermsContent(): string
    {
        return <<<'HTML'
<h2>1. Introduction</h2>
<p>Welcome to Bridgenetic ("we," "our," or "the Platform"). These Terms of Service ("Terms") constitute a legally binding agreement between you ("Merchant," "User," or "you") and Bridgenetic Modern Payment Infrastructure, a company incorporated under the laws of the Federal Republic of Nigeria. By accessing, registering on, or using our payment infrastructure platform, you acknowledge that you have read, understood, and agree to be bound by these Terms in their entirety.</p>
<p>Bridgenetic provides modern payment infrastructure services including, but not limited to, virtual account generation, automated payment collection, merchant wallet management, fund disbursement, webhook notifications, and developer API access for businesses operating within Nigeria and across Africa.</p>

<h2>2. Eligibility and Account Registration</h2>
<p>To use our services, you must be a duly registered business entity or an individual of at least 18 years of age with the legal capacity to enter into binding agreements under Nigerian law. By creating an account, you represent and warrant that:</p>
<ul>
<li>All information provided during registration is accurate, current, and complete.</li>
<li>You will maintain and promptly update your account information to keep it accurate.</li>
<li>You have the authority to bind the business entity you represent to these Terms.</li>
<li>Your use of the Platform does not violate any applicable law, regulation, or third-party agreement.</li>
</ul>
<p>We reserve the right to suspend or terminate accounts that provide false, misleading, or outdated information during the Know Your Customer (KYC) verification process.</p>

<h2>3. Know Your Customer (KYC) Compliance</h2>
<p>In compliance with the Central Bank of Nigeria (CBN) regulations, Anti-Money Laundering (AML) directives, and Combating the Financing of Terrorism (CFT) requirements, all merchants must complete our KYC verification process before accessing full platform functionality. This process may include submission of:</p>
<ul>
<li>Valid government-issued identification (National ID, International Passport, or Driver's License).</li>
<li>Certificate of Incorporation or Business Registration documents (CAC).</li>
<li>Proof of business address (utility bill or bank statement not older than 3 months).</li>
<li>Bank Verification Number (BVN) for identity validation.</li>
<li>Any additional documentation as may be reasonably required.</li>
</ul>

<h2>4. Services Provided</h2>
<p>Bridgenetic offers the following core services to verified merchants:</p>
<ul>
<li><strong>Virtual Account Generation:</strong> Dedicated bank account numbers assigned to your customers for seamless payment collection via bank transfers.</li>
<li><strong>Automated Payment Collection:</strong> Real-time detection and crediting of incoming transfers to your merchant wallet.</li>
<li><strong>Merchant Wallet Management:</strong> A secure digital wallet with full ledger history, balance tracking, and fund management capabilities.</li>
<li><strong>Fund Disbursement:</strong> Withdrawal of funds from your merchant wallet to any Nigerian bank account.</li>
<li><strong>Webhook Notifications:</strong> Real-time HTTP callbacks to your server for payment events, transaction updates, and system notifications.</li>
<li><strong>RESTful API Access:</strong> Comprehensive developer APIs for programmatic integration of payment services into your applications.</li>
</ul>

<h2>5. Fees and Charges</h2>
<p>Our fee structure is transparent and competitive. Applicable fees include:</p>
<ul>
<li><strong>Transaction Fee:</strong> A percentage-based fee and/or flat fee applied to each successful inbound transaction, as displayed on your dashboard and our pricing page.</li>
<li><strong>Withdrawal Fee:</strong> A flat fee charged per withdrawal request processed to your designated bank account.</li>
<li><strong>No Setup Fees:</strong> Account creation and platform access carry no upfront charges.</li>
<li><strong>No Monthly Fees:</strong> There are no recurring subscription or maintenance fees.</li>
</ul>
<p>We reserve the right to modify our fee structure with at least 30 days' prior written notice via email or dashboard notification. Continued use of the Platform after such notice constitutes acceptance of the revised fees.</p>

<h2>6. Acceptable Use Policy</h2>
<p>You agree to use the Platform solely for lawful business purposes. The following activities are strictly prohibited:</p>
<ul>
<li>Processing transactions related to illegal goods, services, or activities under Nigerian law.</li>
<li>Money laundering, terrorist financing, or any form of financial crime.</li>
<li>Fraudulent transactions, identity theft, or misrepresentation.</li>
<li>Operating Ponzi schemes, pyramid schemes, or unlicensed gambling platforms.</li>
<li>Distributing malware, conducting phishing attacks, or exploiting platform vulnerabilities.</li>
<li>Circumventing platform security measures, rate limits, or access controls.</li>
<li>Using the Platform to process transactions for sanctioned individuals or entities.</li>
</ul>
<p>Violation of this policy may result in immediate account suspension, fund freezing, and reporting to relevant regulatory authorities.</p>

<h2>7. Account Security</h2>
<p>You are solely responsible for maintaining the confidentiality of your account credentials, API keys, and secret keys. You agree to:</p>
<ul>
<li>Use strong, unique passwords and enable all available security features.</li>
<li>Never share your API secret keys or account credentials with unauthorized parties.</li>
<li>Immediately notify us of any unauthorized access or suspected security breach.</li>
<li>Regularly rotate API keys and review access logs for suspicious activity.</li>
</ul>
<p>Bridgenetic shall not be liable for any loss or damage arising from your failure to safeguard your account credentials.</p>

<h2>8. Intellectual Property</h2>
<p>All content, software, APIs, documentation, trademarks, logos, and proprietary technology on the Platform are the exclusive property of Bridgenetic Modern Payment Infrastructure and are protected by Nigerian and international intellectual property laws. You are granted a limited, non-exclusive, non-transferable license to use the Platform solely for its intended purpose.</p>

<h2>9. Limitation of Liability</h2>
<p>To the maximum extent permitted by applicable law, Bridgenetic shall not be liable for any indirect, incidental, special, consequential, or punitive damages, including but not limited to loss of profits, data, business opportunities, or goodwill, arising from or related to your use of the Platform. Our total aggregate liability shall not exceed the total fees paid by you to Bridgenetic in the twelve (12) months preceding the claim.</p>

<h2>10. Indemnification</h2>
<p>You agree to indemnify, defend, and hold harmless Bridgenetic, its directors, officers, employees, and agents from and against any claims, liabilities, damages, losses, and expenses (including reasonable legal fees) arising from your use of the Platform, violation of these Terms, or infringement of any third-party rights.</p>

<h2>11. Dispute Resolution</h2>
<p>Any dispute arising from or relating to these Terms shall first be resolved through good-faith negotiation between the parties. If the dispute cannot be resolved within thirty (30) days, it shall be submitted to arbitration in Lagos, Nigeria, in accordance with the Arbitration and Mediation Act 2023. The decision of the arbitrator shall be final and binding.</p>

<h2>12. Governing Law</h2>
<p>These Terms shall be governed by and construed in accordance with the laws of the Federal Republic of Nigeria, without regard to its conflict of law principles.</p>

<h2>13. Modifications to Terms</h2>
<p>We reserve the right to modify these Terms at any time. Material changes will be communicated via email or prominent dashboard notification at least 14 days before taking effect. Your continued use of the Platform after such changes constitutes acceptance of the modified Terms.</p>

<h2>14. Termination</h2>
<p>Either party may terminate this agreement at any time. Upon termination, you must cease all use of the Platform. Any outstanding balances in your merchant wallet will be disbursed to your registered bank account, subject to applicable fees and regulatory holds. Provisions that by their nature should survive termination (including indemnification, limitation of liability, and dispute resolution) shall remain in effect.</p>

<h2>15. Contact Information</h2>
<p>For questions, concerns, or notices regarding these Terms of Service, please contact us at:</p>
<ul>
<li><strong>Email:</strong> legal@bridgenetic.com</li>
<li><strong>Website:</strong> https://bridgenetic.com</li>
</ul>
<p><em>Last updated: May 2026</em></p>
HTML;
    }

    private function getPrivacyContent(): string
    {
        return <<<'HTML'
<h2>1. Introduction</h2>
<p>Bridgenetic Modern Payment Infrastructure ("Bridgenetic," "we," "our," or "us") is committed to protecting the privacy and security of your personal and business information. This Privacy Policy explains how we collect, use, store, share, and protect information when you access or use our payment infrastructure platform, APIs, website, and related services (collectively, the "Services").</p>
<p>This policy is drafted in compliance with the Nigeria Data Protection Regulation (NDPR) 2019, the Nigeria Data Protection Act (NDPA) 2023, and other applicable data protection laws. By using our Services, you consent to the practices described in this Privacy Policy.</p>

<h2>2. Information We Collect</h2>
<h3>2.1 Information You Provide</h3>
<p>When you register for an account, complete KYC verification, or use our Services, we may collect:</p>
<ul>
<li><strong>Business Information:</strong> Business name, registration number (CAC), business type, category, address, and contact details.</li>
<li><strong>Personal Information:</strong> Full name, email address, phone number, date of birth, Bank Verification Number (BVN), and government-issued identification documents.</li>
<li><strong>Financial Information:</strong> Bank account details, transaction history, wallet balances, and payment records.</li>
<li><strong>Technical Information:</strong> API keys, webhook URLs, integration configurations, and developer credentials.</li>
</ul>

<h3>2.2 Information Collected Automatically</h3>
<p>When you interact with our platform, we automatically collect:</p>
<ul>
<li><strong>Device Information:</strong> IP address, browser type and version, operating system, device identifiers, and screen resolution.</li>
<li><strong>Usage Data:</strong> Pages visited, features used, API calls made, timestamps, session duration, and navigation patterns.</li>
<li><strong>Transaction Data:</strong> Payment amounts, transaction references, payer information, provider responses, and settlement details.</li>
<li><strong>Log Data:</strong> API request/response logs, webhook delivery records, error logs, and system events.</li>
</ul>

<h3>2.3 Information from Third Parties</h3>
<p>We may receive information from:</p>
<ul>
<li>Payment providers and banking partners (transaction confirmations, account verification).</li>
<li>Identity verification services (KYC validation results).</li>
<li>Regulatory bodies and law enforcement agencies (as required by law).</li>
</ul>

<h2>3. How We Use Your Information</h2>
<p>We process your information for the following purposes:</p>
<ul>
<li><strong>Service Delivery:</strong> To provide, maintain, and improve our payment infrastructure services, process transactions, and manage your merchant account.</li>
<li><strong>Identity Verification:</strong> To comply with KYC/AML regulations, verify your identity, and prevent fraud.</li>
<li><strong>Communication:</strong> To send transaction notifications, service updates, security alerts, and respond to your inquiries.</li>
<li><strong>Security:</strong> To detect, prevent, and investigate fraud, unauthorized access, and other illegal activities.</li>
<li><strong>Compliance:</strong> To comply with legal obligations, regulatory requirements, and respond to lawful requests from authorities.</li>
<li><strong>Analytics:</strong> To analyze usage patterns, generate reports, and improve platform performance and user experience.</li>
<li><strong>Support:</strong> To provide customer support, troubleshoot issues, and resolve disputes.</li>
</ul>

<h2>4. Legal Basis for Processing</h2>
<p>We process your personal data based on the following legal grounds under the NDPA 2023:</p>
<ul>
<li><strong>Consent:</strong> Where you have given explicit consent for specific processing activities.</li>
<li><strong>Contractual Necessity:</strong> Where processing is necessary to perform our obligations under the Terms of Service.</li>
<li><strong>Legal Obligation:</strong> Where processing is required to comply with applicable laws and regulations (CBN directives, AML/CFT requirements).</li>
<li><strong>Legitimate Interest:</strong> Where processing is necessary for our legitimate business interests, provided such interests do not override your fundamental rights.</li>
</ul>

<h2>5. Data Sharing and Disclosure</h2>
<p>We do not sell your personal information. We may share your data with:</p>
<ul>
<li><strong>Banking Partners:</strong> To facilitate virtual account creation, payment processing, and fund settlements (e.g., Sterling Bank, Wema Bank).</li>
<li><strong>Payment Providers:</strong> To process transactions and verify payment status through our integrated provider network.</li>
<li><strong>Identity Verification Services:</strong> To validate KYC documents and perform background checks as required by regulation.</li>
<li><strong>Regulatory Authorities:</strong> When required by law, court order, or regulatory directive (CBN, NDPC, EFCC, or other competent authorities).</li>
<li><strong>Service Providers:</strong> Trusted third-party vendors who assist in operating our platform (hosting, email delivery, analytics), bound by strict confidentiality agreements.</li>
<li><strong>Legal Proceedings:</strong> When necessary to establish, exercise, or defend legal claims.</li>
</ul>

<h2>6. Data Security</h2>
<p>We implement robust technical and organizational measures to protect your information, including:</p>
<ul>
<li>End-to-end encryption for data in transit (TLS 1.2+) and at rest (AES-256).</li>
<li>Secure API authentication using Bearer tokens with scoped permissions.</li>
<li>Regular security audits, penetration testing, and vulnerability assessments.</li>
<li>Access controls with role-based permissions and multi-factor authentication for administrative access.</li>
<li>Automated monitoring and alerting for suspicious activities and unauthorized access attempts.</li>
<li>Secure data centers with physical security controls and redundancy.</li>
</ul>
<p>While we employ industry-standard security measures, no system is completely immune to breaches. In the event of a data breach that poses a risk to your rights, we will notify you and the Nigeria Data Protection Commission (NDPC) within 72 hours as required by law.</p>

<h2>7. Data Retention</h2>
<p>We retain your information for as long as necessary to fulfill the purposes outlined in this policy, comply with legal obligations, and resolve disputes. Specifically:</p>
<ul>
<li><strong>Account Data:</strong> Retained for the duration of your account and for 6 years after closure (as required by CBN regulations).</li>
<li><strong>Transaction Records:</strong> Retained for a minimum of 6 years in compliance with financial record-keeping requirements.</li>
<li><strong>KYC Documents:</strong> Retained for 5 years after the business relationship ends, as mandated by AML/CFT regulations.</li>
<li><strong>API Logs:</strong> Retained for 90 days for debugging and security purposes, then archived or deleted.</li>
<li><strong>Marketing Data:</strong> Retained until you withdraw consent or unsubscribe.</li>
</ul>

<h2>8. Your Rights</h2>
<p>Under the NDPA 2023 and NDPR, you have the following rights regarding your personal data:</p>
<ul>
<li><strong>Right of Access:</strong> Request a copy of the personal data we hold about you.</li>
<li><strong>Right to Rectification:</strong> Request correction of inaccurate or incomplete personal data.</li>
<li><strong>Right to Erasure:</strong> Request deletion of your personal data, subject to legal retention requirements.</li>
<li><strong>Right to Restrict Processing:</strong> Request limitation of how we process your data in certain circumstances.</li>
<li><strong>Right to Data Portability:</strong> Receive your data in a structured, machine-readable format.</li>
<li><strong>Right to Object:</strong> Object to processing based on legitimate interests or for direct marketing purposes.</li>
<li><strong>Right to Withdraw Consent:</strong> Withdraw previously given consent at any time without affecting the lawfulness of prior processing.</li>
</ul>
<p>To exercise any of these rights, please contact our Data Protection Officer at the address provided below. We will respond to your request within 30 days.</p>

<h2>9. Cookies and Tracking Technologies</h2>
<p>We use essential cookies and similar technologies to:</p>
<ul>
<li>Maintain your session and authentication state.</li>
<li>Remember your preferences and settings.</li>
<li>Ensure platform security and prevent fraud.</li>
<li>Analyze platform usage and performance.</li>
</ul>
<p>You can manage cookie preferences through your browser settings. Disabling essential cookies may affect platform functionality.</p>

<h2>10. International Data Transfers</h2>
<p>Your data is primarily stored and processed within Nigeria. Where data transfer outside Nigeria is necessary (e.g., cloud infrastructure, third-party services), we ensure adequate safeguards are in place through contractual clauses, data processing agreements, and compliance with NDPA cross-border transfer requirements.</p>

<h2>11. Children's Privacy</h2>
<p>Our Services are not directed to individuals under the age of 18. We do not knowingly collect personal information from minors. If we become aware that we have inadvertently collected data from a minor, we will take immediate steps to delete such information.</p>

<h2>12. Changes to This Policy</h2>
<p>We may update this Privacy Policy from time to time to reflect changes in our practices, technology, legal requirements, or other factors. Material changes will be communicated via email or prominent notice on our platform at least 14 days before taking effect. The "Last Updated" date at the bottom indicates when this policy was last revised.</p>

<h2>13. Data Protection Officer</h2>
<p>We have appointed a Data Protection Officer (DPO) to oversee compliance with this policy and applicable data protection laws. For any privacy-related inquiries, requests, or complaints, please contact:</p>
<ul>
<li><strong>Email:</strong> privacy@bridgenetic.com</li>
<li><strong>Website:</strong> https://bridgenetic.com</li>
</ul>
<p>If you are unsatisfied with our response, you have the right to lodge a complaint with the Nigeria Data Protection Commission (NDPC).</p>

<p><em>Last updated: May 2026</em></p>
HTML;
    }

    private function getCookiePolicyContent(): string
    {
        return <<<'HTML'
<h2>1. Introduction</h2>
<p>This Cookie Policy explains how Bridgenetic Modern Payment Infrastructure ("Bridgenetic," "we," "our," or "us") uses cookies and similar tracking technologies when you visit our website, access our merchant dashboard, or interact with our payment infrastructure platform (collectively, the "Platform"). This policy should be read alongside our Privacy Policy, which provides comprehensive information about how we handle your personal data.</p>
<p>This Cookie Policy is drafted in compliance with the Nigeria Data Protection Act (NDPA) 2023, the Nigeria Data Protection Regulation (NDPR) 2019, and applicable international best practices for transparency in data collection.</p>

<h2>2. What Are Cookies?</h2>
<p>Cookies are small text files that are stored on your device (computer, tablet, or mobile phone) when you visit a website. They are widely used to make websites work more efficiently, provide a better user experience, and supply information to website operators. Cookies can be "persistent" (remaining on your device until deleted or expired) or "session-based" (deleted when you close your browser).</p>
<p>Similar technologies include web beacons, pixels, local storage, and session storage, which serve comparable purposes in tracking and functionality.</p>

<h2>3. How We Use Cookies</h2>
<p>Bridgenetic uses cookies and similar technologies for the following purposes:</p>
<ul>
<li><strong>Authentication and Security:</strong> To verify your identity, maintain your login session, and protect against unauthorized access to your merchant account.</li>
<li><strong>Platform Functionality:</strong> To remember your preferences, settings, and configurations across sessions.</li>
<li><strong>Performance and Analytics:</strong> To understand how users interact with our platform, identify performance issues, and improve our services.</li>
<li><strong>Fraud Prevention:</strong> To detect and prevent fraudulent activity, suspicious login attempts, and unauthorized API usage.</li>
</ul>

<h2>4. Types of Cookies We Use</h2>
<h3>4.1 Strictly Necessary Cookies</h3>
<p>These cookies are essential for the Platform to function properly. They enable core features such as authentication, session management, and security. Without these cookies, the Platform cannot operate as intended. These cookies do not require your consent as they are necessary for service delivery.</p>
<ul>
<li><strong>Session Cookies:</strong> Maintain your authenticated session while you use the merchant dashboard or admin panel.</li>
<li><strong>CSRF Tokens:</strong> Protect against cross-site request forgery attacks on form submissions and API calls.</li>
<li><strong>Security Cookies:</strong> Detect and prevent unauthorized access attempts and suspicious activity.</li>
<li><strong>Load Balancing:</strong> Distribute traffic across our servers to ensure optimal performance and availability.</li>
</ul>

<h3>4.2 Functional Cookies</h3>
<p>These cookies enable enhanced functionality and personalization. They remember choices you make (such as language preferences, timezone settings, or dashboard layout) and provide improved, personalized features.</p>
<ul>
<li><strong>Preference Cookies:</strong> Store your dashboard display preferences, notification settings, and UI configurations.</li>
<li><strong>Language Cookies:</strong> Remember your preferred language for platform communications.</li>
<li><strong>Feature Cookies:</strong> Track which features you have accessed to provide contextual help and onboarding guidance.</li>
</ul>

<h3>4.3 Analytics and Performance Cookies</h3>
<p>These cookies collect information about how you use our Platform, including which pages you visit most often, how you navigate between features, and whether you encounter any errors. This information helps us improve the Platform's performance and user experience.</p>
<ul>
<li><strong>Page View Tracking:</strong> Monitor which pages and features are most frequently accessed.</li>
<li><strong>Error Monitoring:</strong> Detect and log client-side errors to improve platform stability.</li>
<li><strong>Performance Metrics:</strong> Measure page load times, API response times, and overall platform responsiveness.</li>
<li><strong>Usage Patterns:</strong> Understand user workflows to optimize navigation and feature placement.</li>
</ul>

<h3>4.4 Security and Fraud Detection Cookies</h3>
<p>Given the financial nature of our services, we employ specialized cookies for security purposes:</p>
<ul>
<li><strong>Device Fingerprinting:</strong> Identify trusted devices and flag unrecognized access attempts.</li>
<li><strong>Rate Limiting:</strong> Track request patterns to prevent abuse and denial-of-service attacks.</li>
<li><strong>Anomaly Detection:</strong> Monitor for unusual account activity that may indicate compromise.</li>
</ul>

<h2>5. Third-Party Cookies</h2>
<p>We may allow limited third-party services to place cookies on your device when you use our Platform. These third parties include:</p>
<ul>
<li><strong>Analytics Providers:</strong> To help us understand platform usage and improve our services.</li>
<li><strong>Security Services:</strong> To provide additional layers of fraud detection and bot protection.</li>
<li><strong>Infrastructure Providers:</strong> Content delivery networks (CDNs) that optimize platform performance.</li>
</ul>
<p>We do not allow third-party advertising cookies on our Platform. We do not sell or share cookie data with advertisers or data brokers.</p>

<h2>6. Cookie Retention Periods</h2>
<p>The retention period for cookies varies based on their purpose:</p>
<ul>
<li><strong>Session Cookies:</strong> Deleted when you close your browser or after your session expires (typically 2 hours of inactivity).</li>
<li><strong>Authentication Cookies:</strong> Retained for up to 30 days if you select "Remember Me" during login.</li>
<li><strong>Preference Cookies:</strong> Retained for up to 12 months or until you clear your browser data.</li>
<li><strong>Analytics Cookies:</strong> Retained for up to 24 months from your last interaction.</li>
<li><strong>Security Cookies:</strong> Retained for up to 6 months to maintain device trust records.</li>
</ul>

<h2>7. Managing Your Cookie Preferences</h2>
<p>You have several options for managing cookies:</p>
<h3>7.1 Browser Settings</h3>
<p>Most web browsers allow you to control cookies through their settings. You can typically:</p>
<ul>
<li>View and delete existing cookies stored on your device.</li>
<li>Block all cookies or only third-party cookies.</li>
<li>Set your browser to notify you when a cookie is being placed.</li>
<li>Configure exceptions for specific websites.</li>
</ul>
<p>Please note that blocking essential cookies will prevent you from accessing the merchant dashboard and using our payment services.</p>

<h3>7.2 Platform Settings</h3>
<p>Where applicable, you can manage certain cookie preferences through your account settings in the merchant dashboard.</p>

<h2>8. Impact of Disabling Cookies</h2>
<p>If you choose to disable or block cookies, please be aware that:</p>
<ul>
<li>You will not be able to log in to your merchant dashboard or access authenticated features.</li>
<li>API key management and webhook configuration may not function correctly.</li>
<li>Your preferences and settings will not be remembered between sessions.</li>
<li>Some security features may be impaired, potentially increasing risk to your account.</li>
</ul>

<h2>9. Cookies and the Nigeria Data Protection Act (NDPA)</h2>
<p>Under the NDPA 2023 and NDPR, the use of cookies constitutes processing of personal data where the cookies collect or store information that can identify you. We process cookie data based on the following legal grounds:</p>
<ul>
<li><strong>Legitimate Interest:</strong> For strictly necessary and security cookies that are essential to platform operation.</li>
<li><strong>Consent:</strong> For analytics and non-essential functional cookies, where required.</li>
<li><strong>Contractual Necessity:</strong> For cookies required to deliver the services you have requested.</li>
</ul>

<h2>10. Do Not Track Signals</h2>
<p>Some browsers offer a "Do Not Track" (DNT) feature that signals to websites that you do not wish to be tracked. As there is no universally accepted standard for how to respond to DNT signals, our Platform does not currently respond to DNT browser signals. However, you can manage your tracking preferences using the cookie controls described in this policy.</p>

<h2>11. Updates to This Cookie Policy</h2>
<p>We may update this Cookie Policy from time to time to reflect changes in our practices, technology, or legal requirements. When we make material changes, we will notify you through a prominent notice on our Platform or via email. The "Last Updated" date at the bottom of this policy indicates when it was last revised.</p>

<h2>12. Contact Us</h2>
<p>If you have questions about our use of cookies or this Cookie Policy, please contact us:</p>
<ul>
<li><strong>Email:</strong> privacy@bridgenetic.com</li>
<li><strong>Website:</strong> https://bridgenetic.com</li>
</ul>
<p>You may also contact the Nigeria Data Protection Commission (NDPC) if you have concerns about how we handle your data through cookies.</p>

<p><em>Last updated: May 2026</em></p>
HTML;
    }

    private function getAmlPolicyContent(): string
    {
        return <<<'HTML'
<h2>1. Introduction and Commitment</h2>
<p>Bridgenetic Modern Payment Infrastructure ("Bridgenetic," "we," or "the Company") is firmly committed to preventing the use of our payment infrastructure for money laundering, terrorist financing, proliferation financing, and other financial crimes. This Anti-Money Laundering (AML) and Combating the Financing of Terrorism (CFT) Policy outlines our comprehensive framework for detecting, preventing, and reporting suspicious activities in compliance with Nigerian law and international standards.</p>
<p>As a payment service provider operating within Nigeria's financial ecosystem, we recognize our critical role as a gatekeeper against financial crime and accept our obligations under applicable legislation and regulatory directives.</p>

<h2>2. Regulatory Framework</h2>
<p>This AML/CFT Policy is developed in compliance with the following laws, regulations, and guidelines:</p>
<ul>
<li><strong>Money Laundering (Prohibition) Act 2011 (as amended 2022):</strong> The primary legislation criminalizing money laundering in Nigeria.</li>
<li><strong>Terrorism (Prevention and Prohibition) Act 2022:</strong> Legislation addressing terrorist financing and related offences.</li>
<li><strong>Central Bank of Nigeria (CBN) AML/CFT Regulations 2013:</strong> Regulatory framework for financial institutions and payment service providers.</li>
<li><strong>CBN Guidelines on Electronic Banking 2003 (as amended):</strong> Requirements for electronic payment platforms.</li>
<li><strong>Economic and Financial Crimes Commission (EFCC) Act 2004:</strong> Establishing the primary enforcement agency for financial crimes.</li>
<li><strong>Nigeria Financial Intelligence Unit (NFIU) Act 2018:</strong> Establishing the national centre for financial intelligence.</li>
<li><strong>Financial Action Task Force (FATF) Recommendations:</strong> International standards for combating money laundering and terrorist financing.</li>
<li><strong>CBN Regulatory Framework for Payment Service Providers:</strong> Specific requirements for licensed payment platforms.</li>
</ul>

<h2>3. Scope and Application</h2>
<p>This policy applies to:</p>
<ul>
<li>All merchants, users, and customers who access or use the Bridgenetic platform.</li>
<li>All employees, contractors, and agents of Bridgenetic.</li>
<li>All transactions processed through our payment infrastructure, including virtual account deposits, wallet transfers, and fund disbursements.</li>
<li>All business relationships established through the platform.</li>
<li>All third-party service providers and banking partners engaged by Bridgenetic.</li>
</ul>

<h2>4. Customer Due Diligence (CDD)</h2>
<h3>4.1 Standard Due Diligence</h3>
<p>Before establishing a business relationship, we conduct Customer Due Diligence on all merchants, which includes:</p>
<ul>
<li>Verification of the identity of the merchant and beneficial owners using reliable, independent source documents.</li>
<li>Verification of business registration with the Corporate Affairs Commission (CAC).</li>
<li>Collection and verification of Bank Verification Number (BVN) for individual merchants.</li>
<li>Understanding the nature and purpose of the business relationship.</li>
<li>Assessment of the expected transaction patterns and volumes.</li>
<li>Verification of the source of funds where applicable.</li>
</ul>

<h3>4.2 Enhanced Due Diligence (EDD)</h3>
<p>Enhanced Due Diligence is applied in higher-risk situations, including:</p>
<ul>
<li>Merchants operating in high-risk business categories (as defined by CBN guidelines).</li>
<li>Politically Exposed Persons (PEPs) and their associates or family members.</li>
<li>Merchants with complex ownership structures or unusual business models.</li>
<li>Transactions involving jurisdictions identified as high-risk by FATF or CBN.</li>
<li>Merchants whose transaction patterns significantly deviate from their stated business profile.</li>
<li>Any situation where there is a higher risk of money laundering or terrorist financing.</li>
</ul>

<h3>4.3 Ongoing Due Diligence</h3>
<p>We conduct ongoing monitoring of all business relationships to ensure that:</p>
<ul>
<li>Transactions are consistent with our knowledge of the merchant's business and risk profile.</li>
<li>Merchant information remains current and accurate.</li>
<li>Changes in business patterns or ownership are identified and assessed.</li>
<li>Periodic reviews are conducted based on the merchant's risk classification.</li>
</ul>

<h2>5. Risk-Based Approach</h2>
<p>Bridgenetic employs a risk-based approach to AML/CFT compliance, which involves:</p>
<ul>
<li><strong>Risk Assessment:</strong> Regular assessment of money laundering and terrorist financing risks associated with our products, services, customers, and geographic exposure.</li>
<li><strong>Risk Classification:</strong> Categorizing merchants into low, medium, and high-risk categories based on multiple factors including business type, transaction volumes, geographic location, and ownership structure.</li>
<li><strong>Proportionate Controls:</strong> Applying controls and monitoring measures proportionate to the identified risk level.</li>
<li><strong>Regular Review:</strong> Periodic reassessment of risk classifications and updating controls as necessary.</li>
</ul>

<h2>6. Transaction Monitoring</h2>
<p>We maintain robust transaction monitoring systems designed to detect suspicious activities:</p>
<ul>
<li><strong>Automated Monitoring:</strong> Real-time and batch monitoring of all transactions against predefined rules and thresholds.</li>
<li><strong>Pattern Analysis:</strong> Detection of unusual transaction patterns, including structuring (smurfing), rapid movement of funds, and circular transactions.</li>
<li><strong>Threshold Monitoring:</strong> Flagging transactions that exceed specified monetary thresholds for manual review.</li>
<li><strong>Velocity Checks:</strong> Monitoring the frequency and speed of transactions to identify potential layering activities.</li>
<li><strong>Behavioral Analytics:</strong> Comparing actual transaction behavior against expected patterns based on the merchant's profile.</li>
<li><strong>Cross-Reference Checks:</strong> Matching transaction parties against sanctions lists, PEP databases, and adverse media sources.</li>
</ul>

<h2>7. Suspicious Activity Reporting</h2>
<p>When suspicious activity is identified, Bridgenetic follows a structured reporting process:</p>
<ul>
<li><strong>Internal Reporting:</strong> All employees are required to report suspicious activities to the designated Compliance Officer immediately upon detection.</li>
<li><strong>Investigation:</strong> The Compliance team conducts a thorough investigation of flagged activities to determine whether a Suspicious Transaction Report (STR) is warranted.</li>
<li><strong>Filing STRs:</strong> Where warranted, Suspicious Transaction Reports are filed with the Nigeria Financial Intelligence Unit (NFIU) within the prescribed timeframe.</li>
<li><strong>Currency Transaction Reports (CTRs):</strong> Reports are filed for transactions meeting the mandatory reporting thresholds as specified by the CBN and NFIU.</li>
<li><strong>Tipping Off Prohibition:</strong> Under no circumstances will we inform the subject of a report that a suspicious activity report has been or will be filed.</li>
</ul>

<h2>8. Sanctions Screening</h2>
<p>Bridgenetic maintains comprehensive sanctions screening procedures:</p>
<ul>
<li>Screening all merchants and transaction parties against applicable sanctions lists including UN Security Council sanctions, OFAC SDN list, EU sanctions, and Nigerian domestic sanctions.</li>
<li>Real-time screening of transactions to prevent processing of payments involving sanctioned individuals, entities, or jurisdictions.</li>
<li>Regular updates to sanctions databases to ensure current and accurate screening.</li>
<li>Immediate escalation and blocking of any matches or potential matches pending investigation.</li>
</ul>

<h2>9. Record Keeping</h2>
<p>In compliance with regulatory requirements, Bridgenetic maintains comprehensive records:</p>
<ul>
<li><strong>CDD Records:</strong> All customer identification and verification documents are retained for a minimum of 5 years after the termination of the business relationship.</li>
<li><strong>Transaction Records:</strong> Complete records of all transactions, including amounts, dates, parties involved, and nature of transactions, retained for a minimum of 6 years.</li>
<li><strong>STR Records:</strong> All suspicious transaction reports and supporting documentation retained for a minimum of 5 years from the date of filing.</li>
<li><strong>Correspondence:</strong> All AML/CFT-related correspondence with regulatory authorities retained indefinitely.</li>
<li><strong>Training Records:</strong> Records of staff AML/CFT training, including dates, content, and attendance.</li>
</ul>

<h2>10. Staff Training and Awareness</h2>
<p>Bridgenetic ensures all relevant personnel receive appropriate AML/CFT training:</p>
<ul>
<li><strong>Induction Training:</strong> All new employees receive AML/CFT awareness training as part of their onboarding process.</li>
<li><strong>Regular Training:</strong> Annual refresher training for all staff on AML/CFT obligations, red flags, and reporting procedures.</li>
<li><strong>Specialized Training:</strong> Enhanced training for compliance staff, customer-facing teams, and senior management on emerging risks and regulatory updates.</li>
<li><strong>Awareness Programs:</strong> Ongoing communication of AML/CFT developments, typologies, and case studies.</li>
</ul>

<h2>11. Compliance Governance</h2>
<p>Our AML/CFT compliance governance structure includes:</p>
<ul>
<li><strong>Chief Compliance Officer (CCO):</strong> A designated senior officer responsible for overseeing the AML/CFT program and reporting to the Board.</li>
<li><strong>Compliance Team:</strong> Dedicated personnel responsible for day-to-day AML/CFT operations, monitoring, and investigations.</li>
<li><strong>Board Oversight:</strong> Regular reporting to the Board of Directors on AML/CFT matters, including risk assessments, program effectiveness, and regulatory developments.</li>
<li><strong>Independent Audit:</strong> Annual independent review of the AML/CFT program by qualified internal or external auditors.</li>
</ul>

<h2>12. Prohibited Activities</h2>
<p>The following activities are strictly prohibited on the Bridgenetic platform:</p>
<ul>
<li>Processing transactions known or suspected to involve proceeds of crime.</li>
<li>Facilitating transactions for the purpose of money laundering or terrorist financing.</li>
<li>Structuring transactions to avoid reporting thresholds.</li>
<li>Processing transactions involving sanctioned individuals, entities, or jurisdictions.</li>
<li>Operating shell companies or fictitious businesses through the platform.</li>
<li>Using the platform for Ponzi schemes, advance fee fraud (419), or other financial crimes.</li>
<li>Facilitating transactions related to corruption, bribery, or embezzlement of public funds.</li>
</ul>

<h2>13. Enforcement and Consequences</h2>
<p>Violations of this AML/CFT Policy may result in:</p>
<ul>
<li>Immediate suspension or termination of the merchant account.</li>
<li>Freezing of funds pending investigation.</li>
<li>Filing of Suspicious Transaction Reports with the NFIU.</li>
<li>Referral to law enforcement agencies including the EFCC, NFIU, or Nigeria Police Force.</li>
<li>Civil and criminal liability under applicable Nigerian law.</li>
</ul>

<h2>14. Cooperation with Authorities</h2>
<p>Bridgenetic maintains full cooperation with regulatory and law enforcement authorities:</p>
<ul>
<li>Prompt response to lawful requests for information from the CBN, NFIU, EFCC, and other competent authorities.</li>
<li>Participation in industry-wide AML/CFT initiatives and information-sharing arrangements.</li>
<li>Compliance with court orders, regulatory directives, and account freezing requests.</li>
<li>Proactive engagement with regulators on emerging risks and compliance challenges.</li>
</ul>

<h2>15. Policy Review and Updates</h2>
<p>This AML/CFT Policy is reviewed and updated:</p>
<ul>
<li>At least annually, or more frequently as required by regulatory changes.</li>
<li>Following significant changes to our products, services, or business model.</li>
<li>In response to identified deficiencies or audit findings.</li>
<li>When new money laundering or terrorist financing typologies are identified.</li>
</ul>

<h2>16. Contact Information</h2>
<p>For questions or concerns regarding this AML/CFT Policy, or to report suspicious activity, please contact:</p>
<ul>
<li><strong>Compliance Officer:</strong> compliance@bridgenetic.com</li>
<li><strong>General Inquiries:</strong> legal@bridgenetic.com</li>
<li><strong>Website:</strong> https://bridgenetic.com</li>
</ul>
<p><em>Last updated: May 2026</em></p>
HTML;
    }

    private function getComplianceContent(): string
    {
        return <<<'HTML'
<h2>1. Our Commitment to Regulatory Compliance</h2>
<p>Bridgenetic Modern Payment Infrastructure ("Bridgenetic") operates within a comprehensive regulatory framework designed to ensure the safety, security, and integrity of our payment services. As a payment infrastructure provider serving businesses across Nigeria and Africa, we are committed to maintaining the highest standards of regulatory compliance and corporate governance.</p>
<p>This page outlines our regulatory obligations, certifications, and the frameworks we adhere to in delivering secure, reliable payment infrastructure services.</p>

<h2>2. Central Bank of Nigeria (CBN) Licensing and Oversight</h2>
<p>Bridgenetic operates under the regulatory oversight of the Central Bank of Nigeria, the primary regulator of payment systems and financial services in Nigeria. Our compliance with CBN regulations includes:</p>
<ul>
<li><strong>Payment Service Provider Licensing:</strong> We operate in accordance with the CBN's regulatory framework for payment service providers, ensuring all our services meet the prescribed standards.</li>
<li><strong>Regulatory Reporting:</strong> We submit regular reports to the CBN as required, including transaction volumes, system availability metrics, and incident reports.</li>
<li><strong>Capital Requirements:</strong> We maintain the minimum capital requirements as prescribed by the CBN for our category of payment service provider.</li>
<li><strong>Operational Standards:</strong> Our infrastructure, processes, and controls meet the operational standards set by the CBN for electronic payment platforms.</li>
<li><strong>Consumer Protection:</strong> We adhere to CBN consumer protection guidelines, ensuring fair treatment of merchants and their customers.</li>
</ul>

<h2>3. Data Protection Compliance (NDPR/NDPA)</h2>
<p>We are fully committed to protecting personal and business data in compliance with Nigerian data protection legislation:</p>
<h3>3.1 Nigeria Data Protection Act (NDPA) 2023</h3>
<ul>
<li>Appointment of a qualified Data Protection Officer (DPO) to oversee compliance.</li>
<li>Implementation of data protection impact assessments (DPIAs) for high-risk processing activities.</li>
<li>Maintenance of comprehensive records of processing activities.</li>
<li>Ensuring lawful basis for all personal data processing.</li>
<li>Facilitating data subject rights including access, rectification, erasure, and portability.</li>
<li>Implementing appropriate technical and organizational security measures.</li>
<li>Compliance with cross-border data transfer requirements.</li>
</ul>

<h3>3.2 Nigeria Data Protection Regulation (NDPR) 2019</h3>
<ul>
<li>Annual data protection audit conducted by licensed Data Protection Compliance Organizations (DPCOs).</li>
<li>Filing of annual compliance reports with the Nigeria Data Protection Commission (NDPC).</li>
<li>Implementation of privacy-by-design principles in all platform development.</li>
<li>Maintaining transparency in data collection and processing through clear privacy notices.</li>
</ul>

<h2>4. Payment Card Industry Data Security Standard (PCI DSS)</h2>
<p>Although Bridgenetic primarily processes bank transfer payments through virtual accounts, we maintain PCI DSS compliance standards to ensure the highest level of data security:</p>
<ul>
<li><strong>Network Security:</strong> Implementation of firewalls, network segmentation, and secure configurations to protect payment data.</li>
<li><strong>Data Encryption:</strong> All sensitive data is encrypted in transit (TLS 1.2+) and at rest (AES-256) using industry-standard cryptographic protocols.</li>
<li><strong>Access Control:</strong> Role-based access controls with the principle of least privilege applied across all systems.</li>
<li><strong>Monitoring and Testing:</strong> Continuous monitoring of network resources, regular vulnerability scanning, and annual penetration testing.</li>
<li><strong>Security Policies:</strong> Comprehensive information security policies reviewed and updated annually.</li>
<li><strong>Incident Response:</strong> Documented incident response procedures with defined roles, communication plans, and recovery processes.</li>
</ul>

<h2>5. Anti-Money Laundering and Counter-Terrorism Financing (AML/CFT)</h2>
<p>Our AML/CFT compliance framework is comprehensive and aligned with both Nigerian regulations and international standards:</p>
<ul>
<li><strong>Money Laundering (Prohibition) Act 2011 (as amended):</strong> Full compliance with Nigeria's primary anti-money laundering legislation.</li>
<li><strong>CBN AML/CFT Regulations:</strong> Adherence to all CBN directives on anti-money laundering for payment service providers.</li>
<li><strong>FATF Recommendations:</strong> Alignment with the Financial Action Task Force's 40 Recommendations on combating money laundering and terrorist financing.</li>
<li><strong>Customer Due Diligence:</strong> Rigorous KYC procedures including identity verification, beneficial ownership identification, and ongoing monitoring.</li>
<li><strong>Transaction Monitoring:</strong> Automated and manual monitoring systems to detect suspicious patterns and activities.</li>
<li><strong>Suspicious Transaction Reporting:</strong> Timely filing of STRs with the Nigeria Financial Intelligence Unit (NFIU).</li>
<li><strong>Sanctions Compliance:</strong> Real-time screening against UN, OFAC, EU, and Nigerian sanctions lists.</li>
</ul>
<p>For detailed information, please refer to our <a href="/aml-policy">Anti-Money Laundering Policy</a>.</p>

<h2>6. Know Your Customer (KYC) Requirements</h2>
<p>Our KYC framework ensures we properly identify and verify all merchants using our platform:</p>
<ul>
<li><strong>Identity Verification:</strong> Verification of individual identity using government-issued identification documents and Bank Verification Number (BVN).</li>
<li><strong>Business Verification:</strong> Confirmation of business registration with the Corporate Affairs Commission (CAC) and verification of business address.</li>
<li><strong>Beneficial Ownership:</strong> Identification and verification of ultimate beneficial owners with significant control or ownership stakes.</li>
<li><strong>Risk Profiling:</strong> Assessment of each merchant's risk level based on business type, expected transaction volumes, and other relevant factors.</li>
<li><strong>Ongoing Monitoring:</strong> Continuous review of merchant activities and periodic re-verification of KYC information.</li>
<li><strong>Enhanced Due Diligence:</strong> Additional verification measures for high-risk merchants, PEPs, and complex business structures.</li>
</ul>

<h2>7. Consumer Protection</h2>
<p>We are committed to protecting the interests of merchants and their end customers:</p>
<ul>
<li><strong>Transparent Pricing:</strong> Clear disclosure of all fees and charges with no hidden costs.</li>
<li><strong>Dispute Resolution:</strong> Fair and efficient dispute resolution mechanisms for transaction-related complaints.</li>
<li><strong>Fund Safety:</strong> Merchant funds are held in segregated accounts with licensed banking partners, ensuring protection against operational risks.</li>
<li><strong>Service Availability:</strong> Commitment to maintaining 99.9% platform uptime with transparent status reporting.</li>
<li><strong>Data Privacy:</strong> Protection of merchant and customer data in accordance with NDPA/NDPR requirements.</li>
<li><strong>Fair Treatment:</strong> Non-discriminatory access to services and fair treatment in all business dealings.</li>
</ul>

<h2>8. Cybersecurity Framework</h2>
<p>Our cybersecurity posture is built on multiple layers of defense:</p>
<ul>
<li><strong>Infrastructure Security:</strong> Enterprise-grade cloud infrastructure with redundancy, failover capabilities, and geographic distribution.</li>
<li><strong>Application Security:</strong> Secure software development lifecycle (SDLC) with code reviews, static analysis, and dynamic testing.</li>
<li><strong>API Security:</strong> Bearer token authentication, request signing, rate limiting, and IP whitelisting for API access.</li>
<li><strong>Monitoring and Detection:</strong> 24/7 security monitoring with automated alerting for anomalous activities.</li>
<li><strong>Incident Response:</strong> Documented incident response plan with defined escalation procedures and communication protocols.</li>
<li><strong>Business Continuity:</strong> Comprehensive disaster recovery and business continuity plans tested regularly.</li>
<li><strong>Third-Party Security:</strong> Security assessments of all third-party vendors and service providers.</li>
</ul>

<h2>9. Reporting Obligations</h2>
<p>Bridgenetic fulfills various reporting obligations to regulatory authorities:</p>
<ul>
<li><strong>CBN Returns:</strong> Regular submission of operational and financial returns as prescribed by the Central Bank of Nigeria.</li>
<li><strong>NFIU Reports:</strong> Filing of Suspicious Transaction Reports (STRs) and Currency Transaction Reports (CTRs) with the Nigeria Financial Intelligence Unit.</li>
<li><strong>NDPC Reports:</strong> Annual data protection compliance reports and breach notifications to the Nigeria Data Protection Commission.</li>
<li><strong>Incident Reports:</strong> Timely reporting of security incidents, system outages, and fraud events to relevant authorities.</li>
<li><strong>Audit Reports:</strong> Submission of internal and external audit reports as required by regulators.</li>
</ul>

<h2>10. Audit and Oversight</h2>
<p>Our compliance program is subject to regular audit and oversight:</p>
<ul>
<li><strong>Internal Audit:</strong> Regular internal audits of compliance controls, processes, and procedures.</li>
<li><strong>External Audit:</strong> Annual external audits by qualified, independent auditors.</li>
<li><strong>Regulatory Examinations:</strong> Full cooperation with regulatory examinations and inspections by the CBN and other authorities.</li>
<li><strong>Penetration Testing:</strong> Annual penetration testing by certified security professionals.</li>
<li><strong>Compliance Reviews:</strong> Quarterly reviews of compliance program effectiveness with reporting to senior management and the Board.</li>
</ul>

<h2>11. Regulatory Partnerships</h2>
<p>Bridgenetic maintains constructive relationships with key regulatory bodies:</p>
<ul>
<li><strong>Central Bank of Nigeria (CBN):</strong> Primary regulator for payment systems and financial services.</li>
<li><strong>Nigeria Data Protection Commission (NDPC):</strong> Oversight of data protection compliance.</li>
<li><strong>Nigeria Financial Intelligence Unit (NFIU):</strong> Financial intelligence and suspicious activity reporting.</li>
<li><strong>Economic and Financial Crimes Commission (EFCC):</strong> Enforcement of financial crime legislation.</li>
<li><strong>Nigeria Inter-Bank Settlement System (NIBSS):</strong> National payment infrastructure and settlement.</li>
<li><strong>Corporate Affairs Commission (CAC):</strong> Business registration and corporate governance.</li>
</ul>

<h2>12. Industry Standards and Best Practices</h2>
<p>Beyond regulatory requirements, we adhere to industry best practices:</p>
<ul>
<li><strong>ISO 27001:</strong> Information security management system standards for protecting information assets.</li>
<li><strong>OWASP Guidelines:</strong> Application security best practices for web application development.</li>
<li><strong>NIST Cybersecurity Framework:</strong> Comprehensive approach to managing cybersecurity risk.</li>
<li><strong>SOC 2 Principles:</strong> Service organization controls for security, availability, and confidentiality.</li>
</ul>

<h2>13. Compliance Training</h2>
<p>All Bridgenetic personnel receive regular compliance training covering:</p>
<ul>
<li>AML/CFT awareness and suspicious activity identification.</li>
<li>Data protection principles and obligations under NDPA/NDPR.</li>
<li>Information security best practices and incident reporting.</li>
<li>Consumer protection requirements and fair treatment principles.</li>
<li>Regulatory updates and changes to compliance requirements.</li>
<li>Ethics, anti-bribery, and anti-corruption policies.</li>
</ul>

<h2>14. Whistleblowing and Reporting</h2>
<p>We maintain channels for reporting compliance concerns:</p>
<ul>
<li>Internal whistleblowing mechanisms for employees to report concerns without fear of retaliation.</li>
<li>External reporting channels for merchants and third parties to raise compliance-related issues.</li>
<li>Protection for whistleblowers in accordance with applicable Nigerian law.</li>
</ul>

<h2>15. Contact Our Compliance Team</h2>
<p>For questions about our regulatory compliance, certifications, or to report compliance concerns:</p>
<ul>
<li><strong>Compliance Team:</strong> compliance@bridgenetic.com</li>
<li><strong>Data Protection Officer:</strong> privacy@bridgenetic.com</li>
<li><strong>General Inquiries:</strong> legal@bridgenetic.com</li>
<li><strong>Website:</strong> https://bridgenetic.com</li>
</ul>
<p><em>Last updated: May 2026</em></p>
HTML;
    }

    private function getDocumentationContent(): string
    {
        return file_get_contents(__DIR__ . '/documentation-content.html');
    }
}
