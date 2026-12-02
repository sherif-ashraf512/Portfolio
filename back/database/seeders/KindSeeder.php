<?php

namespace Database\Seeders;

use App\Models\Kind;
use Illuminate\Database\Seeder;

/** The starting list of kinds. The owner edits it from the dashboard. Runs everywhere; never overwrites a kind that already exists. */
class KindSeeder extends Seeder
{
    public function run(): void
    {
        $kinds = [
            ['saas', 'منتج SaaS', 'SaaS product'],
            ['erp', 'نظام إدارة (ERP)', 'Management system / ERP'],
            ['edtech', 'منصة تعليمية', 'Learning platform'],
        ];

        foreach ($kinds as $i => [$slug, $ar, $en]) {
            Kind::firstOrCreate(['slug' => $slug], ['name' => ['ar' => $ar, 'en' => $en], 'sort_order' => $i + 1]);
        }
    }
}
