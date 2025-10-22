<?php

namespace OrganiseYou\OpenApi\Builder;

use OrganiseYou\OpenApi\OpenApiService;

class Path
{
    private array $operation = [];

    public function __construct(
        private OpenApiService $service,
        private string $path
    ) {
    }

    public function method(string $method): self
    {
        $this->operation['method'] = strtoupper($method);
        return $this;
    }

    public function summary(string $summary): self
    {
        $this->operation['summary'] = $summary;
        return $this;
    }

    public function description(string $description): self
    {
        $this->operation['description'] = $description;
        return $this;
    }

    public function tags(array $tags): self
    {
        $this->operation['tags'] = $tags;
        return $this;
    }

    public function parameters(array $parameters): self
    {
        $this->operation['parameters'] = $parameters;
        return $this;
    }

    public function requestBody(array $content, bool $required = true): self
    {
        $this->operation['requestBody'] = [
            'required' => $required,
            'content' => $content
        ];
        return $this;
    }

    public function response(?string $status, array $response): self
    {
        if (!isset($this->operation['responses'])) {
            $this->operation['responses'] = [];
        }

        if ($status === null) {
            $status = 'default';
        }
        
        $this->operation['responses'][(string)$status] = $response;
        return $this;
    }

    public function register(): OpenApiService
    {
        $method = $this->operation['method'] ?? 'GET';
        unset($this->operation['method']);

        $this->service->addPath($this->path, $method, $this->operation);
        return $this->service;
    }
}
