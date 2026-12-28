<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The shop catalog and its storefront content: products, categories, product
 * and category images, home-page banners, the offer landing page and coupons.
 *
 * Deliberately production-safe: it creates NO user accounts, NO orders, NO
 * payments and NO courier shipments, so it can run with APP_MODE=production
 * without inventing money or staff logins. Every sub-seeder bails out when the
 * table already holds rows, so an existing catalog is never overwritten.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Shop name and the hero copy that belongs to the catalog's look. Only
        // fills blanks: anything the owner typed in Admin → Settings wins.
        // The demo hotline number is deliberately NOT restored — a fake phone
        // number in a live shop would mislead customers.
        foreach ([
            'business.name' => 'খাঁটি মহল',
            'business.site_name' => 'খাঁটি মহল | KHATI MAHAL',
            'business.tagline' => 'Fresh, trusted products delivered across Bangladesh',
            'business.address' => 'Dhaka, Bangladesh',
            'storefront.hero_title' => 'Pure food, honestly sourced',
            'storefront.hero_subtitle' => 'Oils, honey, ghee, rice and spices from trusted farms — delivered to your door.',
        ] as $key => $value) {
            if (blank(settings()->get($key))) {
                settings()->set($key, $value);
            }
        }

        $this->call(Demo\DemoCatalogSeeder::class);
        $this->call(Demo\DemoMarketingSeeder::class);
        $this->call(Demo\DemoBannerSeeder::class);
    }
}
