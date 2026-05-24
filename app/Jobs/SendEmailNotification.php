<?php

namespace App\Jobs;

use App\Models\EmailTemplate;
use App\Services\EmailService;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Queued job for sending email notifications using the Bridgenetic template system.
 *
 * Implements retry handling with exponential backoff (30s, 120s, 480s)
 * and skips sending if the email template is inactive.
 */
class SendEmailNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted (initial + 2 retries = 3 total).
     */
    public int $tries = 3;

    /**
     * The backoff intervals between retries: 30s, 120s, 480s (exponential).
     *
     * @var array<int>
     */
    public array $backoff = [30, 120, 480];

    /**
     * The maximum number of seconds the job can run.
     */
    public int $timeout = 30;

    public function __construct(
        private string $recipientEmail,
        private string $templateSlug,
        private array $variables = [],
        private ?string $recipientName = null
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Check if the template exists and is active before sending
        $template = EmailTemplate::where('slug', $this->templateSlug)->first();

        if (!$template) {
            Log::warning('SendEmailNotification: Email template not found', [
                'template_slug' => $this->templateSlug,
                'recipient' => $this->recipientEmail,
            ]);
            return;
        }

        if (!$template->is_active) {
            Log::warning('SendEmailNotification: Email template is inactive, skipping send', [
                'template_slug' => $this->templateSlug,
                'recipient' => $this->recipientEmail,
                'template_name' => $template->name,
            ]);
            return;
        }

        // Attempt to send the email using the existing EmailService
        $sent = EmailService::sendTemplate(
            $this->recipientEmail,
            $this->templateSlug,
            $this->variables,
            $this->recipientName
        );

        if (!$sent) {
            // If sending failed and we have retries left, throw to trigger retry
            if ($this->attempts() < $this->tries) {
                throw new \RuntimeException(
                    "Email delivery failed for template '{$this->templateSlug}' to '{$this->recipientEmail}'"
                );
            }

            // Final attempt failed — log permanent failure
            Log::error('SendEmailNotification: All retry attempts exhausted, email delivery permanently failed', [
                'recipient' => $this->recipientEmail,
                'template_slug' => $this->templateSlug,
                'attempts' => $this->attempts(),
                'timestamp' => now()->toIso8601String(),
            ]);
        }
    }

    /**
     * Handle a job failure after all retries are exhausted.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SendEmailNotification: Permanent failure', [
            'recipient' => $this->recipientEmail,
            'template_slug' => $this->templateSlug,
            'reason' => $exception->getMessage(),
            'attempts' => $this->attempts(),
            'timestamp' => now()->toIso8601String(),
        ]);

        NotificationService::notifyAllAdminsStatic(
            title: 'Email Notification Failed',
            message: "SendEmailNotification job failed after all retries for template \"{$this->templateSlug}\" to \"{$this->recipientEmail}\". Error: {$exception->getMessage()}",
            type: 'error',
            link: '/brid/system-logs'
        );
    }
}
