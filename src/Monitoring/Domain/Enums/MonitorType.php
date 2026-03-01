<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Enums;

use Domain\Shared\Domain\Enum;

class MonitorType extends Enum
{
    public const HTTP = 'http';
    public const HTTPS = 'https';
    public const PING = 'ping';
    public const TCP = 'tcp';
    public const UDP = 'udp';
    public const DNS = 'dns';
    public const SSL = 'ssl';
    public const DOMAIN = 'domain';
    public const KEYWORD = 'keyword';
    public const JSON_SCHEMA = 'json_schema';

    public static function values(): array
    {
        return [
            self::HTTP, self::HTTPS, self::PING, self::TCP, self::UDP, 
            self::DNS, self::SSL, self::DOMAIN, self::KEYWORD, self::JSON_SCHEMA
        ];
    }

    public static function http(): self
    {
        return new self(self::HTTP);
    }

    public static function https(): self
    {
        return new self(self::HTTPS);
    }

    public static function ping(): self
    {
        return new self(self::PING);
    }

    public static function tcp(): self
    {
        return new self(self::TCP);
    }

    public static function udp(): self
    {
        return new self(self::UDP);
    }

    public static function dns(): self
    {
        return new self(self::DNS);
    }

    public static function ssl(): self
    {
        return new self(self::SSL);
    }

    public static function domain(): self
    {
        return new self(self::DOMAIN);
    }

    public static function keyword(): self
    {
        return new self(self::KEYWORD);
    }

    public static function jsonSchema(): self
    {
        return new self(self::JSON_SCHEMA);
    }

    public static function getDisplayName(string $type): string
    {
        return match ($type) {
            self::HTTP => 'HTTP',
            self::HTTPS => 'HTTPS',
            self::PING => 'Ping (ICMP)',
            self::TCP => 'TCP Port',
            self::UDP => 'UDP Port',
            self::DNS => 'DNS Lookup',
            self::SSL => 'SSL Certificate',
            self::DOMAIN => 'Domain Expiration',
            self::KEYWORD => 'Keyword/Content',
            self::JSON_SCHEMA => 'JSON Schema Validation',
            default => $type,
        };
    }

    public static function getDescription(string $type): string
    {
        return match ($type) {
            self::HTTP => 'Monitor HTTP endpoint availability and response',
            self::HTTPS => 'Monitor HTTPS endpoint with SSL validation',
            self::PING => 'Monitor host availability via ICMP ping',
            self::TCP => 'Monitor TCP port connectivity',
            self::UDP => 'Monitor UDP port connectivity',
            self::DNS => 'Monitor DNS resolution',
            self::SSL => 'Monitor SSL certificate validity and expiration',
            self::DOMAIN => 'Monitor domain registration expiration',
            self::KEYWORD => 'Monitor webpage for specific content/keywords',
            self::JSON_SCHEMA => 'Validate API responses against JSON schema',
            default => 'Monitor service availability',
        };
    }
}
