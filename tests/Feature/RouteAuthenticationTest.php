<?php

namespace Tests\Feature;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteAuthenticationTest extends TestCase
{
    private const PUBLIC_URIS = [
        '/',
        'up',
        'login',
        'forgot-password',
        'reset-password',
        'reset-password/{token}',
        'invite/{token}',
        'storage/{path}',
    ];

    public function test_every_non_public_route_requires_authentication(): void
    {
        $unprotected = collect(Route::getRoutes()->getRoutes())
            ->reject(fn (RoutingRoute $route) => in_array($route->uri(), self::PUBLIC_URIS, true))
            ->reject(fn (RoutingRoute $route) => $this->requiresAuthentication($route))
            ->map(fn (RoutingRoute $route) => implode('|', $route->methods()).' '.$route->uri())
            ->values()
            ->all();

        $this->assertSame([], $unprotected, 'Rotas sem middleware de autenticação: '.implode(', ', $unprotected));
    }

    private function requiresAuthentication(RoutingRoute $route): bool
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && ($middleware === 'auth' || str_starts_with($middleware, 'auth:'))) {
                return true;
            }
        }

        return false;
    }
}
