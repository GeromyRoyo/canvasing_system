<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    /**
     * Hand-picked sample stores kept for the demo canvass and the item page.
     *
     * @var array<int, array<string, string|float>>
     */
    private const FEATURED_STORES = [
        ['name' => 'Villasis Office & School Supply', 'address' => 'Rizal Street, Poblacion', 'city' => 'Villasis', 'latitude' => 15.89550, 'longitude' => 120.59350, 'contact_number' => '075 555 1201'],
        ['name' => 'Villasis Market Trading', 'address' => 'Market Site, Poblacion Sur', 'city' => 'Villasis', 'latitude' => 15.88300, 'longitude' => 120.58500, 'contact_number' => '075 555 1202'],
        ['name' => 'Northern Luzon Paper Products', 'address' => 'MacArthur Highway, Poblacion', 'city' => 'Villasis', 'latitude' => 15.90800, 'longitude' => 120.60000, 'contact_number' => '075 555 1203'],
        ['name' => 'Rosales Commercial Center', 'address' => 'Quezon Boulevard, Poblacion', 'city' => 'Rosales', 'latitude' => 15.86670, 'longitude' => 120.63330, 'contact_number' => '075 555 1204'],
        ['name' => 'Urdaneta Office Warehouse', 'address' => 'MacArthur Highway, Poblacion', 'city' => 'Urdaneta City', 'latitude' => 15.97500, 'longitude' => 120.57000, 'contact_number' => '075 555 1205'],
        ['name' => 'Urdaneta School Depot', 'address' => 'Rizal Street, Poblacion', 'city' => 'Urdaneta City', 'latitude' => 15.96800, 'longitude' => 120.59000, 'contact_number' => '075 555 1206'],
        ['name' => 'Binalonan Builders & Hardware', 'address' => 'Poblacion', 'city' => 'Binalonan', 'latitude' => 16.05000, 'longitude' => 120.59170, 'contact_number' => '075 555 1207'],
        ['name' => 'Asingan Bookstore & Supplies', 'address' => 'Poblacion', 'city' => 'Asingan', 'latitude' => 16.00220, 'longitude' => 120.66940, 'contact_number' => '075 555 1208'],
        ['name' => 'Tayug General Merchandise', 'address' => 'Poblacion', 'city' => 'Tayug', 'latitude' => 16.02690, 'longitude' => 120.74470, 'contact_number' => '075 555 1209'],
        ['name' => 'Malasiqui Paper & Print', 'address' => 'Poblacion', 'city' => 'Malasiqui', 'latitude' => 15.91670, 'longitude' => 120.41670, 'contact_number' => '075 555 1210'],
    ];

    /**
     * All 4 cities and 44 municipalities of Pangasinan with an approximate
     * town-center coordinate. Stores are generated around each LGU center.
     *
     * @var array<int, array{name: string, latitude: float, longitude: float}>
     */
    private const PANGASINAN_LGUS = [
        ['name' => 'Alaminos City', 'latitude' => 16.1561, 'longitude' => 119.9808],
        ['name' => 'Dagupan City', 'latitude' => 16.0433, 'longitude' => 120.3333],
        ['name' => 'San Carlos City', 'latitude' => 15.9280, 'longitude' => 120.3480],
        ['name' => 'Urdaneta City', 'latitude' => 15.9761, 'longitude' => 120.5711],
        ['name' => 'Agno', 'latitude' => 16.1156, 'longitude' => 119.8019],
        ['name' => 'Aguilar', 'latitude' => 15.8889, 'longitude' => 120.2381],
        ['name' => 'Alcala', 'latitude' => 15.8467, 'longitude' => 120.5219],
        ['name' => 'Anda', 'latitude' => 16.2894, 'longitude' => 119.9533],
        ['name' => 'Asingan', 'latitude' => 16.0022, 'longitude' => 120.6694],
        ['name' => 'Balungao', 'latitude' => 15.8986, 'longitude' => 120.6844],
        ['name' => 'Bani', 'latitude' => 16.1869, 'longitude' => 119.8611],
        ['name' => 'Basista', 'latitude' => 15.8528, 'longitude' => 120.3975],
        ['name' => 'Bautista', 'latitude' => 15.8119, 'longitude' => 120.4725],
        ['name' => 'Bayambang', 'latitude' => 15.8128, 'longitude' => 120.4556],
        ['name' => 'Binalonan', 'latitude' => 16.0500, 'longitude' => 120.5917],
        ['name' => 'Binmaley', 'latitude' => 16.0325, 'longitude' => 120.2700],
        ['name' => 'Bolinao', 'latitude' => 16.3883, 'longitude' => 119.8911],
        ['name' => 'Bugallon', 'latitude' => 15.9169, 'longitude' => 120.1833],
        ['name' => 'Burgos', 'latitude' => 16.0719, 'longitude' => 119.8692],
        ['name' => 'Calasiao', 'latitude' => 16.0111, 'longitude' => 120.3614],
        ['name' => 'Dasol', 'latitude' => 15.9897, 'longitude' => 119.8806],
        ['name' => 'Infanta', 'latitude' => 15.8222, 'longitude' => 119.9083],
        ['name' => 'Labrador', 'latitude' => 16.0258, 'longitude' => 120.1369],
        ['name' => 'Laoac', 'latitude' => 16.0333, 'longitude' => 120.5500],
        ['name' => 'Lingayen', 'latitude' => 16.0217, 'longitude' => 120.2319],
        ['name' => 'Mabini', 'latitude' => 16.0711, 'longitude' => 119.9389],
        ['name' => 'Malasiqui', 'latitude' => 15.9167, 'longitude' => 120.4167],
        ['name' => 'Manaoag', 'latitude' => 16.0439, 'longitude' => 120.4867],
        ['name' => 'Mangaldan', 'latitude' => 16.0700, 'longitude' => 120.4025],
        ['name' => 'Mangatarem', 'latitude' => 15.7894, 'longitude' => 120.2958],
        ['name' => 'Mapandan', 'latitude' => 16.0256, 'longitude' => 120.4531],
        ['name' => 'Natividad', 'latitude' => 16.0436, 'longitude' => 120.7497],
        ['name' => 'Pozorrubio', 'latitude' => 16.1100, 'longitude' => 120.5450],
        ['name' => 'Rosales', 'latitude' => 15.8667, 'longitude' => 120.6333],
        ['name' => 'San Fabian', 'latitude' => 16.1156, 'longitude' => 120.4022],
        ['name' => 'San Jacinto', 'latitude' => 16.0728, 'longitude' => 120.4389],
        ['name' => 'San Manuel', 'latitude' => 16.0644, 'longitude' => 120.6672],
        ['name' => 'San Nicolas', 'latitude' => 16.0719, 'longitude' => 120.5950],
        ['name' => 'San Quintin', 'latitude' => 15.9844, 'longitude' => 120.8139],
        ['name' => 'Santa Barbara', 'latitude' => 15.9953, 'longitude' => 120.4019],
        ['name' => 'Santa Maria', 'latitude' => 15.9806, 'longitude' => 120.6983],
        ['name' => 'Santo Tomas', 'latitude' => 15.9333, 'longitude' => 120.5667],
        ['name' => 'Sison', 'latitude' => 16.1717, 'longitude' => 120.5142],
        ['name' => 'Sual', 'latitude' => 16.0750, 'longitude' => 120.0972],
        ['name' => 'Tayug', 'latitude' => 16.0269, 'longitude' => 120.7447],
        ['name' => 'Umingan', 'latitude' => 15.9308, 'longitude' => 120.8469],
        ['name' => 'Urbiztondo', 'latitude' => 15.9719, 'longitude' => 120.4761],
        ['name' => 'Villasis', 'latitude' => 15.9017, 'longitude' => 120.5883],
    ];

    /**
     * Store types generated for every city/municipality.
     *
     * @var array<int, string>
     */
    private const STORE_SUFFIXES = [
        'Office Supplies',
        'Trading Center',
        'Builders Supply',
        'Stationery Shop',
        'Commercial Plaza',
        'General Store',
        'Printing Services',
        'School Supplies',
        'Marketing Cooperative',
        'Enterprises',
    ];

    /**
     * Branch labels combined with every store type. The first entry has no
     * label so the original "{LGU} {type}" names are reused on reseeding.
     *
     * @var array<int, string>
     */
    private const STORE_BRANCHES = [
        '',
        'Poblacion',
        'Public Market',
        'MacArthur Highway',
        'Rizal Street',
        'Quezon Avenue',
        'National Highway',
    ];

    /**
     * Street/barangay addresses cycled across the generated stores.
     *
     * @var array<int, string>
     */
    private const ADDRESSES = [
        'Poblacion',
        'Rizal Street, Poblacion',
        'MacArthur Highway',
        'Public Market, Poblacion',
        'Quezon Avenue',
        'National Highway',
        'Bonifacio Street, Poblacion',
        'Mabini Street',
        'Rizal Avenue',
        'Poblacion East',
    ];

    public function run(): void
    {
        foreach (self::FEATURED_STORES as $store) {
            Store::updateOrCreate(
                ['name' => $store['name']],
                $store + ['is_active' => true, 'is_featured' => true],
            );
        }

        $now = now()->toDateTimeString();
        $rows = [];

        // 48 LGUs x 10 store types x 7 branches = 3,360 demo stores.
        // Every generated store is a featured partner store.
        foreach (self::PANGASINAN_LGUS as $lguIndex => $lgu) {
            $series = 0;

            foreach (self::STORE_SUFFIXES as $suffix) {
                foreach (self::STORE_BRANCHES as $branch) {
                    [$latOffset, $lngOffset] = $this->offsetFor($series);

                    $branched = $branch === '' ? $suffix : $suffix.' ('.$branch.')';

                    $rows[] = [
                        'name' => $lgu['name'].' '.$branched,
                        'address' => self::ADDRESSES[$series % count(self::ADDRESSES)],
                        'city' => $lgu['name'],
                        'latitude' => round($lgu['latitude'] + $latOffset, 6),
                        'longitude' => round($lgu['longitude'] + $lngOffset, 6),
                        'contact_number' => sprintf(
                            '075 %03d %04d',
                            500 + (($lguIndex * 7 + $series) % 400),
                            1000 + (($lguIndex * 70 + $series * 17) % 9000),
                        ),
                        'is_active' => true,
                        'is_featured' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $series++;
                }
            }
        }

        // Only insert names that do not exist yet, so reseeding keeps the
        // existing store IDs (and the prices and canvasses that reference them).
        $existing = Store::query()
            ->whereIn('city', array_column(self::PANGASINAN_LGUS, 'name'))
            ->pluck('name')
            ->flip();

        $newRows = array_values(array_filter(
            $rows,
            fn (array $row) => ! isset($existing[$row['name']]),
        ));

        foreach (array_chunk($newRows, 500) as $chunk) {
            Store::insert($chunk);
        }

        // Existing rows were inserted before the featured flag existed, so
        // promote them now. Every generated Pangasinan store is featured.
        $featuredNames = array_column($rows, 'name');

        foreach (array_chunk($featuredNames, 500) as $chunk) {
            Store::query()
                ->whereIn('name', $chunk)
                ->update(['is_featured' => true]);
        }

        // Retire the earlier Cebu/Mandaue demo stores so the sample catalog
        // reads as Pangasinan. Existing canvasses keep their store references.
        Store::query()
            ->whereIn('city', ['Cebu City', 'Mandaue City'])
            ->update(['is_active' => false]);
    }

    /**
     * Spread stores around their town center using a deterministic spiral so
     * every generated store gets a slightly different coordinate.
     *
     * @return array{0: float, 1: float}
     */
    private function offsetFor(int $index): array
    {
        if ($index === 0) {
            return [0.0, 0.0];
        }

        $radius = 0.0018 + ($index % 12) * 0.0009;
        $angle = $index * 2.399963229728653; // golden angle in radians

        return [
            round($radius * cos($angle), 6),
            round($radius * sin($angle), 6),
        ];
    }
}
