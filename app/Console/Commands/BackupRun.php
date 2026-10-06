<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use ZipArchive;

// Backs up the database and the uploaded PDFs into a zip file.
class BackupRun extends Command
{
    protected $signature = 'backup:run {--keep= : Days of backups to keep (default: BACKUP_KEEP_DAYS or 14)}';

    protected $description = 'Back up the database and uploaded files';

    // Runs the backup and deletes old backups.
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

    // Saves the database to an SQL file.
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

    // Deletes backups older than the number of days to keep.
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

    // Formats a file size in KB or MB.
    private function size(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024) . ' KB';
    }
}
