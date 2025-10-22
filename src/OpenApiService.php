<?php

namespace OrganiseYou\OpenApi;

use OrganiseYou\OpenApi\Builder\Path;
use OrganiseYou\OpenApi\Builder\Schema;

class OpenApiService
{
    private array $spec = [];
    private array $paths = [];
    private array $schemas = [];
    private array $responses = [];

    public function __construct(
        private string $title = 'API Documentation',
        private string $version = '1.0.0',
        private string $description = '',
        private string $basePath = '/api'
    ) {
        $this->initializeSpec();
    }

    private function initializeSpec(): void
    {
        $this->spec = [
            'openapi' => '3.0.0',
            'info' => [
                'title' => $this->title,
                'version' => $this->version,
            ],
            'servers' => [
                [
                    'url' => $this->basePath,
                    'description' => 'API Server'
                ]
            ]
        ];

        if ($this->description) {
            $this->spec['info']['description'] = $this->description;
        }
    }

    public function addPath(string $path, string $method, array $operation): self
    {
        $method = strtolower($method);

        if (!isset($this->paths[$path])) {
            $this->paths[$path] = [];
        }

        $this->paths[$path][$method] = $operation;
        return $this;
    }

    public function addSchema(string $name, array $schema): self
    {
        $this->schemas[$name] = $schema;
        return $this;
    }

    public function addResponse(string $name, array $response): self
    {
        $this->responses[$name] = $response;
        return $this;
    }

    public function path(string $path): Path
    {
        return new Path($this, $path);
    }

    public function schema(string $name): Schema
    {
        return new Schema($this, $name);
    }

    public function generate(): array
    {
        $spec = $this->spec;

        if (!empty($this->paths)) {
            $spec['paths'] = $this->paths;
        }

        if (!empty($this->schemas)) {
            $spec['components']['schemas'] = $this->schemas;
        }

        if (!empty($this->responses)) {
            $spec['components']['responses'] = $this->responses;
        }

        return $spec;
    }

    public function toJson(int $flags = JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT): string
    {
        return json_encode($this->generate(), $flags);
    }
}
