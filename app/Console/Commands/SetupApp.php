<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

/**
 * php artisan app:setup
 * Siapkan database MySQL. Aman dijalankan berkali-kali: data yang sudah ada tidak dihapus.
 */
class SetupApp extends Command
{
    protected $signature = 'app:setup';

    protected $description = 'Cek MySQL, buat database dan tabel, lalu isi data demo kalau masih kosong';

    public function handle(): int
    {
        if (! config('app.key')) {
            $this->call('key:generate', ['--force' => true]);
        }

        $db = config('database.connections.'.config('database.default'));
        try {
            // Without a database name: it may not exist yet
            new PDO("mysql:host={$db['host']};port={$db['port']}", $db['username'], $db['password'], [PDO::ATTR_TIMEOUT => 5]);
        } catch (PDOException $e) {
            $this->components->error("MySQL belum bisa dihubungi di {$db['host']}:{$db['port']}.");
            $this->line('  Buka Laragon lalu klik "Start All" (di XAMPP: Start pada MySQL), kemudian coba lagi.');
            $this->line('  Kalau MySQL sudah jalan, cek DB_USERNAME dan DB_PASSWORD di file .env.');
            $this->line('  Pesan asli: '.$e->getMessage());

            return self::FAILURE;
        }

        // --force also creates the database when it is missing
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (User::count() === 0) {
            $this->call('db:seed', ['--force' => true]);
        }

        if (! file_exists(public_path('storage'))) {
            $this->call('storage:link');
        }

        $this->components->info('Siap. Database "'.DB::getDatabaseName().'" berisi '.User::count().' akun.');

        return self::SUCCESS;
    }
}
