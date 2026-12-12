<?php

namespace Database\Seeders;

use App\Enums\RestaurantStaffRole;
use App\Enums\RestaurantStatus;
use App\Enums\UserRole;
use App\Models\DeliveryPartner;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\RestaurantHour;
use App\Models\RestaurantStaff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FoodFlowDemoSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@foodflow.test'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('password'),
                'role' => UserRole::PlatformAdmin,
                'status' => 'active',
                'phone' => '9000000001',
            ],
        );

        $customer = User::query()->updateOrCreate(
            ['email' => 'customer@foodflow.test'],
            [
                'name' => 'Meera Customer',
                'password' => Hash::make('password'),
                'role' => UserRole::Customer,
                'status' => 'active',
                'phone' => '9000000002',
            ],
        );

        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@foodflow.test'],
            [
                'name' => 'Spice Route Owner',
                'password' => Hash::make('password'),
                'role' => UserRole::RestaurantOwner,
                'status' => 'active',
                'phone' => '9000000003',
            ],
        );

        $ownerCoastal = User::query()->updateOrCreate(
            ['email' => 'coastal@foodflow.test'],
            [
                'name' => 'Coastal Bowl Owner',
                'password' => Hash::make('password'),
                'role' => UserRole::RestaurantOwner,
                'status' => 'active',
                'phone' => '9000000006',
            ],
        );

        $ownerGreen = User::query()->updateOrCreate(
            ['email' => 'green@foodflow.test'],
            [
                'name' => 'Green Fork Owner',
                'password' => Hash::make('password'),
                'role' => UserRole::RestaurantOwner,
                'status' => 'active',
                'phone' => '9000000007',
            ],
        );

        $staff = User::query()->updateOrCreate(
            ['email' => 'staff@foodflow.test'],
            [
                'name' => 'Kitchen Staff',
                'password' => Hash::make('password'),
                'role' => UserRole::RestaurantStaff,
                'status' => 'active',
                'phone' => '9000000004',
            ],
        );

        $riderUser = User::query()->updateOrCreate(
            ['email' => 'rider@foodflow.test'],
            [
                'name' => 'Ravi Rider',
                'password' => Hash::make('password'),
                'role' => UserRole::DeliveryPartner,
                'status' => 'active',
                'phone' => '9000000005',
            ],
        );

        DeliveryPartner::query()->updateOrCreate(
            ['user_id' => $riderUser->id],
            [
                'is_available' => true,
                'verification_status' => 'verified',
                'vehicle_details' => 'Bike · MH12AB1234',
            ],
        );

        $spice = $this->seedRestaurant(
            owner: $owner,
            slug: 'spice-route',
            name: 'Spice Route',
            description: 'North Indian favourites from the tandoor and kadhai.',
            phone: '9876543210',
            email: 'spice@foodflow.test',
            cuisine: 'North Indian',
            branches: [
                ['name' => 'Andheri West', 'address_line' => '12 Food Street', 'city' => 'Mumbai', 'postal_code' => '400053', 'phone' => '9876543211'],
                ['name' => 'Bandra', 'address_line' => '88 Linking Road', 'city' => 'Mumbai', 'postal_code' => '400050', 'phone' => '9876543212'],
                ['name' => 'Powai', 'address_line' => '4 Hiranandani Plaza', 'city' => 'Mumbai', 'postal_code' => '400076', 'phone' => '9876543213'],
            ],
            categories: [
                'Mains' => [
                    ['name' => 'Butter Chicken', 'description' => 'Creamy tomato gravy', 'price_paise' => 34900, 'is_veg' => false, 'prep_minutes' => 25],
                    ['name' => 'Paneer Tikka', 'description' => 'Tandoor grilled cottage cheese', 'price_paise' => 27900, 'is_veg' => true, 'prep_minutes' => 20],
                    ['name' => 'Dal Makhani', 'description' => 'Slow-cooked black lentils', 'price_paise' => 22900, 'is_veg' => true, 'prep_minutes' => 18],
                ],
                'Breads' => [
                    ['name' => 'Butter Naan', 'description' => 'Soft tandoor bread', 'price_paise' => 6900, 'is_veg' => true, 'prep_minutes' => 8],
                    ['name' => 'Garlic Naan', 'description' => 'Naan with roasted garlic', 'price_paise' => 7900, 'is_veg' => true, 'prep_minutes' => 8],
                ],
            ],
        );

        RestaurantStaff::query()->updateOrCreate(
            [
                'restaurant_id' => $spice->id,
                'user_id' => $staff->id,
            ],
            [
                'branch_id' => $spice->branches()->where('name', 'Andheri West')->value('id'),
                'role' => RestaurantStaffRole::Staff,
                'status' => 'active',
            ],
        );

        $this->seedRestaurant(
            owner: $ownerCoastal,
            slug: 'coastal-bowl',
            name: 'Coastal Bowl',
            description: 'Konkan and Malabar seafood bowls, thalis, and coastal thalis.',
            phone: '9876501111',
            email: 'hello@coastalbowl.test',
            cuisine: 'Coastal',
            branches: [
                ['name' => 'Colaba', 'address_line' => '21 Apollo Bunder', 'city' => 'Mumbai', 'postal_code' => '400001', 'phone' => '9876501112'],
                ['name' => 'Versova', 'address_line' => '9 Juhu Tara Road', 'city' => 'Mumbai', 'postal_code' => '400061', 'phone' => '9876501113'],
            ],
            categories: [
                'Seafood' => [
                    ['name' => 'Prawn Ghee Roast', 'description' => 'Mangalorean-style spicy prawns', 'price_paise' => 42900, 'is_veg' => false, 'prep_minutes' => 30],
                    ['name' => 'Fish Moilee', 'description' => 'Coconut curry with catch of the day', 'price_paise' => 38900, 'is_veg' => false, 'prep_minutes' => 28],
                ],
                'Bowls' => [
                    ['name' => 'Coconut Rice Bowl', 'description' => 'Fragrant rice, pickle, papad', 'price_paise' => 19900, 'is_veg' => true, 'prep_minutes' => 15],
                    ['name' => 'Crab Masala Bowl', 'description' => 'Spiced crab with red rice', 'price_paise' => 49900, 'is_veg' => false, 'prep_minutes' => 35],
                ],
            ],
        );

        $this->seedRestaurant(
            owner: $ownerGreen,
            slug: 'green-fork',
            name: 'Green Fork',
            description: 'Bright salads, wraps, and plant-forward plates for weekday lunches.',
            phone: '9876502221',
            email: 'eat@greenfork.test',
            cuisine: 'Healthy',
            branches: [
                ['name' => 'Lower Parel', 'address_line' => '15 Palladium Lane', 'city' => 'Mumbai', 'postal_code' => '400013', 'phone' => '9876502222'],
                ['name' => 'Worli', 'address_line' => '2 Sea Face Walk', 'city' => 'Mumbai', 'postal_code' => '400018', 'phone' => '9876502223'],
                ['name' => 'Goregaon East', 'address_line' => '70 Nesco Hub', 'city' => 'Mumbai', 'postal_code' => '400063', 'phone' => '9876502224'],
            ],
            categories: [
                'Salads' => [
                    ['name' => 'Quinoa Crunch', 'description' => 'Quinoa, chickpeas, lemon dressing', 'price_paise' => 25900, 'is_veg' => true, 'prep_minutes' => 12],
                    ['name' => 'Farm Greek', 'description' => 'Cucumber, olives, feta, oregano', 'price_paise' => 23900, 'is_veg' => true, 'prep_minutes' => 10],
                ],
                'Wraps' => [
                    ['name' => 'Hummus Wrap', 'description' => 'Roasted veggies and hummus', 'price_paise' => 21900, 'is_veg' => true, 'prep_minutes' => 12],
                    ['name' => 'Grilled Paneer Wrap', 'description' => 'Smoky paneer with mint yogurt', 'price_paise' => 24900, 'is_veg' => true, 'prep_minutes' => 14],
                ],
                'Drinks' => [
                    ['name' => 'Cold Pressed Orange', 'description' => 'Fresh citrus, no sugar added', 'price_paise' => 12900, 'is_veg' => true, 'prep_minutes' => 5],
                ],
            ],
        );

        $customer->addresses()->updateOrCreate(
            ['label' => 'Home'],
            [
                'recipient_name' => 'Meera',
                'phone' => '9000000002',
                'address_line' => '42 Palm Residency',
                'city' => 'Mumbai',
                'state' => 'MH',
                'postal_code' => '400001',
                'is_default' => true,
            ],
        );

        $this->command?->info('FoodFlow demo ready (password: password):');
        $this->command?->info('admin@ / customer@ / owner@ / coastal@ / green@ / staff@ / rider@foodflow.test');
        $this->command?->info('Restaurants: Spice Route (3 branches), Coastal Bowl (2), Green Fork (3)');
    }

    /**
     * @param  list<array{name: string, address_line: string, city: string, postal_code: string, phone: string}>  $branches
     * @param  array<string, list<array{name: string, description: string, price_paise: int, is_veg: bool, prep_minutes: int}>>  $categories
     */
    private function seedRestaurant(
        User $owner,
        string $slug,
        string $name,
        string $description,
        string $phone,
        string $email,
        string $cuisine,
        array $branches,
        array $categories,
    ): Restaurant {
        $restaurant = Restaurant::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'owner_id' => $owner->id,
                'name' => $name,
                'description' => $description,
                'phone' => $phone,
                'email' => $email,
                'cuisine' => $cuisine,
                'status' => RestaurantStatus::Approved,
                'accepts_cod' => true,
            ],
        );

        foreach ($branches as $branchData) {
            $branch = RestaurantBranch::query()->updateOrCreate(
                [
                    'restaurant_id' => $restaurant->id,
                    'name' => $branchData['name'],
                ],
                [
                    'address_line' => $branchData['address_line'],
                    'city' => $branchData['city'],
                    'state' => 'MH',
                    'postal_code' => $branchData['postal_code'],
                    'phone' => $branchData['phone'],
                    'is_active' => true,
                ],
            );

            for ($day = 0; $day <= 6; $day++) {
                RestaurantHour::query()->updateOrCreate(
                    ['branch_id' => $branch->id, 'weekday' => $day],
                    [
                        'opens_at' => '10:00:00',
                        'closes_at' => '22:00:00',
                        'is_closed' => false,
                    ],
                );
            }
        }

        $sort = 1;
        foreach ($categories as $categoryName => $items) {
            $category = MenuCategory::query()->updateOrCreate(
                [
                    'restaurant_id' => $restaurant->id,
                    'name' => $categoryName,
                ],
                [
                    'sort_order' => $sort++,
                    'is_active' => true,
                ],
            );

            foreach ($items as $item) {
                MenuItem::query()->updateOrCreate(
                    [
                        'restaurant_id' => $restaurant->id,
                        'name' => $item['name'],
                    ],
                    [
                        'category_id' => $category->id,
                        'description' => $item['description'],
                        'price_paise' => $item['price_paise'],
                        'is_veg' => $item['is_veg'],
                        'is_active' => true,
                        'prep_minutes' => $item['prep_minutes'],
                    ],
                );
            }
        }

        return $restaurant->fresh(['branches']);
    }
}
