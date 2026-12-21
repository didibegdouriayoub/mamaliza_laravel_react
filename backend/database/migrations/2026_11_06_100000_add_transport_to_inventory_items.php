<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $t) {
            $t->decimal('transport_per_kg', 10, 4)->default(0);
            $t->decimal('transport_share', 10, 2)->nullable();
            $t->string('transporter')->nullable();
            $t->date('transport_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $t) {
            $t->dropColumn(['transport_per_kg', 'transport_share', 'transporter', 'transport_date']);
        });
    }
};
