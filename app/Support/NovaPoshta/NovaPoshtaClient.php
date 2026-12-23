<?php

namespace App\Support\NovaPoshta;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The Nova Poshta JSON API: every call is a POST of {apiKey, modelName,
 * calledMethod, methodProperties} to one address. Only reading methods
 * are retried: a repeated InternetDocument.save would make two waybills.
 */
class NovaPoshtaClient
{
    public function __construct(
        protected ?string $apiKey,
        protected string $url,
        protected int $timeout,
    ) {}

    public static function fromConfig(): self
    {
        $apiKey = config('novaposhta.api_key');

        return new self(
            is_string($apiKey) && $apiKey !== '' ? $apiKey : null,
            (string) config('novaposhta.url'),
            (int) config('novaposhta.timeout'),
        );
    }

    /**
     * The `data` of a successful answer.
     *
     * @param  array<string, mixed>  $properties
     * @return list<array<string, mixed>>
     *
     * @throws NovaPoshtaException
     */
    public function call(string $model, string $method, array $properties = [], ?int $timeout = null): array
    {
        $name = "{$model}.{$method}";
        $request = Http::acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout($timeout ?? $this->timeout);

        if (self::isReading($method)) {
            $request = $request->retry([200, 1000], 0, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException && $exception->response->serverError()), throw: false);
        }

        try {
            $response = $request->post($this->url, [
                'apiKey' => $this->apiKey ?? throw NovaPoshtaException::notConfigured('NOVA_POSHTA_API_KEY'),
                'modelName' => $model,
                'calledMethod' => $method,
                'methodProperties' => $properties === [] ? (object) [] : $properties,
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('Nova Poshta is unreachable', ['method' => $name, 'error' => $exception->getMessage()]);

            throw NovaPoshtaException::unreachable($name, $exception->getMessage());
        }

        $body = $response->json();

        if (! $response->successful() || ! is_array($body)) {
            Log::warning('Nova Poshta answered with an error', ['method' => $name, 'status' => $response->status()]);

            throw NovaPoshtaException::unreachable($name, "HTTP {$response->status()}");
        }

        if (($body['success'] ?? false) !== true) {
            /** @var list<string> $errors */
            $errors = array_values(array_filter((array) ($body['errors'] ?? []), is_string(...)));
            Log::warning('Nova Poshta refused a request', [
                'method' => $name,
                'errors' => $errors,
                'error_codes' => $body['errorCodes'] ?? [],
            ]);

            throw NovaPoshtaException::refused($name, $errors);
        }

        /** @var list<array<string, mixed>> $data */
        $data = array_values(array_filter((array) ($body['data'] ?? []), is_array(...)));

        return $data;
    }

    /**
     * A PDF from the Nova Poshta cabinet: waybills, 100×100 labels or a
     * registry. Fetched here, so the API key never reaches the browser.
     *
     * @param  list<string>  $refs
     *
     * @throws NovaPoshtaException
     */
    public function printout(PrintForm $form, array $refs): string
    {
        $apiKey = $this->apiKey ?? throw NovaPoshtaException::notConfigured('NOVA_POSHTA_API_KEY');
        $url = 'https://my.novaposhta.ua/'.$form->path().'/'.implode(',', $refs).'/type/pdf/apiKey/'.$apiKey;

        try {
            $response = Http::connectTimeout(5)->timeout($this->timeout)->get($url);
        } catch (ConnectionException $exception) {
            throw NovaPoshtaException::unreachable($form->name, $exception->getMessage());
        }

        if (! $response->successful() || ! str_starts_with($response->body(), '%PDF')) {
            Log::warning('Nova Poshta did not return a PDF', ['form' => $form->name, 'status' => $response->status()]);

            throw NovaPoshtaException::unreachable($form->name, 'не вдалося отримати PDF');
        }

        return $response->body();
    }

    /**
     * Directory lookups and calculations can be repeated safely.
     */
    protected static function isReading(string $method): bool
    {
        return str_starts_with($method, 'get') || str_starts_with($method, 'search');
    }
}
