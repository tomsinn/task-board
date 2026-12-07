<?php

declare(strict_types=1);

use App\Enums\TaskType;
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
            $table->string('key', 20)->unique()->after('id');
            $table->foreignId('reporter_id')->nullable()->after('assignee_id')->constrained('users')->nullOnDelete();
            $table->string('type')->default(TaskType::Task->value)->after('priority');
            $table->date('due_date')->nullable()->after('type');
            $table->unsignedInteger('position')->default(0)->after('due_date');

            $table->index(['project_id', 'status', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex(['project_id', 'status', 'position']);
            $table->dropUnique(['key']);
            $table->dropConstrainedForeignId('reporter_id');
            $table->dropColumn(['key', 'type', 'due_date', 'position']);
        });
    }
};
