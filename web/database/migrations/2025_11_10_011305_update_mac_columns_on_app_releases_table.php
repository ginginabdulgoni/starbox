<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_releases', function (Blueprint $table) {
            if (Schema::hasColumn('app_releases', 'mac_intel_path')) {
                $table->dropColumn([
                    'mac_intel_path',
                    'mac_intel_checksum',
                ]);
            }

            if (Schema::hasColumn('app_releases', 'mac_silicon_path')) {
                $table->dropColumn([
                    'mac_silicon_path',
                    'mac_silicon_checksum',
                ]);
            }

            if (! Schema::hasColumn('app_releases', 'mac_path')) {
                $table->string('mac_path')->nullable()->after('metadata');
            }

            if (! Schema::hasColumn('app_releases', 'mac_checksum')) {
                $table->string('mac_checksum')->nullable()->after('mac_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('app_releases', function (Blueprint $table) {
            if (Schema::hasColumn('app_releases', 'mac_path')) {
                $table->dropColumn(['mac_path', 'mac_checksum']);
            }

            if (! Schema::hasColumn('app_releases', 'mac_intel_path')) {
                $table->string('mac_intel_path')->nullable()->after('metadata');
                $table->string('mac_intel_checksum')->nullable()->after('mac_intel_path');
            }

            if (! Schema::hasColumn('app_releases', 'mac_silicon_path')) {
                $table->string('mac_silicon_path')->nullable()->after('mac_intel_checksum');
                $table->string('mac_silicon_checksum')->nullable()->after('mac_silicon_path');
            }
        });
    }
};
