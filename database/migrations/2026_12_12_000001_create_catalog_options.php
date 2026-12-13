<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_options', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->string('label', 120);
            $table->string('family', 30)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['kind', 'label']);
        });
        foreach (['member' => config('jnjm.members'), 'category' => config('jnjm.categories'), 'benefit' => array_values(array_unique([...config('jnjm.benefits'), 'Merchandise']))] as $kind => $labels) {
            foreach ($labels as $position => $label) {
                DB::table('catalog_options')->insert(['kind' => $kind, 'label' => $label, 'position' => $position, 'family' => $kind === 'benefit' ? (in_array($label, ['Album', 'Merchandise']) ? $label : 'Benefit') : null, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_options');
    }
};
