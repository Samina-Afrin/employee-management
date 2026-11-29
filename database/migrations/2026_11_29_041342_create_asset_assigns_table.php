<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_assigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('company_assets')->cascadeOnDelete();
            $table->string('asset_name'); // snapshot, সহজ রিপোর্টিংয়ের জন্য
            $table->string('assigned_to')->nullable(); // কর্মীর নাম/আইডি
            $table->date('assign_date')->nullable();
            $table->date('return_date')->nullable();
            $table->tinyInteger('status')->default(1); // 1=assigned, 0=returned
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_assigns');
    }
};