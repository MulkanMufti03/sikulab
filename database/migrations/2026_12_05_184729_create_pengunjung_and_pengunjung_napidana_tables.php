<?php

use App\Models\Napidana;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jika kolom users.role bertipe ENUM('admin','petugas'), ubah ke VARCHAR
        // supaya boleh berisi 'pengunjung'. Jika sudah string, perintah ini aman.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(20) NOT NULL DEFAULT 'petugas'");
        }

        // Profil pengunjung (1 user role 'pengunjung' = 1 profil)
        Schema::create('pengunjung', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $t->string('nik', 16)->unique();
            $t->string('no_hp', 20);
            $t->text('alamat')->nullable();
            $t->string('foto_ktp');                       // disk 'local' (private)
            $t->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // Narapidana yang boleh dikunjungi oleh akun pengunjung + hubungannya
        $napiTable = (new Napidana)->getTable();
        Schema::create('pengunjung_napidana', function (Blueprint $t) use ($napiTable) {
            $t->id();
            $t->foreignId('pengunjung_id')->constrained('pengunjung')->cascadeOnDelete();
            $t->foreignId('napidana_id')->constrained($napiTable)->cascadeOnDelete();
            $t->string('hubungan', 50);
            $t->timestamps();
            $t->unique(['pengunjung_id', 'napidana_id']);
        });

        // Kunjungan boleh dibuat oleh akun pengunjung (nullable: pendaftaran publik lama tetap jalan)
        Schema::table('kunjungan', function (Blueprint $t) {
            $t->foreignId('pengunjung_id')->nullable()->after('jadwal_id')
              ->constrained('pengunjung')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kunjungan', function (Blueprint $t) {
            $t->dropConstrainedForeignId('pengunjung_id');
        });
        Schema::dropIfExists('pengunjung_napidana');
        Schema::dropIfExists('pengunjung');
    }
};