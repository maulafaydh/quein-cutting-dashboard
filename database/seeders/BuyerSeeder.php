<?php

namespace Database\Seeders;

use App\Models\Buyer;
use Illuminate\Database\Seeder;

class BuyerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $buyers = [
            'ADIDAS',
            'LACOSTE',
            'LULULEMON',
            'BUCKMASON',
            'UNIQLO',
            'TENTREE',
            'ARMADA',
            'ATOMIC',
            'LEGEND',
            'FABLETICS',
            'SSTS',
            'DONGLONG',
            'COLUMBIA',
            'RALPH LAURENT',
            'EMBA',
            'TRIPLE',
            'HARMET',
            'KKS',
            'CBS',
            'AMRA',
            'MEGA PERINTINS',
            'FOREX',
            'KATHMANDU',
            'DAKINE',
            'SPYDER',
            'BURTON',
            'THE NAME',
            'GERINDRA',
            'UNDER ARMOR',
            'SODEXO',
            'TOMMY BAHAMA',
            'NAPAPIJRI',
            'MACKAGE',
            'NEW BALANCE',
            'FOOT JOY',
            'OAKLEY',
            'E-STYLE',
            'ADIDAS MAKE TO FORECAST',
            'ADIDAS TRANSFER ORDER',
            'ADIDAS INTERNASIONAL',
            'THE NORTH FACE',
            'SHINSUNG TONGSANG',
            'OPACO SRL',
            'AGENCIA C WAI YUEN',
            'ECLAT',
            'J. LINDEBERG',
            'ADIDAS SIXTY',
            'VICTORY APPAREL',
            'PT. PRIMA SEJATI SEJAHTERA',
            'APPAREL PRIMA SENTOSA',
            'SPECS',
            'ADIDAS MCAF',
            'PT. PANCAPRIMA',
        ];

        foreach ($buyers as $index => $name) {
            Buyer::updateOrCreate(
                ['name' => $name],
                [
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
