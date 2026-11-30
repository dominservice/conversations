<?php

namespace Dominservice\Conversations\Tests\Feature;

use Dominservice\Conversations\ConversationsServiceProvider;
use Dominservice\Conversations\GraphQL\GraphQLServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

class GraphQLIsolationTest extends TestCase
{
    private Application $application;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $source = getenv('CONVERSATIONS_SOURCE_PATH') ?: dirname(__DIR__, 2);
        require_once $source.'/src/ConversationsServiceProvider.php';
        require_once $source.'/src/GraphQL/GraphQLServiceProvider.php';

        $this->directory = sys_get_temp_dir().'/conversations-graphql-test-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/database/migrations', 0700, true);
        mkdir($this->directory.'/graphql', 0700, true);
        $this->application = new Application($this->directory);
        $this->application->instance('env', 'testing');
        $this->application->instance('files', new Filesystem);
        $this->application->instance('config', new Repository([
            'app' => ['locale' => 'en', 'fallback_locale' => 'en'],
            'conversations' => [
                'api' => ['enabled' => true, 'prefix' => 'api/conversations', 'middleware' => []],
                'web' => ['enabled' => true, 'prefix' => 'conversation', 'middleware' => [], 'route_name_prefix' => 'conversations.web.'],
            ],
            'lighthouse' => ['route' => ['uri' => '/application-graphql']],
        ]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->application);
    }

    protected function tearDown(): void
    {
        $this->application->flush();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        (new Filesystem)->deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_package_keeps_rest_routes_without_registering_its_graphql_adapter(): void
    {
        $this->application->register(ConversationsServiceProvider::class);
        $this->application->boot();

        $routes = $this->application['router']->getRoutes();
        $this->assertSame('conversations.messages.store', $routes->match(Request::create('/api/conversations/fixture/messages', 'POST'))->getName());
        $this->assertSame('conversations.web.index', $routes->match(Request::create('/conversation', 'GET'))->getName());
        $this->assertNull($this->application->getProvider(GraphQLServiceProvider::class));
        $this->assertDirectoryDoesNotExist($this->directory.'/graphql/conversations');
    }

    public function test_legacy_provider_does_not_create_or_modify_application_schema_files(): void
    {
        $schema = "type Query { applicationHealth: String }\n";
        file_put_contents($this->directory.'/graphql/schema.graphql', $schema);

        $this->application->register(GraphQLServiceProvider::class);
        $this->application->boot();

        $this->assertSame($schema, file_get_contents($this->directory.'/graphql/schema.graphql'));
        $this->assertDirectoryDoesNotExist($this->directory.'/graphql/conversations');
    }

    public function test_application_owned_graphql_route_and_configuration_are_preserved(): void
    {
        $configuration = $this->application['config']->get('lighthouse');
        $this->application['router']->post('/application-graphql', static fn () => ['data' => ['applicationHealth' => 'ok']]);
        $this->application->register(ConversationsServiceProvider::class);
        $this->application->boot();

        $response = $this->application['router']->dispatch(Request::create('/application-graphql', 'POST'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['data' => ['applicationHealth' => 'ok']], json_decode($response->getContent(), true));
        $this->assertSame($configuration, $this->application['config']->get('lighthouse'));
    }

    public function test_installing_the_rest_package_does_not_require_a_graphql_server(): void
    {
        $source = getenv('CONVERSATIONS_SOURCE_PATH') ?: dirname(__DIR__, 2);
        $manifest = json_decode(file_get_contents($source.'/composer.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertArrayNotHasKey('nuwave/lighthouse', $manifest['require']);
    }
}
