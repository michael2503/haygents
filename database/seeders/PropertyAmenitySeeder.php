<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use App\Models\PropertyAmenity;
use Illuminate\Database\Seeder;

class PropertyAmenitySeeder extends Seeder
{
    public function run(): void
    {
        PlatformSetting::updateOrCreate(
            ['key' => 'property_platform_fee_percentage'],
            [
                'value' => '5.00',
                'description' => 'Platform and verification fee percentage added on top of property asking price.',
            ]
        );

        $catalog = [
            'feature' => [
                ['slug' => 'feat-swimming-pool', 'name' => 'Swimming Pool'],
                ['slug' => 'feat-garden', 'name' => 'Garden'],
                ['slug' => 'feat-generator-house', 'name' => 'Generator House'],
                ['slug' => 'feat-boys-quarters', 'name' => 'Boys Quarters (BQ)'],
                ['slug' => 'feat-gym-room', 'name' => 'Gym / Fitness Room'],
                ['slug' => 'feat-home-office', 'name' => 'Home Office / Study'],
                ['slug' => 'feat-cinema-room', 'name' => 'Cinema Room'],
                ['slug' => 'feat-elevator', 'name' => 'Elevator'],
                ['slug' => 'feat-laundry-room', 'name' => 'Laundry Room'],
                ['slug' => 'feat-walk-in-closet', 'name' => 'Walk-in Closet'],
                ['slug' => 'feat-smart-home', 'name' => 'Smart Home Automation'],
                ['slug' => 'feat-jacuzzi', 'name' => 'Jacuzzi'],
            ],
            'interior' => [
                ['slug' => 'int-fitted-kitchen', 'name' => 'Fitted Kitchen'],
                ['slug' => 'int-ensuite-bedroom', 'name' => 'En-suite Bedrooms'],
                ['slug' => 'int-guest-toilet', 'name' => 'Guest Toilet'],
                ['slug' => 'int-pop-ceiling', 'name' => 'POP Ceiling'],
                ['slug' => 'int-walk-in-shower', 'name' => 'Walk-in Shower'],
                ['slug' => 'int-built-in-wardrobes', 'name' => 'Built-in Wardrobes'],
                ['slug' => 'int-marble-tiled-floor', 'name' => 'Marble / Porcelain Floor'],
                ['slug' => 'int-kitchen-pantry', 'name' => 'Kitchen Pantry / Store'],
                ['slug' => 'int-chandeliers', 'name' => 'Chandeliers & Recessed Lighting'],
                ['slug' => 'int-ac-units', 'name' => 'Air Conditioning Installed'],
            ],
            'power_water' => [
                ['slug' => 'pw-24-hours-power', 'name' => '24 Hours Power'],
                ['slug' => 'pw-borehole', 'name' => 'Borehole'],
                ['slug' => 'pw-solar-backup', 'name' => 'Solar Backup'],
                ['slug' => 'pw-inverter-system', 'name' => 'Inverter System'],
                ['slug' => 'pw-dedicated-transformer', 'name' => 'Dedicated Transformer'],
                ['slug' => 'pw-prepaid-meter', 'name' => 'Prepaid Meter'],
                ['slug' => 'pw-water-treatment', 'name' => 'Water Treatment Plant'],
                ['slug' => 'pw-standby-generator', 'name' => 'Standby Generator Included'],
                ['slug' => 'pw-public-water', 'name' => 'Public Water Supply'],
            ],
            'security' => [
                ['slug' => 'sec-cctv', 'name' => 'CCTV Cameras'],
                ['slug' => 'sec-perimeter-fencing', 'name' => 'Perimeter Fencing'],
                ['slug' => 'sec-electric-fence', 'name' => 'Electric Fence'],
                ['slug' => 'sec-gated-estate', 'name' => 'Gated Estate Security'],
                ['slug' => 'sec-24-7-guards', 'name' => '24/7 Security Guards'],
                ['slug' => 'sec-access-control', 'name' => 'Intercom & Access Control'],
                ['slug' => 'sec-armored-doors', 'name' => 'Armored Security Doors'],
                ['slug' => 'sec-street-lighting', 'name' => 'Estate Street Lighting'],
            ],
            'outdoor' => [
                ['slug' => 'out-garden', 'name' => 'Garden & Lawn'],
                ['slug' => 'out-balcony', 'name' => 'Balcony'],
                ['slug' => 'out-swimming-pool', 'name' => 'Swimming Pool Deck'],
                ['slug' => 'out-rooftop-terrace', 'name' => 'Rooftop Terrace'],
                ['slug' => 'out-stamped-compound', 'name' => 'Stamped Concrete Compound'],
                ['slug' => 'out-car-port', 'name' => 'Car Port'],
                ['slug' => 'out-paved-driveway', 'name' => 'Paved Driveway'],
                ['slug' => 'out-courtyard', 'name' => 'Courtyard'],
                ['slug' => 'out-gazebo', 'name' => 'Gazebo / Outdoor Lounge'],
                ['slug' => 'out-kids-play-area', 'name' => 'Kids Play Area'],
            ],
        ];

        foreach ($catalog as $group => $items) {
            foreach ($items as $index => $item) {
                PropertyAmenity::updateOrCreate(
                    ['slug' => $item['slug']],
                    [
                        'group' => $group,
                        'name' => $item['name'],
                        'sort_order' => $index + 1,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
