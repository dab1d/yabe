<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Runs database/schema.sql, database/populate.sql and, outside the tests, database/demo.sql,
     * in the schema set by DB_SCHEMA.
     */
    public function run(): void
    {
        $schema = config('database.connections.pgsql.search_path');
        if (! is_string($schema) || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $schema)) {
            throw new RuntimeException('DB_SCHEMA must be a valid PostgreSQL schema name.');
        }

        $connection = DB::connection('pgsql');
        $connection->selectOne("SELECT set_config('app.schema', ?, false)", [$schema]);

        // Load the raw SQL files
        // the tests rely on populate.sql alone; demo.sql adds the auctions shown in the demo
        $files = app()->environment('testing') ? ['schema.sql', 'populate.sql'] : ['schema.sql', 'populate.sql', 'demo.sql'];
        foreach ($files as $file) {
            // Expose the schema name to the SQL script
            // (the script reads it via current_setting('app.schema', true))
            $sql = file_get_contents(base_path('database/' . $file));
            if ($sql === false) {
                throw new RuntimeException("Unable to read database/{$file}.");
            }

            $connection->unprepared($sql);
        }

        // Show a message in the Artisan console
        $this->command?->info('Database seeded using schema: ' . $schema);
    }
}
