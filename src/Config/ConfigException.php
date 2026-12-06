<?php
/**
 * File: src/Config/ConfigException.php
 * Versione componente: 0.1.0 — Aggiornamento: 2026-12-04
 * Errori MyConfig minimali: mai eccezioni SQL, valori, credenziali o errori di trasporto.
 */
namespace MyVueFramework\Config;

final class ConfigException extends \Symfony\Component\HttpKernel\Exception\HttpException
{
    public function __construct(public readonly string $reason, public readonly int $httpStatus = 422, public readonly array $keys = [])
    {
        parent::__construct($httpStatus, 'MyConfig: '.$reason);
    }
}
