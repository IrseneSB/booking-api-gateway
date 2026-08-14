<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Nothing to seed here — this app doesn't own any tables. Both
     * App\Models\Resource and App\Models\User are read-only, pointed at
     * booking-service's database (see the "booking" connection in
     * config/database.php); seed data there via booking-service itself.
     */
    public function run(): void
    {
        //
    }
}
