<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dateTime('berlaku_mulai')->nullable()->change();
            $table->dateTime('berlaku_sampai')->nullable()->change();
            $table->unsignedInteger('kuota')->nullable()->after('berlaku_sampai');
            $table->unsignedInteger('terpakai')->default(0)->after('kuota');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn(['kuota', 'terpakai']);
            $table->date('berlaku_mulai')->nullable()->change();
            $table->date('berlaku_sampai')->nullable()->change();
        });
    }
};
