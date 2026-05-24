<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Services\EmailService;
use Illuminate\Http\Request;

class BulkEmailController extends Controller
{
    /**
     * Show the compose email form.
     */
    public function compose()
    {
        $merchants = Merchant::where('status', 'active')
            ->orderBy('business_name')
            ->get(['id', 'business_name', 'business_email']);

        $templates = \App\Models\EmailTemplate::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'subject', 'category']);

        $totalMerchants = $merchants->count();

        return view('admin.email.compose', compact('merchants', 'templates', 'totalMerchants'));
    }

    /**
     * Send bulk email to selected merchants.
     * Supports custom content or sending a pre-built template.
     */
    public function send(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:500',
            'body' => 'required|string',
            'recipients' => 'required|string',
            'template_slug' => 'nullable|string',
        ]);

        $subject = $request->subject;
        $body = $request->body;
        $recipientType = $request->recipients;
        $templateSlug = $request->template_slug;

        if ($recipientType === 'all') {
            $merchants = Merchant::where('status', 'active')->get();
        } else {
            $ids = array_filter(explode(',', $recipientType));
            $merchants = Merchant::whereIn('id', $ids)->get();
        }

        if ($merchants->isEmpty()) {
            return back()->with('error', 'No recipients found.')->withInput();
        }

        $sent = 0;
        $failed = 0;

        foreach ($merchants as $merchant) {
            $variables = [
                'merchant_name' => $merchant->business_name,
                'business_name' => $merchant->business_name,
                'subject' => $subject,
                'content' => $body,
                'dashboard_url' => url('/merchant/dashboard'),
                'login_url' => url('/login'),
            ];

            // Use specified template or default to custom-email
            $slug = $templateSlug ?: 'custom-email';

            $result = EmailService::sendTemplate(
                $merchant->business_email,
                $slug,
                $variables,
                $merchant->business_name
            );

            if ($result) {
                $sent++;
            } else {
                $failed++;
            }
        }

        $message = "Email sent successfully to {$sent} merchant(s).";
        if ($failed > 0) {
            $message .= " {$failed} failed.";
        }

        return redirect()->route('admin.email.compose')->with('success', $message);
    }
}
