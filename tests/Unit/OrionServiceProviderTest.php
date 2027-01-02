<?php

namespace Orion\Tests\Unit;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Mockery;
use Orion\Facades\Orion;
use Orion\OrionServiceProvider;
use Orion\Tests\Unit\Stubs\PostsControllerStub;

class OrionServiceProviderTest extends TestCase
{
    /** @test */
    public function it_discovers_controllers_when_enabled_in_config()
    {
        $provider = Mockery::mock(OrionServiceProvider::class, [$this->app])->makePartial();
        $provider->shouldAllowMockingProtectedMethods();
        $provider->shouldReceive('discoverAndRegisterControllers')->once();

        config(['orion.route_discovery.enabled' => true]);

        $provider->boot();
    }

    /** @test */
    public function it_does_not_discover_controllers_when_disabled_in_config()
    {
        $provider = Mockery::mock(OrionServiceProvider::class, [$this->app])->makePartial();
        $provider->shouldAllowMockingProtectedMethods();
        $provider->shouldReceive('discoverAndRegisterControllers')->never();

        config(['orion.route_discovery.enabled' => false]);

        $provider->boot();
    }

    /** @test */
    public function it_converts_path_to_namespace_correctly()
    {
        $provider = new TestableOrionServiceProvider($this->app);

        $path = base_path('app/Http/Controllers/Api');
        $namespace = $provider->testPathToNamespace($path);

        $this->assertEquals('App\\Http\\Controllers\\Api', $namespace);
    }

    /** @test */
    public function it_registers_discovered_controllers()
    {
        $this->discoverStubControllers();

        $this->assertTrue(Route::has('discovered.posts.index'));
    }

    /** @test */
    public function it_skips_abstract_controllers()
    {
        $this->discoverStubControllers();

        $this->assertFalse(Route::has('discovered.base-apis.index'));
    }

    /** @test */
    public function it_skips_controllers_the_application_has_registered()
    {
        Orion::resource('articles', PostsControllerStub::class)->only(['index']);

        $this->discoverStubControllers();

        $this->assertTrue(Route::has('articles.index'));
        $this->assertFalse(Route::has('discovered.posts.index'));
    }

    /** @test */
    public function it_keeps_application_routes_ahead_of_discovered_ones()
    {
        $route = Route::get('discovered/posts', function () {});
        $exportRoute = Route::get('discovered/posts/export', [PostsControllerStub::class, 'export']);

        $this->discoverStubControllers();

        $this->assertSame($route, Route::getRoutes()->match(Request::create('discovered/posts')));
        $this->assertSame($exportRoute, Route::getRoutes()->match(Request::create('discovered/posts/export')));
        $this->assertTrue(Route::has('discovered.posts.show'));
    }

    protected function discoverStubControllers(): void
    {
        $provider = new class($this->app) extends OrionServiceProvider {
            protected function pathToNamespace(string $path): string
            {
                return 'Orion\\Tests\\Unit\\Stubs';
            }
        };

        config([
            'orion.route_discovery.enabled' => true,
            'orion.route_discovery.paths' => [__DIR__ . '/Stubs'],
            'orion.route_discovery.route_prefix' => 'discovered',
            'orion.route_discovery.route_name_prefix' => 'discovered',
        ]);

        $provider->boot();
    }
}

class TestableOrionServiceProvider extends OrionServiceProvider
{
    public function testPathToNamespace(string $path): string
    {
        return $this->pathToNamespace($path);
    }
}
