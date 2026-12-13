<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user1 = User::firstOrCreate(
            ['email' => 'demo1@lostlink.test'],
            [
                'name' => 'Demo User 1',
                'password' => Hash::make('password'),
                'role' => UserRole::User,
                'is_active' => true,
            ]
        );

        $user2 = User::firstOrCreate(
            ['email' => 'demo2@lostlink.test'],
            [
                'name' => 'Demo User 2',
                'password' => Hash::make('password'),
                'role' => UserRole::User,
                'is_active' => true,
            ]
        );

        $user3 = User::firstOrCreate(
            ['email' => 'demo3@lostlink.test'],
            [
                'name' => 'Demo User 3',
                'password' => Hash::make('password'),
                'role' => UserRole::User,
                'is_active' => true,
            ]
        );

        $categories = [
            'Personal item' => Category::where('name', 'Personal item')->firstOrFail()->id,
            'Technology' => Category::where('name', 'Technology')->firstOrFail()->id,
            'Keys' => Category::where('name', 'Keys')->firstOrFail()->id,
            'Clothing' => Category::where('name', 'Clothing')->firstOrFail()->id,
            'Accessories' => Category::where('name', 'Accessories')->firstOrFail()->id,
            'Other' => Category::where('name', 'Other')->firstOrFail()->id,
        ];

        $items = [
            [
                'user' => $user1,
                'title' => 'Blue canvas backpack',
                'category_id' => $categories['Personal item'],
                'type' => ItemType::Lost,
                'description' => 'A blue canvas backpack with two water bottle pockets and a brass zipper.',
                'location' => 'Riverside station',
                'date_occurred' => Carbon::now()->subDays(2)->toDateString(),
            ],
            [
                'user' => $user1,
                'title' => 'Black leather wallet',
                'category_id' => $categories['Accessories'],
                'type' => ItemType::Found,
                'description' => 'Found a black trifold leather wallet containing some cards and receipts.',
                'location' => 'City library reading room',
                'date_occurred' => Carbon::now()->subDays(1)->toDateString(),
            ],
            [
                'user' => $user1,
                'title' => 'Wireless earbuds case',
                'category_id' => $categories['Technology'],
                'type' => ItemType::Lost,
                'description' => 'White charging case for wireless earbuds, small scratch on the front lid.',
                'location' => 'Central bus stand',
                'date_occurred' => Carbon::now()->subDays(4)->toDateString(),
            ],
            [
                'user' => $user2,
                'title' => 'Silver keyring with bike key',
                'category_id' => $categories['Keys'],
                'type' => ItemType::Found,
                'description' => 'A silver keyring holding a bicycle lock key and a blue bottle opener.',
                'location' => 'North park entrance',
                'date_occurred' => Carbon::now()->subDays(3)->toDateString(),
            ],
            [
                'user' => $user2,
                'title' => 'Green wool scarf',
                'category_id' => $categories['Clothing'],
                'type' => ItemType::Lost,
                'description' => 'Hand-knitted green wool scarf left on a wooden chair by the counter.',
                'location' => 'Riverside cafe',
                'date_occurred' => Carbon::now()->subDays(5)->toDateString(),
            ],
            [
                'user' => $user2,
                'title' => 'Titan quartz wrist watch',
                'category_id' => $categories['Accessories'],
                'type' => ItemType::Found,
                'description' => 'Silver metal strap watch found near the center seating area.',
                'location' => 'City mall food court',
                'date_occurred' => Carbon::now()->subDays(6)->toDateString(),
            ],
            [
                'user' => $user3,
                'title' => 'College ID card in leather pouch',
                'category_id' => $categories['Personal item'],
                'type' => ItemType::Lost,
                'description' => 'Student identity card in a brown faux-leather lanyard pouch.',
                'location' => 'College library second floor',
                'date_occurred' => Carbon::now()->subDays(7)->toDateString(),
            ],
            [
                'user' => $user3,
                'title' => 'Reading glasses in red case',
                'category_id' => $categories['Other'],
                'type' => ItemType::Found,
                'description' => 'Pair of black-frame reading glasses inside a red magnetic hard case.',
                'location' => 'Town hall garden bench',
                'date_occurred' => Carbon::now()->subDays(2)->toDateString(),
            ],
        ];

        foreach ($items as $item) {
            $user = $item['user'];
            $user->items()->updateOrCreate(
                ['title' => $item['title']],
                [
                    'category_id' => $item['category_id'],
                    'type' => $item['type'],
                    'description' => $item['description'],
                    'location' => $item['location'],
                    'lat' => null,
                    'lng' => null,
                    'date_occurred' => $item['date_occurred'],
                    'status' => ItemStatus::Active,
                ]
            );
        }
    }
}
