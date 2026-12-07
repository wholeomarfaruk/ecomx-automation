<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SVG wasn't recognised as an image extension, so uploaded .svg files were
 * saved with type = NULL and the media library's "image" filter hid them.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('files')
            ->whereNull('type')
            ->whereRaw('LOWER(extension) = ?', ['svg'])
            ->update(['type' => 'image']);
    }

    public function down(): void
    {
        // Not reversible — NULL type was the bug.
    }
};
