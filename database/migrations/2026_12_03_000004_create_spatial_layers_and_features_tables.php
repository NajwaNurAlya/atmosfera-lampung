<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasPostgis = false;
        if (DB::getDriverName() === 'pgsql') {
            $ext = DB::selectOne("SELECT 1 AS ok FROM pg_available_extensions WHERE name = 'postgis'");
            if ($ext) {
                $hasPostgis = true;
            }
        }

        Schema::create('spatial_layers', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 160);
            $table->string('category', 64);
            $table->string('geometry_type', 48);
            $table->string('source_name', 160);
            $table->boolean('is_self_digitized')->default(false);
            $table->integer('feature_count')->default(0);
            $table->string('crs', 32)->default('EPSG:4326');
            $table->jsonb('metadata')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('spatial_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spatial_layer_id')->constrained('spatial_layers')->cascadeOnDelete();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->integer('source_fid')->nullable();
            $table->string('name', 200)->nullable();
            $table->jsonb('properties')->nullable();
            $table->jsonb('geom_geojson');
            $table->boolean('geom_valid')->default(true);
            $table->text('geom_fix_note')->nullable();
            $table->timestamps();

            $table->index('spatial_layer_id');
            $table->index('district_id');
        });

        if ($hasPostgis) {
            DB::statement('ALTER TABLE spatial_features ADD COLUMN geom geometry(Geometry, 4326)');
            DB::statement('CREATE INDEX spatial_features_geom_gist ON spatial_features USING GIST (geom)');
        }

        Schema::create('baseline_research_stats', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('title', 200);
            $table->string('coverage_label', 64)->default('2021–2025');
            $table->jsonb('payload');
            $table->text('methodology_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baseline_research_stats');
        Schema::dropIfExists('spatial_features');
        Schema::dropIfExists('spatial_layers');
    }
};
