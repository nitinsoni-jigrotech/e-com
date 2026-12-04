<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->after('password');
            $table->string('shop_name')->nullable()->after('phone');
            $table->string('gst_number', 15)->nullable()->after('shop_name');
            $table->text('default_address')->nullable()->after('gst_number');
            $table->boolean('is_admin')->default(false)->after('default_address');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'phone',
                'shop_name',
                'gst_number',
                'default_address',
                'is_admin',
            ]);
        });
    }
};
