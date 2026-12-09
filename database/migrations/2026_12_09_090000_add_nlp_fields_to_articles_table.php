<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('language')->nullable()->after('published_at');
            $table->json('nlp_analysis')->nullable()->after('language');
            $table->timestamp('analyzed_at')->nullable()->after('nlp_analysis');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['language', 'nlp_analysis', 'analyzed_at']);
        });
    }
};
