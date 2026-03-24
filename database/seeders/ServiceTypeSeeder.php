<?php

namespace Database\Seeders;

use App\Models\ServiceType;
use Illuminate\Database\Seeder;

class ServiceTypeSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'name' => 'Individual Tax Filing',
                'slug' => 'individual-tax',
                'description' => 'Federal and state tax preparation for individuals, including W-2, 1099, Schedule C, and more.',
                'icon' => 'user',
                'category' => 'tax',
                'base_price' => 299.00,
                'sort_order' => 1,
                'intake_questions' => [
                    ['q' => 'What is your filing status?', 'type' => 'select', 'options' => ['Single', 'Married Filing Jointly', 'Married Filing Separately', 'Head of Household', 'Qualifying Widow(er)'], 'required' => true],
                    ['q' => 'Do you have W-2 income?', 'type' => 'boolean', 'required' => true],
                    ['q' => 'Do you have 1099 income (freelance, contract, etc.)?', 'type' => 'boolean', 'required' => true],
                    ['q' => 'Do you own a home?', 'type' => 'boolean'],
                    ['q' => 'Do you have investment income (stocks, crypto, rental)?', 'type' => 'boolean'],
                    ['q' => 'Did you have any major life changes this year (marriage, child, home purchase)?', 'type' => 'text'],
                    ['q' => 'How many states did you earn income in?', 'type' => 'number', 'required' => true],
                    ['q' => 'Did you file taxes last year?', 'type' => 'boolean'],
                ],
                'required_documents' => ['w-2', '1099', 'id-document', 'ssn-card', 'prior-year-return'],
            ],
            [
                'name' => 'Business Tax Filing',
                'slug' => 'business-tax',
                'description' => 'Tax preparation for LLCs, S-Corps, C-Corps, partnerships, and sole proprietors.',
                'icon' => 'building',
                'category' => 'tax',
                'base_price' => 799.00,
                'sort_order' => 2,
                'intake_questions' => [
                    ['q' => 'What is your business entity type?', 'type' => 'select', 'options' => ['Sole Proprietorship', 'Single-Member LLC', 'Multi-Member LLC', 'S-Corporation', 'C-Corporation', 'Partnership'], 'required' => true],
                    ['q' => 'What is your approximate annual revenue?', 'type' => 'select', 'options' => ['Under $50K', '$50K-$250K', '$250K-$1M', '$1M-$5M', 'Over $5M'], 'required' => true],
                    ['q' => 'How many employees do you have?', 'type' => 'number'],
                    ['q' => 'Do you have payroll?', 'type' => 'boolean'],
                    ['q' => 'What state is your business registered in?', 'type' => 'text', 'required' => true],
                    ['q' => 'Do you need bookkeeping catch-up?', 'type' => 'boolean'],
                ],
                'required_documents' => ['ein-letter', 'prior-year-return', 'profit-loss', 'balance-sheet', 'bank-statements'],
            ],
            [
                'name' => 'CPA Firm Outsourcing',
                'slug' => 'cpa-outsourcing',
                'description' => 'White-label tax preparation and review services for CPA firms needing capacity support.',
                'icon' => 'briefcase',
                'category' => 'tax',
                'base_price' => null,
                'sort_order' => 3,
                'intake_questions' => [
                    ['q' => 'How many returns do you need help with per season?', 'type' => 'select', 'options' => ['1-25', '26-100', '101-500', '500+'], 'required' => true],
                    ['q' => 'What types of returns?', 'type' => 'multiselect', 'options' => ['Individual 1040', 'Business (1120/1120S/1065)', 'Trusts & Estates', 'Non-Profit'], 'required' => true],
                    ['q' => 'What tax software do you use?', 'type' => 'text'],
                    ['q' => 'What is your typical turnaround requirement?', 'type' => 'select', 'options' => ['24 hours', '48 hours', '1 week', 'Flexible'], 'required' => true],
                    ['q' => 'Do you need review-level or full prep?', 'type' => 'select', 'options' => ['Full Preparation', 'Review Only', 'Both'], 'required' => true],
                ],
                'required_documents' => [],
            ],
            [
                'name' => 'FBAR/FATCA Filing',
                'slug' => 'fbar-fatca',
                'description' => 'Foreign Bank Account Reporting (FBAR) and FATCA compliance filing.',
                'icon' => 'globe',
                'category' => 'compliance',
                'base_price' => 399.00,
                'sort_order' => 4,
                'intake_questions' => [
                    ['q' => 'Do you have foreign bank accounts with aggregate value over $10,000?', 'type' => 'boolean', 'required' => true],
                    ['q' => 'How many foreign accounts do you have?', 'type' => 'number', 'required' => true],
                    ['q' => 'In which countries are your accounts?', 'type' => 'text', 'required' => true],
                    ['q' => 'Have you filed FBAR before?', 'type' => 'boolean'],
                    ['q' => 'Are you a US citizen, green card holder, or resident alien?', 'type' => 'select', 'options' => ['US Citizen', 'Green Card Holder', 'Resident Alien', 'Other'], 'required' => true],
                    ['q' => 'Have you received any IRS notices about foreign accounts?', 'type' => 'boolean'],
                ],
                'required_documents' => ['foreign-bank-statements', 'id-document', 'prior-fbar'],
            ],
            [
                'name' => 'ITIN Application',
                'slug' => 'itin',
                'description' => 'Individual Taxpayer Identification Number application processing.',
                'icon' => 'id-card',
                'category' => 'compliance',
                'base_price' => 349.00,
                'sort_order' => 5,
                'intake_questions' => [
                    ['q' => 'Why do you need an ITIN?', 'type' => 'select', 'options' => ['Tax filing requirement', 'Dependent on tax return', 'Treaty benefit claim', 'Other'], 'required' => true],
                    ['q' => 'Have you applied for an ITIN before?', 'type' => 'boolean', 'required' => true],
                    ['q' => 'Do you have a valid passport?', 'type' => 'boolean', 'required' => true],
                    ['q' => 'What is your country of citizenship?', 'type' => 'text', 'required' => true],
                ],
                'required_documents' => ['passport', 'visa', 'w-7-form', 'tax-return'],
            ],
            [
                'name' => 'Bookkeeping & Accounting',
                'slug' => 'bookkeeping',
                'description' => 'Monthly bookkeeping, financial statements, and accounting services.',
                'icon' => 'calculator',
                'category' => 'accounting',
                'base_price' => 499.00,
                'sort_order' => 6,
                'intake_questions' => [
                    ['q' => 'What accounting software do you use?', 'type' => 'select', 'options' => ['QuickBooks Online', 'QuickBooks Desktop', 'Xero', 'FreshBooks', 'None'], 'required' => true],
                    ['q' => 'How many monthly transactions do you have?', 'type' => 'select', 'options' => ['Under 50', '50-200', '200-500', '500+'], 'required' => true],
                    ['q' => 'Do you need catch-up bookkeeping?', 'type' => 'boolean'],
                    ['q' => 'How many months behind are you?', 'type' => 'number'],
                ],
                'required_documents' => ['bank-statements', 'credit-card-statements', 'prior-financials'],
            ],
            [
                'name' => 'Entity Formation',
                'slug' => 'entity-formation',
                'description' => 'LLC, S-Corp, C-Corp formation with EIN and state registration.',
                'icon' => 'building-office',
                'category' => 'formation',
                'base_price' => 499.00,
                'sort_order' => 7,
                'intake_questions' => [
                    ['q' => 'What type of entity do you want to form?', 'type' => 'select', 'options' => ['LLC', 'S-Corporation', 'C-Corporation', 'Partnership', 'Not Sure'], 'required' => true],
                    ['q' => 'Which state do you want to form in?', 'type' => 'text', 'required' => true],
                    ['q' => 'How many owners/members will there be?', 'type' => 'number', 'required' => true],
                    ['q' => 'What is the primary business activity?', 'type' => 'text', 'required' => true],
                    ['q' => 'Do you need a registered agent?', 'type' => 'boolean'],
                ],
                'required_documents' => ['id-document', 'ssn-card'],
            ],
        ];

        foreach ($services as $service) {
            ServiceType::updateOrCreate(
                ['slug' => $service['slug']],
                $service
            );
        }
    }
}
