<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Runs database/thingy-seed.sql as-is, in the schema set by DB_SCHEMA.
     */
    public function run(): void
    {
        // Get the schema name from the database configuration (set by DB_SCHEMA).
        $schema = config('database.connections.pgsql.search_path');

        // Load the raw SQL file
        $path = base_path('database/thingy-seed.sql');
        $sql = file_get_contents($path);

        // Expose the schema name to the SQL script
        // (the script reads it via current_setting('app.schema', true))
        DB::statement("SELECT set_config('app.schema', ?, false)", [$schema]);

        // Run the SQL script
        DB::unprepared($sql);

        // Show a message in the Artisan console
        $this->command?->info('Database seeded using schema: ' . $schema);
    }
}
