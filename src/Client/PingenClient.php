<?php

namespace HamzaRico\PingenLetter\Client;

use HamzaRico\PingenLetter\Exceptions\PingenException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Thin client over the Pingen v2 REST API (JSON:API, OAuth2 client_credentials).
 */
class PingenClient
{
    private const JSON_API = 'application/vnd.api+json';

    /**
     * @param  array<string, mixed>  $config  the pingen-letter config array
     */
    public function __construct(private array $config) {}

    public function organisationId(): string
    {
        return (string) $this->config['organisation_id'];
    }

    /**
     * Human deep-link to a letter in the Pingen web app.
     */
    public function letterUrl(string $letterId): string
    {
        return $this->host('app')."/organisation/{$this->organisationId()}/letter/{$letterId}";
    }

    public function accessToken(): string
    {
        $key = 'pingen_letter_token_'.md5((string) $this->config['client_id'].$this->host('identity'));

        return Cache::remember($key, (int) ($this->config['token_ttl'] ?? 43000), function () {
            $response = Http::asForm()->post($this->host('identity').'/auth/access-tokens', [
                'grant_type' => 'client_credentials',
                'client_id' => $this->config['client_id'],
                'client_secret' => $this->config['client_secret'],
            ]);

            if (! $response->successful() || ! $response->json('access_token')) {
                throw new PingenException('Pingen authentication failed ('.$response->status().').');
            }

            return $response->json('access_token');
        });
    }

    /**
     * Request a signed upload URL and PUT the PDF bytes to it.
     *
     * @return array{file_url: string, file_url_signature: string}
     */
    public function uploadFile(string $pdfContents): array
    {
        $upload = $this->request('GET', '/file-upload');
        $url = data_get($upload, 'data.attributes.url');
        $signature = data_get($upload, 'data.attributes.url_signature');

        if (! $url || ! $signature) {
            throw new PingenException('Pingen did not return a valid file-upload URL.');
        }

        $put = Http::withBody($pdfContents, 'application/pdf')->put($url);
        if (! $put->successful()) {
            throw new PingenException('Uploading the PDF to Pingen failed ('.$put->status().').');
        }

        return ['file_url' => $url, 'file_url_signature' => $signature];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function createLetter(array $attributes): array
    {
        return $this->request('POST', "/organisations/{$this->organisationId()}/deliveries/letters/", [
            'data' => ['type' => 'letters', 'attributes' => $attributes],
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes  delivery_product, print_mode, print_spectrum
     * @return array<string, mixed>
     */
    public function sendLetter(string $letterId, array $attributes): array
    {
        return $this->request('PATCH', "/organisations/{$this->organisationId()}/deliveries/letters/{$letterId}/send", [
            'data' => ['type' => 'letters', 'id' => $letterId, 'attributes' => $attributes],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getLetter(string $letterId): array
    {
        return $this->request('GET', "/organisations/{$this->organisationId()}/deliveries/letters/{$letterId}");
    }

    /**
     * @return array<string, mixed>
     */
    public function cancelLetter(string $letterId): array
    {
        return $this->request('PATCH', "/organisations/{$this->organisationId()}/deliveries/letters/{$letterId}/cancel", [
            'data' => ['type' => 'letters', 'id' => $letterId, 'attributes' => (object) []],
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes  country, delivery_product, print_mode, print_spectrum, paper_types
     * @return array<string, mixed>
     */
    public function calculatePrice(array $attributes): array
    {
        return $this->request('POST', "/organisations/{$this->organisationId()}/deliveries/letters/price-calculator", [
            'data' => ['type' => 'letter_price_calculator', 'attributes' => $attributes],
        ]);
    }

    private function host(string $which): string
    {
        $env = $this->config['staging'] ? 'staging' : 'production';

        return $this->config['hosts'][$which][$env];
    }

    /**
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        $request = Http::withToken($this->accessToken())->withHeaders(['Accept' => self::JSON_API]);

        if ($body !== null) {
            $request = $request->withBody(json_encode($body), self::JSON_API);
        }

        $response = $request->send($method, $this->host('api').$path);

        if (! $response->successful()) {
            throw new PingenException("Pingen {$method} {$path} failed ({$response->status()}): ".$response->body());
        }

        return $response->json() ?? [];
    }
}
