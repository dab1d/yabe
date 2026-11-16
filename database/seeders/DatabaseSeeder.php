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


        // Load the raw SQL files
        foreach (['schema.sql', 'populate.sql'] as $file) {
            // Expose the schema name to the SQL script
            // (the script reads it via current_setting('app.schema', true))
            $sql = file_get_contents(base_path('database/' . $file));
            // Run the SQL script
            DB::unprepared($sql);
        }

        // Show a message in the Artisan console
        $this->command?->info('Database seeded using schema: ' . $schema);
    }
}
