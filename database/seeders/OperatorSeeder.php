<?php

namespace Database\Seeders;

use App\Models\Operator;
use Illuminate\Database\Seeder;

class OperatorSeeder extends Seeder
{
    public function run(): void
    {
        $operators = [
            [
                'name' => 'Türk Telekom',
                'slug' => 'turk-telekom',
                'type' => 'mno',
                'website_url' => 'https://www.turktelekom.com.tr',
                'affiliate_base_url' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Turkcell',
                'slug' => 'turkcell',
                'type' => 'mno',
                'website_url' => 'https://www.turkcell.com.tr',
                'affiliate_base_url' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Vodafone',
                'slug' => 'vodafone',
                'type' => 'mno',
                'website_url' => 'https://www.vodafone.com.tr',
                'affiliate_base_url' => null,
                'is_active' => true,
            ],
        ];

        foreach ($operators as $data) {
            Operator::updateOrCreate(['slug' => $data['slug']], $data);
        }
    }
}
