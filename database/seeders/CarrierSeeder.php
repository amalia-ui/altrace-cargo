<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    public function run(): void
    {
        $carriers = [
            // SEA CARRIERS
            [
                'code' => 'MSK',
                'name' => 'Maersk Line',
                'mode' => 'SEA',
                'contact_email' => 'operations@maersk.com',
                'contact_phone' => '+45 33 63 33 63',
                'website' => 'https://www.maersk.com',
                'is_active' => true,
            ],
            [
                'code' => 'MSC',
                'name' => 'Mediterranean Shipping Company',
                'mode' => 'SEA',
                'contact_email' => 'cargo@msc.com',
                'contact_phone' => '+41 22 703 8888',
                'website' => 'https://www.msc.com',
                'is_active' => true,
            ],
            [
                'code' => 'CMA',
                'name' => 'CMA CGM Group',
                'mode' => 'SEA',
                'contact_email' => 'tracking@cma-cgm.com',
                'contact_phone' => '+33 4 88 91 90 00',
                'website' => 'https://www.cma-cgm.com',
                'is_active' => true,
            ],
            [
                'code' => 'COSCO',
                'name' => 'COSCO Shipping Lines',
                'mode' => 'SEA',
                'contact_email' => 'cs@coscoshipping.com',
                'contact_phone' => '+86 21 6596 6666',
                'website' => 'https://lines.coscoshipping.com',
                'is_active' => true,
            ],
            [
                'code' => 'ONE',
                'name' => 'Ocean Network Express',
                'mode' => 'SEA',
                'contact_email' => 'support@one-line.com',
                'contact_phone' => '+65 6890 1800',
                'website' => 'https://www.one-line.com',
                'is_active' => true,
            ],
            [
                'code' => 'SMDR',
                'name' => 'Samudera Indonesia',
                'mode' => 'SEA',
                'contact_email' => 'cargo@samudera.id',
                'contact_phone' => '+62 21 534 4342',
                'website' => 'https://samudera.id',
                'is_active' => true,
            ],

            // AIR CARRIERS
            [
                'code' => 'UAE-CARGO',
                'name' => 'Emirates SkyCargo',
                'mode' => 'AIR',
                'contact_email' => 'skycargo@emirates.com',
                'contact_phone' => '+971 600 566661',
                'website' => 'https://www.skycargo.com',
                'is_active' => true,
            ],
            [
                'code' => 'SIA-CARGO',
                'name' => 'Singapore Airlines Cargo',
                'mode' => 'AIR',
                'contact_email' => 'cargo_desk@singaporeair.com.sg',
                'contact_phone' => '+65 6542 5588',
                'website' => 'https://www.siacargo.com',
                'is_active' => true,
            ],
            [
                'code' => 'CPA-CARGO',
                'name' => 'Cathay Cargo',
                'mode' => 'AIR',
                'contact_email' => 'cargo@cathaypacific.com',
                'contact_phone' => '+852 2747 1888',
                'website' => 'https://www.cathaycargo.com',
                'is_active' => true,
            ],
            [
                'code' => 'CLX',
                'name' => 'Cargolux Airlines',
                'mode' => 'AIR',
                'contact_email' => 'dispatch@cargolux.com',
                'contact_phone' => '+352 4211 1',
                'website' => 'https://www.cargolux.com',
                'is_active' => true,
            ],
            [
                'code' => 'GIA-CARGO',
                'name' => 'Garuda Indonesia Cargo',
                'mode' => 'AIR',
                'contact_email' => 'cargo@garuda-indonesia.com',
                'contact_phone' => '+62 21 2351 9999',
                'website' => 'https://cargo.garuda-indonesia.com',
                'is_active' => true,
            ],

            // LAND CARRIERS
            [
                'code' => 'DHL-FRT',
                'name' => 'DHL Global Forwarding & Freight',
                'mode' => 'LAND',
                'contact_email' => 'freight@dhl.com',
                'contact_phone' => '+49 228 1820',
                'website' => 'https://www.dhl.com',
                'is_active' => true,
            ],
            [
                'code' => 'DB-SCHENK',
                'name' => 'DB Schenker Logistics',
                'mode' => 'LAND',
                'contact_email' => 'road.logistics@dbschenker.com',
                'contact_phone' => '+49 201 8781 0',
                'website' => 'https://www.dbschenker.com',
                'is_active' => true,
            ],
            [
                'code' => 'JNE-TRK',
                'name' => 'JNE Trucking (JTR)',
                'mode' => 'LAND',
                'contact_email' => 'customercare@jne.co.id',
                'contact_phone' => '+62 21 2927 8888',
                'website' => 'https://www.jne.co.id',
                'is_active' => true,
            ],
            [
                'code' => 'FDX-FRT',
                'name' => 'FedEx Freight Ground',
                'mode' => 'LAND',
                'contact_email' => 'freight@fedex.com',
                'contact_phone' => '+1 800 463 3339',
                'website' => 'https://www.fedex.com',
                'is_active' => true,
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::updateOrCreate(['code' => $carrier['code']], $carrier);
        }
    }
}
