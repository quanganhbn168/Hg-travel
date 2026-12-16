<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            if (! Schema::hasColumn('posts', 'faqs')) {
                $table->json('faqs')->nullable()->after('content');
            }
            if (! Schema::hasColumn('posts', 'seo_data')) {
                $table->json('seo_data')->nullable()->after('seo_keywords');
            }
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('posts', 'faqs') ? 'faqs' : null,
                Schema::hasColumn('posts', 'seo_data') ? 'seo_data' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
