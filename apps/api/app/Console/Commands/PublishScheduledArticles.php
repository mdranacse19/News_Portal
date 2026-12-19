<?php

namespace App\Console\Commands;

use App\Services\Content\ArticleService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('articles:publish-scheduled')]
#[Description('Publish scheduled articles whose publish time has passed')]
class PublishScheduledArticles extends Command
{
    public function handle(ArticleService $articles): int
    {
        $count = $articles->publishDue();

        $this->info("Published {$count} scheduled article(s).");

        return self::SUCCESS;
    }
}
