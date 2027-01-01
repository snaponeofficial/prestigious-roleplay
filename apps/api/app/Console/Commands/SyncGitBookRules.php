<?php

namespace App\Console\Commands;

use App\Services\GitBookRuleImporter;
use Illuminate\Console\Command;
use RuntimeException;

class SyncGitBookRules extends Command
{
    protected $signature = 'rules:sync-gitbook';

    protected $description = 'Synchronize the official Dynasty City Roleplay GitBook rules into the website';

    public function handle(GitBookRuleImporter $importer): int
    {
        try {
            $result = $importer->sync();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Synchronized {$result['categories']} categories and {$result['rules']} rule sections.");

        return self::SUCCESS;
    }
}
