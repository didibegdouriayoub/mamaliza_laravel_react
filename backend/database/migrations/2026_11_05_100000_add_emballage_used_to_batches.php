<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What the batch really took from stock as packaging (emballage), so deleting or editing it can give it back.
        // Batches made before this column have no record and never get packaging back (we cannot know what they took).
        Schema::table('batches', function (Blueprint $table) {
            $table->json('emballage_used')->nullable()->after('input_materials');
        });
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn('emballage_used');
        });
    }
};
