<?php

declare(strict_types=1);

namespace Domain\Monitoring\Application\UseCases;

use Domain\Monitoring\Application\DTOs\CheckResultDTO;
use Domain\Monitoring\Domain\MonitorRepository;
use Domain\Shared\Domain\Uuid;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class PerformJsonSchemaCheckUseCase
{
    public function __construct(
        private readonly MonitorRepository $monitorRepository
    ) {
    }

    public function execute(string $monitorId): CheckResultDTO
    {
        $monitor = $this->monitorRepository->findById(Uuid::generate($monitorId));
        if (!$monitor) {
            throw new \InvalidArgumentException('Monitor not found');
        }

        $target = $monitor->target();
        $config = $monitor->config ?? [];
        
        $schema = $config['json_schema'] ?? null;
        $expectedStatusCodes = $config['expected_status_codes'] ?? [200];
        $requiredFields = $config['required_fields'] ?? [];
        $fieldValidations = $config['field_validations'] ?? [];
        $maxResponseSize = $config['max_response_size'] ?? 10485760; // 10MB default
        
        if (empty($schema) && empty($requiredFields)) {
            return new CheckResultDTO(
                $monitorId,
                'failure',
                0,
                null,
                "JSON schema or required fields not configured for monitor"
            );
        }

        $startTime = microtime(true);
        
        try {
            $client = new Client([
                'timeout' => $monitor->timeoutSeconds(),
                'allow_redirects' => true,
                'headers' => $this->buildHeaders($config),
            ]);

            $method = $config['http_method'] ?? 'GET';
            $requestBody = $config['request_body'] ?? null;
            
            $options = [];
            if ($requestBody && in_array($method, ['POST', 'PUT', 'PATCH'])) {
                $options['json'] = json_decode($requestBody, true) ?? $requestBody;
            }

            $response = $client->request($method, $target, $options);
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            $httpStatusCode = $response->getStatusCode();
            
            // Check HTTP status code first
            if (!in_array($httpStatusCode, $expectedStatusCodes)) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    $httpStatusCode,
                    "Unexpected HTTP status code: {$httpStatusCode}. Expected: " . implode(', ', $expectedStatusCodes),
                    [
                        'expected_status_codes' => $expectedStatusCodes,
                        'actual_status_code' => $httpStatusCode,
                    ]
                );
            }

            $body = (string) $response->getBody();
            
            // Check response size
            if (strlen($body) > $maxResponseSize) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    $httpStatusCode,
                    "Response size (" . strlen($body) . " bytes) exceeds maximum allowed ({$maxResponseSize} bytes)"
                );
            }

            // Parse JSON
            $jsonData = json_decode($body, true);
            $jsonError = json_last_error();
            
            if ($jsonError !== JSON_ERROR_NONE) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    $httpStatusCode,
                    "Invalid JSON response: " . json_last_error_msg(),
                    [
                        'json_error' => json_last_error_msg(),
                        'response_preview' => substr($body, 0, 500),
                    ]
                );
            }

            // Validate required fields
            $missingFields = [];
            foreach ($requiredFields as $field) {
                if (!$this->fieldExists($jsonData, $field)) {
                    $missingFields[] = $field;
                }
            }

            if (!empty($missingFields)) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    $httpStatusCode,
                    "Required fields missing in response: " . implode(', ', $missingFields),
                    [
                        'missing_fields' => $missingFields,
                        'available_fields' => $this->getTopLevelFields($jsonData),
                    ]
                );
            }

            // Validate field types/values
            $validationErrors = [];
            foreach ($fieldValidations as $validation) {
                $field = $validation['field'] ?? '';
                $rule = $validation['rule'] ?? '';
                $expected = $validation['expected'] ?? null;
                
                $error = $this->validateField($jsonData, $field, $rule, $expected);
                if ($error) {
                    $validationErrors[] = $error;
                }
            }

            if (!empty($validationErrors)) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    $httpStatusCode,
                    "Field validation failed: " . implode('; ', $validationErrors),
                    [
                        'validation_errors' => $validationErrors,
                    ]
                );
            }

            // Validate against JSON Schema if provided
            if (!empty($schema)) {
                $schemaValidation = $this->validateJsonSchema($jsonData, $schema);
                
                if (!$schemaValidation['valid']) {
                    return new CheckResultDTO(
                        $monitorId,
                        'failure',
                        $responseTimeMs,
                        $httpStatusCode,
                        "JSON Schema validation failed: " . implode(', ', $schemaValidation['errors']),
                        [
                            'schema_errors' => $schemaValidation['errors'],
                        ]
                    );
                }
            }

            // Success
            $metadata = [
                'http_status' => $httpStatusCode,
                'response_size_bytes' => strlen($body),
                'json_elements_count' => is_array($jsonData) ? count($jsonData) : 1,
                'required_fields_found' => $requiredFields,
            ];

            // Add field extraction if configured
            if (!empty($config['extract_fields'])) {
                $metadata['extracted_values'] = [];
                foreach ($config['extract_fields'] as $extractField) {
                    $metadata['extracted_values'][$extractField] = $this->getFieldValue($jsonData, $extractField);
                }
            }

            return new CheckResultDTO(
                $monitorId,
                'success',
                $responseTimeMs,
                $httpStatusCode,
                null,
                $metadata
            );

        } catch (RequestException $e) {
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            
            return new CheckResultDTO(
                $monitorId,
                'failure',
                $responseTimeMs,
                $e->getResponse()?->getStatusCode(),
                "API request failed: {$e->getMessage()}"
            );
        } catch (\Exception $e) {
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            
            Log::error("JSON schema check failed", [
                'monitor_id' => $monitorId,
                'target' => $target,
                'error' => $e->getMessage()
            ]);
            
            return new CheckResultDTO(
                $monitorId,
                'failure',
                $responseTimeMs,
                null,
                "JSON schema check failed: {$e->getMessage()}"
            );
        }
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, string>
     */
    private function buildHeaders(array $config): array
    {
        $headers = [
            'Accept' => 'application/json',
            'User-Agent' => $config['user_agent'] ?? 'SiteMonitor/1.0 JSON Validator',
        ];

        if (!empty($config['auth_token'])) {
            $headers['Authorization'] = 'Bearer ' . $config['auth_token'];
        }

        if (!empty($config['api_key'])) {
            $headers['X-API-Key'] = $config['api_key'];
        }

        if (!empty($config['custom_headers'])) {
            foreach ($config['custom_headers'] as $header) {
                if (!empty($header['name']) && !empty($header['value'])) {
                    $headers[$header['name']] = $header['value'];
                }
            }
        }

        return $headers;
    }

    /**
     * @param array<string, mixed>|mixed $data
     */
    private function fieldExists($data, string $field): bool
    {
        // Support dot notation for nested fields
        $parts = explode('.', $field);
        $current = $data;

        foreach ($parts as $part) {
            if (is_array($current) && array_key_exists($part, $current)) {
                $current = $current[$part];
            } else {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed>|mixed $data
     * @return mixed
     */
    private function getFieldValue($data, string $field)
    {
        $parts = explode('.', $field);
        $current = $data;

        foreach ($parts as $part) {
            if (is_array($current) && array_key_exists($part, $current)) {
                $current = $current[$part];
            } else {
                return null;
            }
        }

        return $current;
    }

    /**
     * @param array<string, mixed>|mixed $data
     * @return array<string>
     */
    private function getTopLevelFields($data): array
    {
        if (!is_array($data)) {
            return [];
        }
        return array_keys($data);
    }

    /**
     * @param array<string, mixed> $data
     * @param string $field
     * @param string $rule
     * @param mixed $expected
     * @return string|null
     */
    private function validateField(array $data, string $field, string $rule, $expected): ?string
    {
        if (!$this->fieldExists($data, $field)) {
            return "Field '{$field}' does not exist";
        }

        $value = $this->getFieldValue($data, $field);

        return match ($rule) {
            'equals' => $value === $expected ? null : "Field '{$field}' expected '{$expected}', got '" . json_encode($value) . "'",
            'not_equals' => $value !== $expected ? null : "Field '{$field}' should not equal '{$expected}'",
            'contains' => str_contains((string) $value, (string) $expected) ? null : "Field '{$field}' does not contain '{$expected}'",
            'type' => gettype($value) === $expected ? null : "Field '{$field}' expected type '{$expected}', got '" . gettype($value) . "'",
            'min_length' => strlen((string) $value) >= $expected ? null : "Field '{$field}' length should be >= {$expected}",
            'max_length' => strlen((string) $value) <= $expected ? null : "Field '{$field}' length should be <= {$expected}",
            'min' => $value >= $expected ? null : "Field '{$field}' should be >= {$expected}",
            'max' => $value <= $expected ? null : "Field '{$field}' should be <= {$expected}",
            'regex' => preg_match('/' . $expected . '/', (string) $value) ? null : "Field '{$field}' does not match pattern '{$expected}'",
            'in' => in_array($value, (array) $expected, true) ? null : "Field '{$field}' should be one of: " . implode(', ', (array) $expected),
            default => "Unknown validation rule: {$rule}",
        };
    }

    /**
     * @param array<string, mixed>|mixed $data
     * @param array<string, mixed>|string $schema
     * @return array{valid: bool, errors: array<string>}
     */
    private function validateJsonSchema($data, $schema): array
    {
        // If schema is a string, decode it
        if (is_string($schema)) {
            $schema = json_decode($schema, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['valid' => false, 'errors' => ['Invalid JSON schema: ' . json_last_error_msg()]];
            }
        }

        $errors = [];
        
        // Basic schema validation (simplified implementation)
        // For production, use a proper JSON Schema validator like justinrainbow/json-schema
        
        if (isset($schema['type'])) {
            $dataType = $this->getJsonType($data);
            if ($schema['type'] !== $dataType) {
                $errors[] = "Expected type '{$schema['type']}', got '{$dataType}'";
            }
        }

        if (isset($schema['required']) && is_array($data)) {
            foreach ($schema['required'] as $requiredField) {
                if (!array_key_exists($requiredField, $data)) {
                    $errors[] = "Required property '{$requiredField}' is missing";
                }
            }
        }

        if (isset($schema['properties']) && is_array($data)) {
            foreach ($schema['properties'] as $propName => $propSchema) {
                if (isset($data[$propName])) {
                    $propValidation = $this->validateJsonSchema($data[$propName], $propSchema);
                    if (!$propValidation['valid']) {
                        foreach ($propValidation['errors'] as $error) {
                            $errors[] = "Property '{$propName}': {$error}";
                        }
                    }
                }
            }
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    /**
     * @param mixed $value
     */
    private function getJsonType($value): string
    {
        return match (gettype($value)) {
            'boolean' => 'boolean',
            'integer' => 'integer',
            'double' => 'number',
            'string' => 'string',
            'array' => 'array',
            'object', 'NULL' => 'object',
            default => 'unknown',
        };
    }
}
