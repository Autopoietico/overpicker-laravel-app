<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class downloadAPIData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:download-api-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Download the api data in the resources folder';

    private const API_URL = 'https://api.overpicker.com';

    /**
     * Endpoint => [label, file path inside storage/].
     */
    private const FILES = [
        'hero-info' => ['Hero Info', 'api/hero-data/hero-info.json'],
        'hero-tiers' => ['Tiers Info', 'api/hero-data/hero-tiers.json'],
        'hero-img' => ['HeroIMG Info', 'api/hero-data/hero-img.json'],
        'version' => ['Version Info', 'api/version.json'],
        'hero-synergies' => ['Hero Synergies', 'api/hero-data/hero-synergies.json'],
        'hero-counters' => ['Hero Counters', 'api/hero-data/hero-counters.json'],
        'hero-maps' => ['Hero Maps', 'api/hero-data/hero-maps.json'],
        'map-info' => ['Map Info', 'api/map-data/map-info.json'],
        'map-type' => ['Map Type', 'api/map-data/map-type.json'],
        'advices' => ['Advices', 'api/page-data/advices.json'],
    ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        foreach (self::FILES as $endpoint => [$label, $path]) {
            $data = $this->fetch(self::API_URL . '/' . $endpoint);

            if (!$data) {
                $this->error('Error getting the ' . $label . ' data');
                continue;
            }

            $file = storage_path($path);
            if (!is_dir(dirname($file))) {
                mkdir(dirname($file), 0755, true);
            }
            file_put_contents($file, $data);
            $this->info($label . ' downloaded succesfully in: ' . $file);
        }
    }

    /**
     * GET with a short timeout and retries, so a slow API can't block a deploy.
     * Returns the body, or null if the request failed.
     */
    private function fetch(string $url): ?string
    {
        try {
            $response = Http::connectTimeout(5)
                ->timeout(15)
                ->retry(2, 500, throw: false)
                ->get($url);
        } catch (\Throwable $e) {
            $this->warn($url . ': ' . $e->getMessage());
            return null;
        }

        return $response->successful() ? $response->body() : null;
    }
}
