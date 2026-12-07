<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'prerequisite_course_id')) {
                $table->foreignId('prerequisite_course_id')
                    ->nullable()
                    ->constrained('courses')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (Schema::hasColumn('courses', 'prerequisite_course_id')) {
                $table->dropForeign(['prerequisite_course_id']);
                $table->dropColumn('prerequisite_course_id');
            }
        });
    }
};
