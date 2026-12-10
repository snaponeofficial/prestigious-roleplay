<?php

namespace Database\Seeders;

use App\Models\DonationPackage;
use Illuminate\Database\Seeder;

class DonationPackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            $this->package('Bronze VIP', 'prestigious_vip', 500, ['1 Month Access', 'x1.25 Grinding Multiplier Bonus Rewards', 'Welcome GIF Banner (changeable anytime)', 'Discord Role']),
            $this->package('Gold VIP', 'prestigious_vip', 1500, ['1 Month Access', 'x1.75 Grinding Multiplier Bonus Rewards', 'Welcome GIF Banner (changeable anytime)', '5-Second Welcome Audio (changeable anytime)', 'Discord Role']),
            $this->package('Platinum VIP', 'prestigious_vip', 2500, ['1 Month Access', 'Priority Queue', 'Ped VIP', 'x2.25 Grinding Multiplier Rewards', 'x2.25 Grinding Multiplier EXP', 'Welcome GIF Banner', '5-Second Welcome Audio', 'Deathcam GIF Banner', 'Deathcam Audio', '1 Modded Car from the Car Dealer', 'Discord Role']),

            $this->package('Hair — City Script (Single Gender)', 'custom_clothing_cosmetics', 700, ['Additional variants: ₱150 each']),
            $this->package('Hair — City Script (Couple)', 'custom_clothing_cosmetics', 1200, ['Additional variants: ₱150 each']),
            $this->package('Hair — Own Script (Single Gender)', 'custom_clothing_cosmetics', 1000, ['Additional variants: ₱150 each']),
            $this->package('Hair — Own Script (Couple)', 'custom_clothing_cosmetics', 1700, ['Additional variants: ₱150 each']),
            $this->package('Jacket / Shirt — City Script (Single Gender)', 'custom_clothing_cosmetics', 600, ['Additional variants: ₱150 each']),
            $this->package('Jacket / Shirt — City Script (Couple)', 'custom_clothing_cosmetics', 1000, ['Additional variants: ₱150 each']),
            $this->package('Jacket / Shirt — Own Script (Single Gender)', 'custom_clothing_cosmetics', 800, ['Additional variants: ₱150 each']),
            $this->package('Jacket / Shirt — Own Script (Couple)', 'custom_clothing_cosmetics', 1300, ['Additional variants: ₱150 each']),
            $this->package('Pants — City Script (Single Gender)', 'custom_clothing_cosmetics', 500, ['5 Variants Included', 'Additional variants: ₱100 each']),
            $this->package('Pants — City Script (Couple)', 'custom_clothing_cosmetics', 900, ['5 Variants Included', 'Additional variants: ₱100 each']),
            $this->package('Pants — Own Script (Single Gender)', 'custom_clothing_cosmetics', 700, ['5 Variants Included', 'Additional variants: ₱100 each']),
            $this->package('Pants — Own Script (Couple)', 'custom_clothing_cosmetics', 1100, ['5 Variants Included', 'Additional variants: ₱100 each']),
            $this->package('Shoes — City / Own Script (Single Gender)', 'custom_clothing_cosmetics', 500, ['Additional variants: ₱75 each']),
            $this->package('Shoes — City / Own Script (Couple)', 'custom_clothing_cosmetics', 800, ['Additional variants: ₱75 each']),
            $this->package('Accessories (Single Gender)', 'custom_clothing_cosmetics', 400, ['Chain, Bag, Vest, Hat, Mask, Decals, Earrings or Glasses', 'Additional variants: ₱75 each']),
            $this->package('Accessories (Couple)', 'custom_clothing_cosmetics', 700, ['Chain, Bag, Vest, Hat, Mask, Decals, Earrings or Glasses', 'Additional variants: ₱75 each']),
            $this->package('Custom Tattoo', 'custom_clothing_cosmetics', 800, ['One body part per package']),
            $this->package('Chest Hair (Single Gender)', 'custom_clothing_cosmetics', 1500, ['Limited slots']),
            $this->package('Chest Hair (Couple)', 'custom_clothing_cosmetics', 2500, ['Limited slots']),
            $this->package('Custom Makeup', 'custom_clothing_cosmetics', 1200, ['Both genders', 'Limited slots']),

            $this->package('Mechanic Business', 'mechanic_business', 10000, ['Business Ownership', 'Mechanic Tablet System', 'Crafting, Invoice and Paycheck Systems', 'Standard Business Template', 'Dedicated Business Garage', 'Custom Mechanic Uniform', 'Starting Items and Supplies', 'Designated Safe Zone', 'Exclusive Business Owner Discord Role', 'Monthly maintenance: ₱2,000']),

            $this->package('Illegal Product 1 — Premium', 'illegal_product_businesses', 12000, ['Limited to 3 Slots', 'Custom Product Name', 'Paycheck and Crafting Systems', 'Dedicated Crafting Table', 'Exclusive Business Owner Discord Role', 'Full Health, Armor and Stamina', 'Increased Movement Speed', 'Stress Removal and Anti-Bleeding', '2.0-Second Progress / Animation', 'Monthly maintenance: ₱2,500'], null, 3),
            $this->package('Illegal Product 2 — Standard', 'illegal_product_businesses', 9000, ['Limited to 3 Slots', 'Custom Product Name', 'Paycheck and Crafting Systems', 'Dedicated Crafting Table', 'Exclusive Business Owner Discord Role', 'Full Health and Armor', 'Anti-Bleeding', '3.5-Second Progress / Animation', 'Monthly maintenance: ₱2,000'], null, 3),

            $this->package('Tattoo Shop Business', 'other_businesses', 6000, ['Business Ownership', 'Paycheck, Invoice and Crafting Systems', 'Starting Items and Supplies', 'Standard Business Template', 'Dedicated Business Garage', 'Designated Safe Zone', 'Exclusive Business Owner Discord Role', 'Monthly maintenance: ₱1,500']),
            $this->package('Food Business — Any Type', 'other_businesses', 4000, ['Restaurant, Café, Fast-Food, Bakery, Bar or Approved Concept', 'Custom Business Name', 'Paycheck, Invoice and Crafting Systems', 'Starting Items and Supplies', 'Standard Business Template', 'Business Uniform', 'Dedicated Business Garage', 'Designated Safe Zone', 'Exclusive Business Owner Discord Role', 'Monthly maintenance: ₱1,000']),

            $this->package('Exclusive Mansion — Custom YMAP or MLO', 'exclusive_mansion', 5000, ['Personal Stash, Garage and Wardrobe', '1 VIP Vehicle with Custom Plate', 'Private Property Access', 'Mansion Owner Discord Role', 'Monthly maintenance: ₱1,500']),

            $this->package('1/1 Animated Vehicle', 'exclusive_vehicles', 3500, ['Non-transferable', 'Dedicated Vehicle Script', 'Custom Animation', 'Custom Plate Number', 'Free Full Cosmetic Upgrade', 'Exclusive Discord Role']),
            $this->package('1/1 Exclusive Vehicle', 'exclusive_vehicles', 2000, ['Non-transferable', 'Dedicated Vehicle Script', 'Custom Plate Number', 'Free Full Cosmetic Upgrade', 'Exclusive Discord Role']),
            $this->package('5/5 Exclusive Vehicle', 'exclusive_vehicles', 6500, ['5 Vehicle Ownership Slots', 'Additional slot: ₱1,500 each', 'Dedicated Vehicle Script', 'Custom Plate for Each Vehicle', 'Free Full Cosmetic Upgrade', 'Exclusive Discord Role']),
            $this->package('10/10 Exclusive Vehicle', 'exclusive_vehicles', 10000, ['10 Vehicle Ownership Slots', 'Additional slot: ₱1,200 each', 'Dedicated Vehicle Script', 'Custom Plate for Each Vehicle', 'Free Full Cosmetic Upgrade', 'Exclusive Discord Role']),
        ];

        foreach ($packages as $sortOrder => $package) {
            DonationPackage::query()->updateOrCreate(
                ['slug' => str($package['name'])->slug()->toString()],
                [...$package, 'sort_order' => $sortOrder, 'status' => 'active'],
            );
        }
    }

    /**
     * @param  array<int, string>  $benefits
     * @return array<string, mixed>
     */
    private function package(string $name, string $category, int $price, array $benefits, ?string $terms = null, ?int $slotLimit = null): array
    {
        $customTerms = 'All requests are subject to management approval, availability, city rules, and optimization standards. Contact management through the donator Discord before proceeding.';
        $businessTerms = 'Monthly maintenance is required. A 3-day grace period applies to overdue maintenance, after which the business or property may be suspended. Ownership transfers, locations, custom assets, and modifications require management approval.';

        return [
            'name' => $name,
            'category' => $category,
            'description' => match ($category) {
                'prestigious_vip' => 'Monthly VIP membership. Join the donator Discord for activation and approval.',
                'custom_clothing_cosmetics' => 'Custom asset package. Join the donator Discord to confirm variants, availability, and asset requirements.',
                'exclusive_vehicles' => 'Exclusive vehicle acquisition. Join the donator Discord to confirm availability and specifications.',
                'exclusive_mansion' => 'One-time property acquisition with recurring maintenance. Join the donator Discord to discuss the approved location and assets.',
                default => 'One-time business acquisition with recurring maintenance. Join the donator Discord for availability and approval.',
            },
            'price_cents' => $price * 100,
            'currency' => 'PHP',
            'included_benefits' => $benefits,
            'terms' => $terms ?? (str_contains($category, 'business') || $category === 'exclusive_mansion' ? $businessTerms : $customTerms),
            'slot_limit' => $slotLimit,
        ];
    }
}
