<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Super Admin
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@crm.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        // Create Sales Manager
        $manager = User::create([
            'name' => 'Sales Manager',
            'email' => 'manager@crm.com',
            'password' => Hash::make('password'),
            'role' => 'sales_manager',
            'is_active' => true,
        ]);

        // Create Sales Representatives
        $rep1 = User::create([
            'name' => 'John Doe',
            'email' => 'john@crm.com',
            'password' => Hash::make('password'),
            'role' => 'sales_representative',
            'manager_id' => $manager->id,
            'is_active' => true,
        ]);

        $rep2 = User::create([
            'name' => 'Jane Smith',
            'email' => 'jane@crm.com',
            'password' => Hash::make('password'),
            'role' => 'sales_representative',
            'manager_id' => $manager->id,
            'is_active' => true,
        ]);

        // Create Viewer
        User::create([
            'name' => 'Viewer User',
            'email' => 'viewer@crm.com',
            'password' => Hash::make('password'),
            'role' => 'viewer',
            'is_active' => true,
        ]);

        // Create sample leads
        $sources = ['website', 'referral', 'cold_call', 'social_media', 'email_campaign'];
        $stages = ['new', 'contacted', 'qualified', 'proposal', 'negotiation', 'closed_won', 'closed_lost'];

        for ($i = 1; $i <= 50; $i++) {
            Lead::create([
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
                'company' => fake()->company(),
                'email' => fake()->email(),
                'phone' => fake()->phoneNumber(),
                'source' => fake()->randomElement($sources),
                'stage' => fake()->randomElement($stages),
                'value' => fake()->randomFloat(2, 1000, 100000),
                'probability' => fake()->numberBetween(0, 100),
                'notes' => fake()->sentence(),
                'assigned_to' => fake()->randomElement([$rep1->id, $rep2->id]),
                'created_by' => fake()->randomElement([$superAdmin->id, $manager->id]),
                'contacted_at' => fake()->optional()->dateTimeBetween('-30 days', 'now'),
                'qualified_at' => fake()->optional()->dateTimeBetween('-20 days', 'now'),
                'proposal_sent_at' => fake()->optional()->dateTimeBetween('-10 days', 'now'),
                'closed_at' => fake()->optional()->dateTimeBetween('-5 days', 'now'),
            ]);
        }
    }
}
