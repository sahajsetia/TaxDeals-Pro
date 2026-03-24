<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use Illuminate\Database\Seeder;

class DocumentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            // Income Documents
            ['name' => 'W-2', 'slug' => 'w-2', 'group' => 'income', 'description' => 'Wage and Tax Statement from employer', 'sort_order' => 1],
            ['name' => '1099-NEC', 'slug' => '1099-nec', 'group' => 'income', 'description' => 'Non-Employee Compensation', 'sort_order' => 2],
            ['name' => '1099-MISC', 'slug' => '1099-misc', 'group' => 'income', 'description' => 'Miscellaneous Income', 'sort_order' => 3],
            ['name' => '1099-INT', 'slug' => '1099-int', 'group' => 'income', 'description' => 'Interest Income', 'sort_order' => 4],
            ['name' => '1099-DIV', 'slug' => '1099-div', 'group' => 'income', 'description' => 'Dividend Income', 'sort_order' => 5],
            ['name' => '1099-B', 'slug' => '1099-b', 'group' => 'income', 'description' => 'Brokerage/Investment Statement', 'sort_order' => 6],
            ['name' => '1099-R', 'slug' => '1099-r', 'group' => 'income', 'description' => 'Retirement Distribution', 'sort_order' => 7],
            ['name' => '1099-G', 'slug' => '1099-g', 'group' => 'income', 'description' => 'Government Payments (unemployment, state refund)', 'sort_order' => 8],
            ['name' => '1099-K', 'slug' => '1099-k', 'group' => 'income', 'description' => 'Payment Card/Third Party Network Transactions', 'sort_order' => 9],
            ['name' => 'K-1 (Schedule K-1)', 'slug' => 'k-1', 'group' => 'income', 'description' => 'Partner/Shareholder Share of Income', 'sort_order' => 10],
            ['name' => 'SSA-1099', 'slug' => 'ssa-1099', 'group' => 'income', 'description' => 'Social Security Benefit Statement', 'sort_order' => 11],

            // Deduction Documents
            ['name' => '1098 Mortgage Interest', 'slug' => '1098', 'group' => 'deduction', 'description' => 'Mortgage Interest Statement', 'sort_order' => 20],
            ['name' => '1098-T Tuition', 'slug' => '1098-t', 'group' => 'deduction', 'description' => 'Tuition Statement', 'sort_order' => 21],
            ['name' => '1098-E Student Loan', 'slug' => '1098-e', 'group' => 'deduction', 'description' => 'Student Loan Interest Statement', 'sort_order' => 22],
            ['name' => 'Charitable Donation Receipts', 'slug' => 'charitable-receipts', 'group' => 'deduction', 'description' => 'Receipts for charitable contributions', 'sort_order' => 23],
            ['name' => 'Medical Expense Records', 'slug' => 'medical-expenses', 'group' => 'deduction', 'description' => 'Medical and dental expense documentation', 'sort_order' => 24],
            ['name' => 'Property Tax Statement', 'slug' => 'property-tax', 'group' => 'deduction', 'description' => 'Property tax payment records', 'sort_order' => 25],

            // Identity Documents
            ['name' => 'Government-Issued ID', 'slug' => 'id-document', 'group' => 'identity', 'description' => 'Driver\'s license, state ID, or passport', 'sort_order' => 30],
            ['name' => 'Social Security Card', 'slug' => 'ssn-card', 'group' => 'identity', 'description' => 'SSN card for filer, spouse, and dependents', 'sort_order' => 31],
            ['name' => 'Passport', 'slug' => 'passport', 'group' => 'identity', 'description' => 'Valid passport', 'sort_order' => 32],
            ['name' => 'Visa', 'slug' => 'visa', 'group' => 'identity', 'description' => 'Current visa documentation', 'sort_order' => 33],

            // Prior Year
            ['name' => 'Prior Year Tax Return', 'slug' => 'prior-year-return', 'group' => 'prior_year', 'description' => 'Previous year federal and state tax return', 'sort_order' => 40],
            ['name' => 'Prior Year FBAR', 'slug' => 'prior-fbar', 'group' => 'prior_year', 'description' => 'Previous year FBAR filing', 'sort_order' => 41],

            // Business Documents
            ['name' => 'EIN Letter', 'slug' => 'ein-letter', 'group' => 'business', 'description' => 'IRS EIN assignment letter', 'sort_order' => 50],
            ['name' => 'Profit & Loss Statement', 'slug' => 'profit-loss', 'group' => 'business', 'description' => 'Year-to-date P&L statement', 'sort_order' => 51],
            ['name' => 'Balance Sheet', 'slug' => 'balance-sheet', 'group' => 'business', 'description' => 'Current balance sheet', 'sort_order' => 52],
            ['name' => 'Bank Statements', 'slug' => 'bank-statements', 'group' => 'business', 'description' => 'Business bank account statements', 'sort_order' => 53],
            ['name' => 'Credit Card Statements', 'slug' => 'credit-card-statements', 'group' => 'business', 'description' => 'Business credit card statements', 'sort_order' => 54],
            ['name' => 'Prior Year Financials', 'slug' => 'prior-financials', 'group' => 'business', 'description' => 'Previous year financial statements', 'sort_order' => 55],

            // Compliance
            ['name' => 'Foreign Bank Statements', 'slug' => 'foreign-bank-statements', 'group' => 'compliance', 'description' => 'Statements from foreign financial accounts', 'sort_order' => 60],
            ['name' => 'W-7 Form', 'slug' => 'w-7-form', 'group' => 'compliance', 'description' => 'ITIN application form', 'sort_order' => 61],

            // Other
            ['name' => 'Engagement Letter', 'slug' => 'engagement-letter', 'group' => 'other', 'description' => 'Signed engagement letter', 'sort_order' => 70],
            ['name' => 'Other Document', 'slug' => 'other', 'group' => 'other', 'description' => 'Miscellaneous supporting document', 'sort_order' => 99],
        ];

        foreach ($categories as $cat) {
            DocumentCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                array_merge($cat, ['is_active' => true])
            );
        }
    }
}
