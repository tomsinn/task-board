<?php

declare(strict_types=1);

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
        Schema::table('tasks', function (Blueprint $table): void {
            if (Schema::hasColumn('tasks', 'status')) {
                $table->dropIndex(['project_id', 'status', 'position']);
            }

            $table->foreignId('board_column_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->index(['project_id', 'board_column_id', 'position']);

            if (Schema::hasColumn('tasks', 'status')) {
                $table->dropColumn('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex(['project_id', 'board_column_id', 'position']);
            $table->dropConstrainedForeignId('board_column_id');

            if (! Schema::hasColumn('tasks', 'status')) {
                $table->string('status')->default('todo');
            }

            $table->index(['project_id', 'status', 'position']);
        });
    }
};
