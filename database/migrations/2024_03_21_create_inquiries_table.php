<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sales_person_id')->nullable();
            $table->string('name');
            $table->string('company_name');
            $table->string('email');
            $table->string('country');
            $table->string('phone');
            $table->decimal('monthly_volume', 10, 2);
            $table->text('services');
            $table->text('message');
            $table->enum('status', ['pending', 'open', 'on_hold', 'in_progress', 'completed', 'cancelled'])->default('pending');
            $table->timestamps();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('inquiries');
    }
};