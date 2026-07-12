<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mortality_record_images') && ! Schema::hasTable('mortality_images')) {
            Schema::rename('mortality_record_images', 'mortality_images');
        }

        if (! Schema::hasTable('mortality_images')) {
            Schema::create('mortality_images', function (Blueprint $table) {
                $table->id();
                $table->foreignId('mortality_record_id')
                    ->constrained('mortality_records')
                    ->cascadeOnDelete();
                $table->string('image_path');
                $table->string('original_name')->nullable();
                $table->string('mime_type', 100);
                $table->unsignedInteger('file_size');
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('mortality_record_id');
            });

            $this->repointAnalysisForeignKey();

            return;
        }

        if (Schema::hasColumn('mortality_images', 'path') && ! Schema::hasColumn('mortality_images', 'image_path')) {
            Schema::table('mortality_images', function (Blueprint $table) {
                $table->string('image_path')->nullable()->after('mortality_record_id');
            });

            foreach (DB::table('mortality_images')->select('id', 'path')->get() as $row) {
                DB::table('mortality_images')
                    ->where('id', $row->id)
                    ->update(['image_path' => $row->path]);
            }

            Schema::table('mortality_images', function (Blueprint $table) {
                $table->dropColumn('path');
            });
        }

        Schema::table('mortality_images', function (Blueprint $table) {
            if (! Schema::hasColumn('mortality_images', 'mime_type')) {
                $table->string('mime_type', 100)->nullable()->after('original_name');
            }
            if (! Schema::hasColumn('mortality_images', 'file_size')) {
                $table->unsignedInteger('file_size')->nullable()->after('mime_type');
            }
            if (! Schema::hasColumn('mortality_images', 'uploaded_by')) {
                $table->foreignId('uploaded_by')->nullable()->after('file_size')
                    ->constrained('users')->nullOnDelete();
            }
        });

        foreach (DB::table('mortality_images')->where(function ($q) {
            $q->whereNull('mime_type')->orWhereNull('file_size');
        })->orderBy('id')->lazyById(100) as $row) {
            DB::table('mortality_images')->where('id', $row->id)->update([
                'mime_type' => $row->mime_type ?? 'image/jpeg',
                'file_size' => $row->file_size ?? 0,
            ]);
        }

        $this->repointAnalysisForeignKey();
    }

    public function down(): void
    {
        if (! Schema::hasTable('mortality_images')) {
            return;
        }

        if (Schema::hasColumn('mortality_images', 'image_path') && ! Schema::hasColumn('mortality_images', 'path')) {
            Schema::table('mortality_images', function (Blueprint $table) {
                $table->string('path')->nullable()->after('mortality_record_id');
            });

            foreach (DB::table('mortality_images')->select('id', 'image_path')->get() as $row) {
                DB::table('mortality_images')
                    ->where('id', $row->id)
                    ->update(['path' => $row->image_path]);
            }

            Schema::table('mortality_images', function (Blueprint $table) {
                $table->dropColumn('image_path');
            });
        }

        Schema::table('mortality_images', function (Blueprint $table) {
            if (Schema::hasColumn('mortality_images', 'uploaded_by')) {
                $table->dropConstrainedForeignId('uploaded_by');
            }
            if (Schema::hasColumn('mortality_images', 'file_size')) {
                $table->dropColumn('file_size');
            }
            if (Schema::hasColumn('mortality_images', 'mime_type')) {
                $table->dropColumn('mime_type');
            }
        });

        if (! Schema::hasTable('mortality_record_images')) {
            Schema::rename('mortality_images', 'mortality_record_images');
        }
    }

    private function repointAnalysisForeignKey(): void
    {
        if (! Schema::hasTable('mortality_analyses') || ! Schema::hasColumn('mortality_analyses', 'mortality_record_image_id')) {
            return;
        }

        try {
            Schema::table('mortality_analyses', function (Blueprint $table) {
                $table->dropForeign(['mortality_record_image_id']);
            });
        } catch (Throwable) {
            // FK may already reference mortality_images or not exist (sqlite).
        }

        Schema::table('mortality_analyses', function (Blueprint $table) {
            $table->foreign('mortality_record_image_id')
                ->references('id')
                ->on('mortality_images')
                ->nullOnDelete();
        });
    }
};
