<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class GenerateSitemap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sitemap:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate sitemap.xml from all named GET routes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Generating sitemap...');

        $sitemap = Sitemap::create();

        foreach (Route::getRoutes() as $route) {
            // Include only GET routes with a name and no parameters
            if (
                in_array('GET', $route->methods()) &&
                $route->getName() &&
                !str_contains($route->uri(), '{')
            ) {
                $url = url($route->uri());

                $sitemap->add(
                    Url::create($url)
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                        ->setPriority(0.8)
                );

                $this->line("✅ Added: {$url}");
            }
        }

        $filePath = public_path('sitemap.xml');
        $sitemap->writeToFile($filePath);

        $this->info("🎉 Sitemap generated successfully at: {$filePath}");

        return Command::SUCCESS;
    }
}
