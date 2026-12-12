<?php

namespace App\Services;

use App\Enums\RestaurantStatus;
use App\Enums\UserRole;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\RestaurantHour;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class RestaurantService
{
    public function __construct(
        private readonly AdminAuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function apply(User $owner, array $data): Restaurant
    {
        $slug = $this->uniqueSlug($data['name'] ?? $data['slug'] ?? 'restaurant');

        return Restaurant::query()->create([
            'owner_id' => $owner->id,
            'name' => $data['name'],
            'slug' => $data['slug'] ?? $slug,
            'description' => $data['description'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'cuisine' => $data['cuisine'] ?? null,
            'status' => RestaurantStatus::Pending,
            'accepts_cod' => $data['accepts_cod'] ?? true,
        ]);
    }

    public function approve(Restaurant $restaurant, User $admin): Restaurant
    {
        $this->assertPlatformAdmin($admin);

        $restaurant->update([
            'status' => RestaurantStatus::Approved,
            'rejection_reason' => null,
        ]);

        $this->auditLogger->log($admin, 'restaurant.approved', $restaurant);

        return $restaurant->fresh();
    }

    public function reject(Restaurant $restaurant, User $admin, string $reason): Restaurant
    {
        $this->assertPlatformAdmin($admin);

        $restaurant->update([
            'status' => RestaurantStatus::Rejected,
            'rejection_reason' => $reason,
        ]);

        $this->auditLogger->log($admin, 'restaurant.rejected', $restaurant, ['reason' => $reason]);

        return $restaurant->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBranch(Restaurant $restaurant, array $data): RestaurantBranch
    {
        return $restaurant->branches()->create([
            'name' => $data['name'],
            'address_line' => $data['address_line'],
            'city' => $data['city'],
            'state' => $data['state'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBranch(RestaurantBranch $branch, array $data): RestaurantBranch
    {
        $branch->update(array_intersect_key($data, array_flip([
            'name',
            'address_line',
            'city',
            'state',
            'postal_code',
            'latitude',
            'longitude',
            'phone',
            'is_active',
        ])));

        return $branch->fresh();
    }

    /**
     * @param  list<array{weekday: int, opens_at?: string|null, closes_at?: string|null, is_closed?: bool}>  $hours
     */
    public function syncHours(RestaurantBranch $branch, array $hours): void
    {
        DB::transaction(function () use ($branch, $hours): void {
            RestaurantHour::query()->where('branch_id', $branch->id)->delete();

            foreach ($hours as $row) {
                RestaurantHour::query()->create([
                    'branch_id' => $branch->id,
                    'weekday' => $row['weekday'],
                    'opens_at' => $row['opens_at'] ?? null,
                    'closes_at' => $row['closes_at'] ?? null,
                    'is_closed' => $row['is_closed'] ?? false,
                ]);
            }
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 1;

        while (Restaurant::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function assertPlatformAdmin(User $admin): void
    {
        if ($admin->role !== UserRole::PlatformAdmin) {
            throw new InvalidArgumentException('Only platform administrators can perform this action.');
        }
    }
}
