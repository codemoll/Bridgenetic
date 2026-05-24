<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Command;

class BackfillCustomerSlugs extends Command
{
    protected $signature = 'customers:backfill-slugs';
    protected $description = 'Generate slugs for existing customers that do not have one';

    public function handle(): int
    {
        $total = Customer::whereNull('slug')->orWhere('slug', '')->count();

        if ($total === 0) {
            $this->info('All customers already have slugs. Nothing to do.');
            return Command::SUCCESS;
        }

        $this->info("Found {$total} customers without slugs. Processing...");

        $processed = 0;

        Customer::whereNull('slug')
            ->orWhere('slug', '')
            ->chunkById(100, function ($customers) use (&$processed, $total) {
                foreach ($customers as $customer) {
                    $name = $customer->customer_name ?: 'customer';
                    $slug = Customer::generateUniqueSlug($name, $customer->merchant_id, $customer->id);

                    $customer->slug = $slug;
                    $customer->saveQuietly();

                    $processed++;
                }

                $this->info("Processed {$processed}/{$total} customers...");
            });

        $this->info("Done! Generated slugs for {$processed} customers.");

        return Command::SUCCESS;
    }
}
