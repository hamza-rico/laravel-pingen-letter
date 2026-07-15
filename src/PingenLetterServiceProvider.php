<?php

namespace HamzaRico\PingenLetter;

use HamzaRico\PingenLetter\Client\PingenClient;
use HamzaRico\PingenLetter\Document\LetterDocumentBuilder;
use HamzaRico\PingenLetter\Document\Mergers\ConvertApiMerger;
use HamzaRico\PingenLetter\Document\Mergers\FpdiMerger;
use HamzaRico\PingenLetter\Document\Mergers\GhostscriptMerger;
use HamzaRico\PingenLetter\Document\Mergers\PdfMerger;
use HamzaRico\PingenLetter\Enums\AddressPosition;
use Illuminate\Support\ServiceProvider;

class PingenLetterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/pingen-letter.php', 'pingen-letter');

        $this->app->bind(PdfMerger::class, function ($app) {
            $config = $app['config']['pingen-letter'];

            return match ($config['merger']) {
                'ghostscript' => new GhostscriptMerger($config['ghostscript']['bin']),
                'fpdi' => new FpdiMerger(),
                default => new ConvertApiMerger($config['convertapi']['secret'] ?? null),
            };
        });

        $this->app->bind(PingenClient::class, fn ($app) => new PingenClient($app['config']['pingen-letter']));

        $this->app->bind(LetterDocumentBuilder::class, fn ($app) => new LetterDocumentBuilder(
            $app->make(PdfMerger::class),
            AddressPosition::from($app['config']['pingen-letter']['defaults']['address_position']),
        ));

        $this->app->singleton('pingen-letter', fn ($app) => new PingenLetterManager(
            $app->make(PingenClient::class),
            $app->make(LetterDocumentBuilder::class),
            $app['config']['pingen-letter'],
        ));

        $this->app->alias('pingen-letter', PingenLetterManager::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/pingen-letter.php' => $this->app->configPath('pingen-letter.php'),
            ], 'pingen-letter-config');
        }
    }
}
