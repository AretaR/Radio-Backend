<?php

use Database\Seeders\AppSettingsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Ensure the core app settings (including the WordPress news URL) exist
     * in every environment. Existing values are left untouched.
     */
    public function up(): void
    {
        (new AppSettingsSeeder)->run();
    }

    public function down(): void
    {
        // Settings are user-editable; never delete them on rollback.
    }
};
