<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use ZipArchive;

/**
 * Backs up the database and the uploaded Activity Design PDFs into one zip
 * in storage/app/backups, and deletes backups older than BACKUP_KEEP_DAYS.
 * The zip is encrypted when BACKUP_PASSWORD is set.
 * Scheduled daily in routes/console.php.
 */
class BackupRun extends Command
{
    protected $signature = 'backup:run {--keep= : Days of backups to keep (default: BACKUP_KEEP_DAYS or 14)}';

    protected $description = 'Back up the database and uploaded files';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        $stamp   = now()->format('Y-m-d_His');
        $sqlFile = "$dir/database-$stamp.sql";
        $zipFile = "$dir/backup-$stamp.zip";

        if (!$this->dumpDatabase($sqlFile)) {
            File::delete($sqlFile);
            return self::FAILURE;
        }

        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Could not create $zipFile");
            return self::FAILURE;
        }
        $entries = ['database.sql' => $sqlFile];
        foreach (['local' => storage_path('app/private'), 'public' => storage_path('app/public')] as $disk => $root) {
            $folder = "$root/activity-attachments";
            if (!is_dir($folder)) {
                continue;
            }
            foreach (File::allFiles($folder) as $file) {
                $entries["files/$disk/activity-attachments/" . str_replace('\\', '/', $file->getRelativePathname())] = $file->getPathname();
            }
        }

        // With BACKUP_PASSWORD set, every file in the zip is AES-256 encrypted
        // (open it with 7-Zip; Windows' built-in zip viewer can't).
        $password = (string) env('BACKUP_PASSWORD', '');
        foreach ($entries as $name => $path) {
            $zip->addFile($path, $name);
            if ($password !== '' && !$zip->setEncryptionName($name, ZipArchive::EM_AES_256, $password)) {
                $zip->close();
                File::delete([$sqlFile, $zipFile]);
                $this->error('Could not encrypt the backup (PHP zip without AES support). Remove BACKUP_PASSWORD or update PHP.');
                return self::FAILURE;
            }
        }
        if (!$zip->close()) {
            File::delete($sqlFile);
            $this->error("Could not write $zipFile");
            return self::FAILURE;
        }
        File::delete($sqlFile);

        $files = count($entries) - 1;
        $this->info(sprintf('Backup saved: %s (%s, %d uploaded file%s, %s)',
            $zipFile, $this->size(filesize($zipFile)), $files, $files === 1 ? '' : 's',
            $password !== '' ? 'encrypted' : 'not encrypted — set BACKUP_PASSWORD to encrypt'));

        $this->prune($dir);

        return self::SUCCESS;
    }

    private function dumpDatabase(string $sqlFile): bool
    {
        $connection = config('database.default');
        $db = config("database.connections.$connection");

        if ($db['driver'] === 'sqlite') {
            File::copy($db['database'], $sqlFile);
            return true;
        }

        if (!in_array($db['driver'], ['mysql', 'mariadb'], true)) {
            $this->error("Backups support MySQL/MariaDB and SQLite, not {$db['driver']}.");
            return false;
        }

        // The password goes through MYSQL_PWD so it never shows in the process list.
        $result = Process::env(['MYSQL_PWD' => (string) $db['password']])
            ->timeout(600)
            ->run([
                env('DB_DUMP_BINARY', 'mysqldump'),
                '--host=' . $db['host'],
                '--port=' . $db['port'],
                '--user=' . $db['username'],
                '--single-transaction',
                '--no-tablespaces',
                '--routines',
                '--result-file=' . $sqlFile,
                $db['database'],
            ]);

        if (!$result->successful()) {
            $this->error('mysqldump failed: ' . trim($result->errorOutput()));
            $this->line('Set DB_DUMP_BINARY in .env to the full path of mysqldump if it is not on the PATH.');
            return false;
        }

        return true;
    }

    private function prune(string $dir): void
    {
        $keep = (int) ($this->option('keep') ?: env('BACKUP_KEEP_DAYS', 14));
        $cutoff = now()->subDays(max(1, $keep))->getTimestamp();

        foreach (File::glob("$dir/backup-*.zip") as $old) {
            if (filemtime($old) < $cutoff) {
                File::delete($old);
                $this->line('Deleted old backup: ' . basename($old));
            }
        }
    }

    private function size(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024) . ' KB';
    }
}
