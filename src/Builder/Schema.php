<?php

namespace OrganiseYou\OpenApi\Builder;

use OrganiseYou\OpenApi\OpenApiService;

class Schema
{
    private array $schema = [
        'type' => 'object',
        'properties' => []
    ];

    public function __construct(
        private OpenApiService $service,
        private string $name
    ) {
    }

    public function type(string $type): self
    {
        $this->schema['type'] = $type;
        return $this;
    }

    public function property(string $name, string $type, array $options = []): self
    {
        $this->schema['properties'][$name] = array_merge(['type' => $type], $options);
        return $this;
    }

    public function required(array $fields): self
    {
        $this->schema['required'] = $fields;
        return $this;
    }

    public function description(string $description): self
    {
        $this->schema['description'] = $description;
        return $this;
    }

    public function example(array $example): self
    {
        $this->schema['example'] = $example;
        return $this;
    }

    public function register(): OpenApiService
    {
        $this->service->addSchema($this->name, $this->schema);
        return $this->service;
    }
}
