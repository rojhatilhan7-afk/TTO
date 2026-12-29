<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workflow_definitions')) {
            Schema::table('workflow_definitions', function (Blueprint $table) {
                if (! Schema::hasColumn('workflow_definitions', 'description')) {
                    $table->text('description')->nullable()->after('name');
                }
                if (! Schema::hasColumn('workflow_definitions', 'status')) {
                    $table->string('status', 25)->default('yayinda')->after('version'); // taslak, yayinda, arsiv
                }
                if (! Schema::hasColumn('workflow_definitions', 'graph_json')) {
                    $table->json('graph_json')->nullable()->after('steps_json'); // {nodes: [...], edges: [...], viewport: {...}}
                }
                if (! Schema::hasColumn('workflow_definitions', 'versions_json')) {
                    $table->json('versions_json')->nullable()->after('graph_json');
                }
                if (! Schema::hasColumn('workflow_definitions', 'published_at')) {
                    $table->timestamp('published_at')->nullable()->after('is_active');
                }
            });
        }

        if (Schema::hasTable('workflow_instances')) {
            Schema::table('workflow_instances', function (Blueprint $table) {
                if (! Schema::hasColumn('workflow_instances', 'current_node_id')) {
                    $table->string('current_node_id', 80)->nullable()->after('current_step');
                }
                if (! Schema::hasColumn('workflow_instances', 'context_json')) {
                    $table->json('context_json')->nullable()->after('step_logs_json');
                }
                if (! Schema::hasColumn('workflow_instances', 'due_at')) {
                    $table->timestamp('due_at')->nullable()->after('completed_at');
                }
            });
        }

        if (Schema::hasTable('resource_reservations')) {
            Schema::table('resource_reservations', function (Blueprint $table) {
                if (! Schema::hasColumn('resource_reservations', 'participants_count')) {
                    $table->unsignedSmallInteger('participants_count')->nullable()->after('purpose');
                }
                if (! Schema::hasColumn('resource_reservations', 'resource_capacity')) {
                    $table->unsignedSmallInteger('resource_capacity')->nullable()->after('participants_count');
                }
                if (! Schema::hasColumn('resource_reservations', 'vehicle_plate')) {
                    $table->string('vehicle_plate', 30)->nullable()->after('resource_capacity');
                }
                if (! Schema::hasColumn('resource_reservations', 'cancelled_reason')) {
                    $table->text('cancelled_reason')->nullable()->after('notes');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('resource_reservations')) {
            Schema::table('resource_reservations', function (Blueprint $table) {
                $cols = array_filter(['participants_count', 'resource_capacity', 'vehicle_plate', 'cancelled_reason'], fn ($c) => Schema::hasColumn('resource_reservations', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
        if (Schema::hasTable('workflow_instances')) {
            Schema::table('workflow_instances', function (Blueprint $table) {
                $cols = array_filter(['current_node_id', 'context_json', 'due_at'], fn ($c) => Schema::hasColumn('workflow_instances', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
        if (Schema::hasTable('workflow_definitions')) {
            Schema::table('workflow_definitions', function (Blueprint $table) {
                $cols = array_filter(['description', 'status', 'graph_json', 'versions_json', 'published_at'], fn ($c) => Schema::hasColumn('workflow_definitions', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
