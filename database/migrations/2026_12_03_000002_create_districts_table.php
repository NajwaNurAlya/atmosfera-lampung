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
                DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');
                $hasPostgis = true;
            }
        }

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->integer('source_fid')->nullable();
            $table->string('name', 120);
            $table->string('regency', 120);
            $table->double('area_km2')->default(0);
            $table->double('road_km')->default(0);
            $table->double('main_road_km')->default(0);
            $table->double('road_density_km_km2')->default(0);
            $table->integer('spbu_count')->default(0);
            $table->double('industry_ha')->default(0);
            $table->double('industry_pct_area')->default(0);
            $table->boolean('industry_present')->default(false);
            $table->double('dist_industry_centroid_km')->nullable();
            $table->double('dist_industry_edge_km')->nullable();
            $table->double('dist_port_centroid_km')->nullable();
            $table->double('dist_port_edge_km')->nullable();
            $table->boolean('in_port_buffer_edge')->default(false);
            $table->boolean('in_port_buffer_centroid')->default(false);
            $table->double('pct_area_in_buffer')->default(0);
            $table->double('centroid_lat')->nullable();
            $table->double('centroid_lng')->nullable();
            $table->jsonb('geom_geojson');
            $table->boolean('geom_valid')->default(true);
            $table->text('geom_fix_note')->nullable();
            $table->timestamps();

            $table->unique(['name', 'regency'], 'districts_name_regency_unique');
            $table->index('regency');
        });

        if ($hasPostgis) {
            DB::statement('ALTER TABLE districts ADD COLUMN geom geometry(MultiPolygon, 4326)');
            DB::statement('CREATE INDEX districts_geom_gist ON districts USING GIST (geom)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
    }
};
