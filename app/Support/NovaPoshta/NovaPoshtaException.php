<?php

namespace App\Support\NovaPoshta;

use RuntimeException;

/**
 * Nova Poshta refused a request or could not be reached. The message is
 * Nova Poshta's own error text, fit to show a manager.
 */
class NovaPoshtaException extends RuntimeException
{
    /**
     * @param  list<string>  $errors
     */
    public static function refused(string $method, array $errors): self
    {
        $details = $errors === [] ? 'невідома помилка' : implode('; ', $errors);

        return new self("Нова пошта ({$method}): {$details}");
    }

    public static function unreachable(string $method, string $reason): self
    {
        return new self("Нова пошта недоступна ({$method}): {$reason}");
    }

    public static function notConfigured(string $setting): self
    {
        return new self("Нова пошта не налаштована: заповніть {$setting} у .env (php artisan np:sender).");
    }
}
