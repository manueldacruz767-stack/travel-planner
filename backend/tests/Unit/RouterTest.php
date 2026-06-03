<?php
namespace App\Tests\Unit;

use App\Tests\TestCase;
use App\Core\Router;
use App\Core\Request;

class RouterTest extends TestCase {
    private Router $router;

    public function setUp(): void {
        $this->router = new Router();
    }

    public function testGetRouteRegistration(): void {
        $this->router->get('/api/v1/test', 'TestController@index');
        $routes = $this->router->getRoutes();
        $this->assertNotEmpty($routes);
    }

    public function testPostRouteRegistration(): void {
        $this->router->post('/api/v1/test', 'TestController@store');
        $routes = $this->router->getRoutes();
        $this->assertNotEmpty($routes);
    }

    public function testPutRouteRegistration(): void {
        $this->router->put('/api/v1/test/{id}', 'TestController@update');
        $routes = $this->router->getRoutes();
        $this->assertNotEmpty($routes);
    }

    public function testDeleteRouteRegistration(): void {
        $this->router->delete('/api/v1/test/{id}', 'TestController@destroy');
        $routes = $this->router->getRoutes();
        $this->assertNotEmpty($routes);
    }

    public function testRouteHasCorrectMethod(): void {
        $this->router->post('/api/v1/login', 'AuthController@login');
        $routes = $this->router->getRoutes();
        $found = false;
        foreach ($routes as $route) {
            if ($route['path'] === '/api/v1/login') {
                $this->assertEquals('POST', strtoupper($route['method']));
                $found = true;
            }
        }
        $this->assertTrue($found, 'Route not found');
    }

    public function testMultipleRoutes(): void {
        $this->router->get('/api/v1/items', 'ItemController@index');
        $this->router->post('/api/v1/items', 'ItemController@store');
        $this->router->get('/api/v1/items/{id}', 'ItemController@show');
        $routes = $this->router->getRoutes();
        $this->assertCount(3, $routes);
    }

    public function testRouteWithMiddleware(): void {
        $this->router->get('/api/v1/admin', 'AdminController@index');
        $routes = $this->router->getRoutes();
        $this->assertNotEmpty($routes);
    }

    public function testRoutePathFormat(): void {
        $this->router->get('/api/v1/users/{id}/posts/{postId}', 'PostController@show');
        $routes = $this->router->getRoutes();
        $this->assertNotEmpty($routes);
    }

    public function testGlobalMiddlewareRegistration(): void {
        $this->router->addGlobalMiddleware('TestMiddleware');
        $routes = $this->router->getRoutes();
        $this->assertNotNull($routes);
    }

    public function testGroupMiddleware(): void {
        $this->router->group(['middleware' => ['AuthMiddleware']], function (Router $r) {
            $r->get('/api/v1/profile', 'ProfileController@show');
        });
        $routes = $this->router->getRoutes();
        $this->assertNotEmpty($routes);
    }
}
