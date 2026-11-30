<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Status pesanan: diproses (default) -> diantar -> sampai.
     * diantar_at / sampai_at mencatat kapan admin mengubah status tersebut.
     */
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->string('status', 20)->default('diproses')->index()->after('kembalian');
            $table->dateTime('diantar_at')->nullable()->after('status');
            $table->dateTime('sampai_at')->nullable()->after('diantar_at');
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'diantar_at', 'sampai_at']);
        });
    }
};

