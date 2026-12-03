<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('datasets', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('year');
            $table->smallInteger('month');
            $table->string('period_key', 7);
            $table->string('data_type', 24); // OBSERVASI | SIMULASI
            $table->unsignedBigInteger('active_version_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['year', 'month', 'data_type']);
            $table->index('period_key');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX datasets_period_type_active_unique ON datasets (year, month, data_type) WHERE deleted_at IS NULL');
        }

        Schema::create('dataset_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_id')->constrained('datasets')->cascadeOnDelete();
            $table->integer('version_number')->default(1);
            $table->string('status', 24)->default('DRAFT'); // DRAFT | VALIDATED | PUBLISHED | UNPUBLISHED | ARCHIVED
            $table->string('source_name', 160);
            $table->string('input_unit', 16)->default('umol/m2'); // mol/m2 | umol/m2
            $table->string('canonical_unit', 16)->default('mol/m2');
            $table->text('notes')->nullable();
            $table->string('validation_status', 32)->default('PENDING'); // PENDING | PASSED | PASSED_WITH_WARNINGS | FAILED
            $table->jsonb('validation_summary')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('content_hash', 64)->nullable();
            $table->integer('lock_version')->default(1);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('unpublished_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['dataset_id', 'version_number'], 'dataset_versions_dataset_ver_unique');
            $table->index(['dataset_id', 'status']);
        });

        Schema::table('datasets', function (Blueprint $table) {
            $table->foreign('active_version_id')
                ->references('id')
                ->on('dataset_versions')
                ->nullOnDelete();
        });

        Schema::create('no2_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->cascadeOnDelete();
            $table->foreignId('district_id')->constrained('districts')->restrictOnDelete();
            $table->double('value_mol_m2')->nullable();
            $table->boolean('is_negative')->default(false);
            $table->string('unavailable_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['dataset_version_id', 'district_id'], 'no2_obs_version_district_unique');
            $table->index('district_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('no2_observations');
        Schema::table('datasets', function (Blueprint $table) {
            $table->dropForeign(['active_version_id']);
        });
        Schema::dropIfExists('dataset_versions');
        Schema::dropIfExists('datasets');
    }
};
