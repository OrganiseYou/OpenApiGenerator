<?php

use OrganiseYou\OpenApi\OpenApiService;
use PHPUnit\Framework\TestCase;

class OpenApiServiceTest extends TestCase
{
    private OpenApiService $service;

    protected function setUp(): void
    {
        $this->service = new OpenApiService(
            title: 'Test API',
            version: '1.0.0',
            description: 'Test Description',
            basePath: '/api'
        );
    }

    public function testServiceInitializesWithCorrectSpec(): void
    {
        $spec = $this->service->generate();

        $this->assertEquals('3.0.0', $spec['openapi']);
        $this->assertEquals('Test API', $spec['info']['title']);
        $this->assertEquals('1.0.0', $spec['info']['version']);
        $this->assertEquals('Test Description', $spec['info']['description']);
    }

    public function testServiceInitializesWithDefaultValues(): void
    {
        $service = new OpenApiService();
        $spec = $service->generate();

        $this->assertEquals('API Documentation', $spec['info']['title']);
        $this->assertEquals('1.0.0', $spec['info']['version']);
        $this->assertEquals('/api', $spec['servers'][0]['url']);
    }

    public function testAddPathCreatesEndpoint(): void
    {
        $operation = [
            'summary' => 'Get users',
            'responses' => ['200' => ['description' => 'Success']]
        ];

        $this->service->addPath('/users', 'GET', $operation);
        $spec = $this->service->generate();

        $this->assertArrayHasKey('paths', $spec);
        $this->assertArrayHasKey('/users', $spec['paths']);
        $this->assertArrayHasKey('get', $spec['paths']['/users']);
        $this->assertEquals('Get users', $spec['paths']['/users']['get']['summary']);
    }

    public function testAddPathNormalizesHttpMethod(): void
    {
        $operation = ['responses' => []];

        $this->service->addPath('/users', 'post', $operation);
        $spec = $this->service->generate();

        $this->assertArrayHasKey('post', $spec['paths']['/users']);
    }

    public function testAddPathSupportsMultipleMethodsSamePath(): void
    {
        $getOp = ['summary' => 'List', 'responses' => []];
        $postOp = ['summary' => 'Create', 'responses' => []];

        $this->service->addPath('/users', 'GET', $getOp);
        $this->service->addPath('/users', 'POST', $postOp);

        $spec = $this->service->generate();

        $this->assertArrayHasKey('get', $spec['paths']['/users']);
        $this->assertArrayHasKey('post', $spec['paths']['/users']);
        $this->assertEquals('List', $spec['paths']['/users']['get']['summary']);
        $this->assertEquals('Create', $spec['paths']['/users']['post']['summary']);
    }

    public function testAddSchemaCreatesComponent(): void
    {
        $schema = [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'integer'],
                'name' => ['type' => 'string']
            ]
        ];

        $this->service->addSchema('User', $schema);
        $spec = $this->service->generate();

        $this->assertArrayHasKey('components', $spec);
        $this->assertArrayHasKey('schemas', $spec['components']);
        $this->assertArrayHasKey('User', $spec['components']['schemas']);
        $this->assertEquals('object', $spec['components']['schemas']['User']['type']);
    }

    public function testAddResponseCreatesResponseComponent(): void
    {
        $response = [
            'description' => 'Not found',
            'content' => [
                'application/json' => [
                    'schema' => ['type' => 'object']
                ]
            ]
        ];

        $this->service->addResponse('NotFound', $response);
        $spec = $this->service->generate();

        $this->assertArrayHasKey('components', $spec);
        $this->assertArrayHasKey('responses', $spec['components']);
        $this->assertArrayHasKey('NotFound', $spec['components']['responses']);
    }

    public function testFluentInterfaceReturnsSelf(): void
    {
        $result = $this->service->addPath('/test', 'GET', []);

        $this->assertInstanceOf(OpenApiService::class, $result);
    }

    public function testPathBuilderCreatesEndpointWithFluentApi(): void
    {
        $this->service->path('/users')
            ->method('GET')
            ->summary('List users')
            ->description('Get all users')
            ->tags(['Users'])
            ->response(200, ['description' => 'Success'])
            ->register();

        $spec = $this->service->generate();
        $endpoint = $spec['paths']['/users']['get'];

        $this->assertEquals('List users', $endpoint['summary']);
        $this->assertEquals('Get all users', $endpoint['description']);
        $this->assertEquals(['Users'], $endpoint['tags']);
        $this->assertArrayHasKey('200', $endpoint['responses']);
    }

    public function testPathBuilderHandlesParameters(): void
    {
        $parameters = [
            [
                'name' => 'id',
                'in' => 'path',
                'required' => true,
                'schema' => ['type' => 'integer']
            ]
        ];

        $this->service->path('/users/{id}')
            ->method('GET')
            ->parameters($parameters)
            ->response(200, ['description' => 'Success'])
            ->register();

        $spec = $this->service->generate();
        $endpoint = $spec['paths']['/users/{id}']['get'];

        $this->assertCount(1, $endpoint['parameters']);
        $this->assertEquals('id', $endpoint['parameters'][0]['name']);
    }

    public function testPathBuilderHandlesRequestBody(): void
    {
        $requestBody = [
            'application/json' => [
                'schema' => ['$ref' => '#/components/schemas/User']
            ]
        ];

        $this->service->path('/users')
            ->method('POST')
            ->requestBody($requestBody, true)
            ->response(201, ['description' => 'Created'])
            ->register();

        $spec = $this->service->generate();
        $endpoint = $spec['paths']['/users']['post'];

        $this->assertArrayHasKey('requestBody', $endpoint);
        $this->assertTrue($endpoint['requestBody']['required']);
        $this->assertArrayHasKey('application/json', $endpoint['requestBody']['content']);
    }

    public function testPathBuilderMultipleResponses(): void
    {
        $this->service->path('/users/{id}')
            ->method('GET')
            ->response(200, ['description' => 'Success'])
            ->response(404, ['description' => 'Not found'])
            ->response(500, ['description' => 'Server error'])
            ->register();

        $spec = $this->service->generate();
        $responses = $spec['paths']['/users/{id}']['get']['responses'];

        $this->assertCount(3, $responses);
        $this->assertArrayHasKey('200', $responses);
        $this->assertArrayHasKey('404', $responses);
        $this->assertArrayHasKey('500', $responses);
    }

    public function testSchemaBuilderCreatesSchemaWithFluentApi(): void
    {
        $this->service->schema('Product')
            ->type('object')
            ->property('id', 'integer', ['description' => 'Product ID'])
            ->property('name', 'string', ['maxLength' => 255])
            ->property('price', 'number', ['format' => 'float'])
            ->required(['id', 'name', 'price'])
            ->description('A product')
            ->register();

        $spec = $this->service->generate();
        $schema = $spec['components']['schemas']['Product'];

        $this->assertEquals('object', $schema['type']);
        $this->assertCount(3, $schema['properties']);
        $this->assertEquals('integer', $schema['properties']['id']['type']);
        $this->assertEquals(['id', 'name', 'price'], $schema['required']);
        $this->assertEquals('A product', $schema['description']);
    }

    public function testSchemaBuilderWithExample(): void
    {
        $example = [
            'id' => 1,
            'name' => 'Test Product',
            'price' => 99.99
        ];

        $this->service->schema('Product')
            ->property('id', 'integer')
            ->property('name', 'string')
            ->property('price', 'number')
            ->example($example)
            ->register();

        $spec = $this->service->generate();
        $schema = $spec['components']['schemas']['Product'];

        $this->assertEquals($example, $schema['example']);
    }

    public function testToJsonReturnsValidJson(): void
    {
        $this->service->path('/users')
            ->method('GET')
            ->summary('List users')
            ->response(200, ['description' => 'Success'])
            ->register();

        $json = $this->service->toJson();

        $this->assertIsString($json);
        $decoded = json_decode($json, true);
        $this->assertIsArray($decoded);
        $this->assertEquals('3.0.0', $decoded['openapi']);
    }

    public function testGenerateExcludesEmptySections(): void
    {
        $spec = $this->service->generate();

        $this->assertArrayNotHasKey('paths', $spec);
        $this->assertArrayNotHasKey('components', $spec);
    }

    public function testComplexApiDocumentationFlow(): void
    {
        // Build complete API documentation
        $this->service
            ->schema('User')
            ->property('id', 'integer', ['description' => 'User ID'])
            ->property('name', 'string', ['maxLength' => 255])
            ->property('email', 'string', ['format' => 'email'])
            ->required(['id', 'name', 'email'])
            ->register()
            ->path('/users')
            ->method('GET')
            ->summary('List users')
            ->tags(['Users'])
            ->response(200, [
                'description' => 'List of users',
                'content' => [
                    'application/json' => [
                        'schema' => [
                            'type' => 'array',
                            'items' => ['$ref' => '#/components/schemas/User']
                        ]
                    ]
                ]
            ])
            ->register()
            ->path('/users')
            ->method('POST')
            ->summary('Create user')
            ->tags(['Users'])
            ->requestBody([
                'application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/User']
                ]
            ], true)
            ->response(201, [
                'description' => 'User created',
                'content' => [
                    'application/json' => [
                        'schema' => ['$ref' => '#/components/schemas/User']
                    ]
                ]
            ])
            ->register();

        $spec = $this->service->generate();

        // Verify complete spec
        $this->assertArrayHasKey('paths', $spec);
        $this->assertArrayHasKey('components', $spec);
        $this->assertCount(2, $spec['paths']['/users']);
        $this->assertArrayHasKey('User', $spec['components']['schemas']);
    }
}
