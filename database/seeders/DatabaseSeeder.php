<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Safe to run repeatedly: existing brands are never overwritten. */
    public function run(): void
    {
        $brands = [
            'ai-with-rk' => [
                'name' => 'Ai_with_RK',
                'description' => 'AI news and updates, technology developments, AI tools and tutorials, practical use cases, the future of AI and educational technology content.',
                'guidelines' => 'Technology-focused, editorial and futuristic. Keep its identity distinct from GLYMZO.',
            ],
            'itsglymzo' => [
                'name' => 'ItsGlymzo',
                'primary_color' => '#FF5A1F',
                'secondary_color' => '#0A0A0A',
                'description' => 'UI/UX and website design, branding and graphic design, motivation and creative thinking, business and startup insights, GLYMZO services and portfolio.',
                'typography' => 'Inter and Instrument Serif',
                'guidelines' => 'Black, white and warm grey with orange #FF5A1F. Premium minimal style.',
            ],
            'rk-constructions-dbell' => [
                'name' => 'R.Kandhappan Constructions & DBell Interiors',
                'description' => 'Construction progress, completed projects, interior design, architecture and home planning, building materials awareness, Vastu and construction education, customer testimonials.',
                'guidelines' => 'Premium architectural, elegant and professional. Keep this identity distinct from GLYMZO and Ai_with_RK.',
            ],
        ];

        foreach ($brands as $slug => $data) {
            $brand = Brand::firstOrCreate(['slug' => $slug], [
                'name' => $data['name'],
                'description' => $data['description'],
                'primary_color' => $data['primary_color'] ?? null,
                'secondary_color' => $data['secondary_color'] ?? null,
            ]);

            $brand->guideline()->firstOrCreate([], [
                'typography' => $data['typography'] ?? null,
                'guidelines' => $data['guidelines'],
            ]);
        }
    }
}
