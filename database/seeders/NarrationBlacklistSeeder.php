<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NarrationBlacklistSeeder extends Seeder
{
    public function run(): void
    {
        $entries = array_merge(
            $this->getBankNames(),
            $this->getFinancialInstitutions(),
            $this->getGovernmentAgencies(),
            $this->getFraudPatterns()
        );

        foreach ($entries as $entry) {
            DB::table('narration_blacklist')->updateOrInsert(
                ['word' => $entry['word'], 'category' => $entry['category']],
                [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    /**
     * Common Nigerian bank names.
     */
    private function getBankNames(): array
    {
        $banks = [
            'GTBank',
            'Guaranty Trust Bank',
            'Access Bank',
            'First Bank',
            'First Bank of Nigeria',
            'UBA',
            'United Bank for Africa',
            'Zenith Bank',
            'Zenith',
            'Fidelity Bank',
            'Fidelity',
            'Union Bank',
            'Sterling Bank',
            'Sterling',
            'Wema Bank',
            'Wema',
            'Stanbic IBTC',
            'Stanbic',
            'FCMB',
            'First City Monument Bank',
            'Ecobank',
            'Polaris Bank',
            'Keystone Bank',
            'Heritage Bank',
            'Providus Bank',
            'Jaiz Bank',
            'Kuda Bank',
            'Kuda',
            'OPay',
            'PalmPay',
            'Moniepoint',
            'VFD Microfinance',
            'ALAT',
            'Globus Bank',
            'Titan Trust Bank',
            'SunTrust Bank',
            'Citibank Nigeria',
            'Standard Chartered',
        ];

        return array_map(fn (string $bank) => [
            'word' => $bank,
            'category' => 'bank',
        ], $banks);
    }

    /**
     * Financial institution and regulatory body names.
     */
    private function getFinancialInstitutions(): array
    {
        $institutions = [
            'CBN',
            'Central Bank of Nigeria',
            'SEC',
            'Securities and Exchange Commission',
            'NDIC',
            'Nigeria Deposit Insurance Corporation',
            'NSE',
            'Nigerian Stock Exchange',
            'NGX',
            'PENCOM',
            'National Pension Commission',
            'NAICOM',
            'National Insurance Commission',
            'AMCON',
            'Asset Management Corporation',
            'DMO',
            'Debt Management Office',
            'FMDQ',
            'NBS',
            'National Bureau of Statistics',
        ];

        return array_map(fn (string $institution) => [
            'word' => $institution,
            'category' => 'institution',
        ], $institutions);
    }

    /**
     * Government agency names.
     */
    private function getGovernmentAgencies(): array
    {
        $agencies = [
            'EFCC',
            'Economic and Financial Crimes Commission',
            'FIRS',
            'Federal Inland Revenue Service',
            'NPC',
            'National Population Commission',
            'ICPC',
            'Independent Corrupt Practices Commission',
            'NFIU',
            'Nigerian Financial Intelligence Unit',
            'SCUML',
            'CAC',
            'Corporate Affairs Commission',
            'NIMC',
            'National Identity Management Commission',
            'NCC',
            'Nigerian Communications Commission',
            'NITDA',
            'National Information Technology Development Agency',
            'NAFDAC',
            'SON',
            'Standards Organisation of Nigeria',
            'INEC',
            'Independent National Electoral Commission',
            'NNPC',
            'Nigerian National Petroleum Corporation',
            'NIMASA',
            'Federal Ministry of Finance',
            'Ministry of Finance',
        ];

        return array_map(fn (string $agency) => [
            'word' => $agency,
            'category' => 'government',
        ], $agencies);
    }

    /**
     * Common fraud patterns and prohibited words.
     */
    private function getFraudPatterns(): array
    {
        $patterns = [
            'investment',
            'forex',
            'crypto',
            'bitcoin',
            'lottery',
            'jackpot',
            'promo',
            'giveaway',
            'free money',
            'double your money',
            'guaranteed returns',
            'ponzi',
            'mlm',
            'network marketing',
            'cash out',
            'wire transfer',
            'western union',
            'moneygram',
            'loan shark',
            'advance fee',
            'yahoo',
            'scam',
            'fraud',
            'hack',
            'phishing',
            'money laundering',
            'terrorist',
            'terrorism',
            'drug',
            'narcotic',
            'gambling',
            'betting',
            'casino',
            'slot machine',
            'sport bet',
            'naira rain',
            'alert',
            'credit alert',
            'debit alert',
            'account officer',
            'branch manager',
            'bank manager',
            'customer care',
            'help desk',
        ];

        return array_map(fn (string $pattern) => [
            'word' => $pattern,
            'category' => 'fraud_pattern',
        ], $patterns);
    }
}
