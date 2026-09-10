<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('field_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_type_id')->constrained()->onDelete('cascade');
            $table->string('field_key');
            $table->string('field_label');
            $table->enum('field_type', [
                'text', 'number', 'select', 'multiselect',
                'date', 'datetime', 'json', 'boolean', 'textarea'
            ])->default('text');
            $table->string('field_group')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_searchable')->default(false);
            $table->json('options')->nullable();
            $table->json('validation_rules')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['shop_type_id', 'field_key']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('field_definitions');
    }
};