<?php
namespace Database\Seeders;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Plan::updateOrCreate(['slug' => 'basic-monthly'], [
            'name' => 'Basic Monthly',
            'price_cents' => 49900, // Rs 499.00
            'currency' => 'INR',
            'interval' => 'month',
            'is_active' => true,
        ]);

        Plan::updateOrCreate(['slug' => 'pro-monthly'], [
            'name' => 'Pro Monthly',
            'price_cents' => 99900,
            'currency' => 'INR',
            'interval' => 'month',
            'is_active' => true,
        ]);

        Plan::updateOrCreate(['slug' => 'pro-yearly'], [
            'name' => 'Pro Yearly',
            'price_cents' => 999900,
            'currency' => 'INR',
            'interval' => 'year',
            'is_active' => true,
        ]);

        User::updateOrCreate(['email' => 'demo@example.com'], [
            'name' => 'Demo User',
            'password' => 'password',
        ]);
    }
}
