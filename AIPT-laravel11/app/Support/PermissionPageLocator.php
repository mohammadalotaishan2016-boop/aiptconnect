<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;
use ReflectionClass;
use ReflectionMethod;

/**
 * Picks the screen a permission opens: a GET page with no record id when one exists.
 */
class PermissionPageLocator
{
    /** @var array<string, array{url: string, path: string, image: ?string}>|null */
    private static ?array $catalog = null;

    /**
     * @param  iterable<int, string>  $permissionNames
     * @return array<string, array{url: string, path: string, image: ?string}>
     */
    public function pagesFor(iterable $permissionNames): array
    {
        $catalog = $this->catalog();
        $namedRoutes = $this->openNamedRoutes();
        $pages = [];

        foreach ($permissionNames as $name) {
            if (isset($catalog[$name])) {
                $pages[$name] = $catalog[$name];
                continue;
            }

            $path = $this->pathFromName((string) $name, $namedRoutes, $catalog);
            if ($path !== null) {
                $pages[$name] = $this->entry($path);
            }
        }

        return $pages;
    }

    /**
     * @return array<string, array{url: string, path: string, image: ?string}>
     */
    public function catalog(): array
    {
        if (self::$catalog !== null) {
            return self::$catalog;
        }

        $candidates = [];
        $this->collectFromRoutes($candidates);
        $this->collectFromControllers($candidates);
        $openByController = $this->openPagesByController();

        $best = [];
        foreach ($candidates as $permission => $routes) {
            $chosen = $this->choose($permission, $routes);
            if ($chosen === null) {
                $chosen = $this->controllerFallback($routes, $openByController);
            }
            if ($chosen !== null) {
                $best[$permission] = $chosen;
            }
        }

        $catalog = [];
        foreach ($best as $permission => $chosen) {
            $catalog[$permission] = $this->entry('/'.ltrim($chosen['uri'], '/'));
        }

        return self::$catalog = $catalog;
    }

    /**
     * @return array{url: string, path: string, image: ?string}
     */
    private function entry(string $path): array
    {
        $file = public_path('images/permission-pages/'.$this->imageName($path));

        return [
            'url' => url($path),
            'path' => $path,
            'image' => is_file($file) ? asset('images/permission-pages/'.$this->imageName($path)) : null,
        ];
    }

    /**
     * Parameter-free GET screens, one preferred page per controller.
     *
     * @return array<string, array{uri: string, method: string, action: string}>
     */
    private function openPagesByController(): array
    {
        $pages = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || str_contains($route->uri(), '{')) {
                continue;
            }
            $action = $route->getActionName();
            if (! str_contains($action, '@')) {
                continue;
            }
            $method = substr($action, strrpos($action, '@') + 1);
            if ($this->isActionOnly($method)) {
                continue;
            }
            $class = substr($action, 0, strrpos($action, '@'));
            $candidate = ['uri' => $route->uri(), 'method' => $method, 'action' => $action];
            if (! isset($pages[$class]) || $this->score('list', $candidate) > $this->score('list', $pages[$class])) {
                $pages[$class] = $candidate;
            }
        }

        return $pages;
    }

    /**
     * @param  array<int, array{uri: string, method: string, action: string}>  $routes
     * @param  array<string, array{uri: string, method: string, action: string}>  $openByController
     * @return array{uri: string, method: string, action: string}|null
     */
    private function controllerFallback(array $routes, array $openByController): ?array
    {
        foreach ($routes as $route) {
            $action = $route['action'];
            if (! str_contains($action, '@')) {
                continue;
            }
            $class = substr($action, 0, strrpos($action, '@'));
            if (isset($openByController[$class])) {
                return $openByController[$class];
            }
        }

        return null;
    }

    /**
     * @return array<string, string> route name => uri
     */
    private function openNamedRoutes(): array
    {
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! is_string($name) || $name === '') {
                continue;
            }
            if (! in_array('GET', $route->methods(), true) || str_contains($route->uri(), '{')) {
                continue;
            }
            $action = $route->getActionName();
            $method = str_contains($action, '@') ? substr($action, strrpos($action, '@') + 1) : $action;
            if ($this->isActionOnly($method)) {
                continue;
            }
            $routes[$name] = $route->uri();
        }

        return $routes;
    }

    /**
     * @param  array<string, string>  $namedRoutes
     * @param  array<string, array{url: string, path: string, image: ?string}>  $catalog
     */
    private function pathFromName(string $permission, array $namedRoutes, array $catalog): ?string
    {
        $aliases = [
            'access-to-applicants' => 'applicant-list',
            'access-to-associates' => 'associate-list',
            'access-to-clients' => 'client-list',
        ];
        if (isset($aliases[$permission], $catalog[$aliases[$permission]])) {
            return $catalog[$aliases[$permission]]['path'];
        }

        $names = [$permission];
        foreach (['.view', '.show', '.list', '.delete', '.edit', '.create', '.restore', '.export', '.download', '.import', '.manage', '.process', '.reports'] as $suffix) {
            if (! str_ends_with($permission, $suffix)) {
                continue;
            }
            $stem = substr($permission, 0, -strlen($suffix));
            if ($suffix === '.create') {
                array_unshift($names, $stem.'.create');
            }
            $names[] = $stem.'.index';
            $names[] = $stem.'.dashboard';
            $names[] = $stem;
        }

        foreach ($names as $name) {
            if (isset($namedRoutes[$name])) {
                return '/'.ltrim($namedRoutes[$name], '/');
            }
        }

        foreach (['.delete', '.edit', '.create', '.restore', '.export', '.download', '.import', '-delete', '-edit', '-create', '-restore'] as $suffix) {
            if (! str_ends_with($permission, $suffix)) {
                continue;
            }
            $stem = substr($permission, 0, -strlen($suffix));
            foreach ([$stem.'.view', $stem.'.list', $stem.'-list', $stem.'-view', $stem.'.show', $stem.'.index', $stem] as $sibling) {
                if (isset($catalog[$sibling])) {
                    return $catalog[$sibling]['path'];
                }
            }
            foreach ($catalog as $key => $page) {
                if ($key === $stem || str_starts_with($key, $stem.'.') || str_starts_with($key, $stem.'-')) {
                    return $page['path'];
                }
            }
        }

        if (str_contains($permission, '.')) {
            $parts = explode('.', $permission);
            while (count($parts) > 1) {
                array_pop($parts);
                $stem = implode('.', $parts);
                foreach ([$stem.'.index', $stem.'.dashboard', $stem, $stem.'.create'] as $name) {
                    if (isset($namedRoutes[$name])) {
                        return '/'.ltrim($namedRoutes[$name], '/');
                    }
                }
            }
        }

        if (str_contains($permission, '-')) {
            $parts = explode('-', $permission);
            $module = strtolower($parts[0]);
            $resource = strtolower($parts[1] ?? '');
            $preferred = null;
            foreach ($namedRoutes as $name => $uri) {
                $haystack = strtolower($name.' '.$uri);
                if (! str_contains($haystack, $module) || ($resource !== '' && ! str_contains($haystack, $resource))) {
                    continue;
                }
                $path = '/'.ltrim($uri, '/');
                if ($preferred === null || str_contains(strtolower($name), 'index') || str_contains(strtolower($name), 'dashboard')) {
                    $preferred = $path;
                    if (str_ends_with(strtolower($name), '.index') || str_ends_with(strtolower($name), '.dashboard')) {
                        return $path;
                    }
                }
            }
            if ($preferred !== null) {
                return $preferred;
            }
        }

        return null;
    }

    /**
     * @param  array<string, array<int, array{uri: string, method: string, action: string}>>  $candidates
     */
    private function collectFromRoutes(array &$candidates): void
    {
        foreach (Route::getRoutes() as $route) {
            $permissions = [];
            foreach ($route->middleware() as $middleware) {
                $permissions = array_merge($permissions, $this->permissionsFromMiddleware((string) $middleware));
            }
            if ($permissions === []) {
                continue;
            }

            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }

            $action = $route->getActionName();
            $method = str_contains($action, '@') ? substr($action, strrpos($action, '@') + 1) : $action;
            foreach ($permissions as $permission) {
                $candidates[$permission][] = [
                    'uri' => $route->uri(),
                    'method' => $method,
                    'action' => $action,
                ];
            }
        }
    }

    /**
     * Controller constructors declare permission middleware that route:list does not repeat.
     *
     * @param  array<string, array<int, array{uri: string, method: string, action: string}>>  $candidates
     */
    private function collectFromControllers(array &$candidates): void
    {
        $routesByAction = [];
        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if (! str_contains($action, '@')) {
                continue;
            }
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $routesByAction[$action][] = $route->uri();
        }

        $controllers = [];
        foreach (array_keys($routesByAction) as $action) {
            $controllers[substr($action, 0, strrpos($action, '@'))] = true;
        }

        foreach (array_keys($controllers) as $class) {
            if (! class_exists($class)) {
                continue;
            }
            $rules = $this->constructorRules($class);
            if ($rules === []) {
                continue;
            }

            $publicMethods = [];
            foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $reflectionMethod) {
                if ($reflectionMethod->class === $class && $reflectionMethod->name !== '__construct') {
                    $publicMethods[] = $reflectionMethod->name;
                }
            }

            foreach ($rules as $rule) {
                $methods = $rule['methods'] ?? $publicMethods;
                foreach ($methods as $method) {
                    $action = $class.'@'.$method;
                    foreach ($routesByAction[$action] ?? [] as $uri) {
                        foreach ($rule['permissions'] as $permission) {
                            $candidates[$permission][] = [
                                'uri' => $uri,
                                'method' => $method,
                                'action' => $action,
                            ];
                        }
                    }
                }
            }
        }
    }

    /**
     * @return array<int, array{permissions: array<int, string>, methods: array<int, string>|null}>
     */
    private function constructorRules(string $class): array
    {
        $file = (new ReflectionClass($class))->getFileName();
        if (! is_string($file) || ! is_file($file)) {
            return [];
        }

        $source = file_get_contents($file);
        if (! is_string($source) || ! preg_match('/function\s+__construct\s*\([^)]*\)\s*\{/', $source, $match, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $start = $match[0][1] + strlen($match[0][0]);
        $body = $this->balancedBody(substr($source, $start));
        if (! preg_match_all("/middleware\(\s*'permission:([^']+)'(.*?)\)\s*;/s", $body, $calls, PREG_SET_ORDER)) {
            return [];
        }

        $rules = [];
        foreach ($calls as $call) {
            $permissions = array_values(array_filter(array_map('trim', explode('|', $call[1]))));
            $methods = null;
            if (preg_match("/'only'\s*=>\s*\[(.*?)\]/s", $call[2], $only) && preg_match_all("/['\"]([^'\"]+)['\"]/", $only[1], $names)) {
                $methods = $names[1];
            }
            $rules[] = ['permissions' => $permissions, 'methods' => $methods];
        }

        return $rules;
    }

    private function balancedBody(string $afterBrace): string
    {
        $depth = 1;
        $length = strlen($afterBrace);
        for ($i = 0; $i < $length; $i++) {
            if ($afterBrace[$i] === '{') {
                $depth++;
            } elseif ($afterBrace[$i] === '}') {
                $depth--;
                if ($depth === 0) {
                    return substr($afterBrace, 0, $i);
                }
            }
        }

        return $afterBrace;
    }

    /**
     * @return array<int, string>
     */
    private function permissionsFromMiddleware(string $middleware): array
    {
        if (str_starts_with($middleware, 'permission:')) {
            $names = substr($middleware, strlen('permission:'));
        } elseif (str_contains($middleware, 'PermissionMiddleware:')) {
            $names = substr($middleware, strpos($middleware, 'PermissionMiddleware:') + strlen('PermissionMiddleware:'));
        } else {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode('|', $names))));
    }

    /**
     * @param  array<int, array{uri: string, method: string, action: string}>  $routes
     * @return array{uri: string, method: string, action: string}|null
     */
    private function choose(string $permission, array $routes): ?array
    {
        $best = null;
        $bestScore = 0;
        $seen = [];

        foreach ($routes as $route) {
            $key = $route['uri'].'@'.$route['method'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            if ($this->isActionOnly($route['method']) || str_contains($route['uri'], '{')) {
                continue;
            }

            $score = $this->score($permission, $route);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $route;
            }
        }

        return $best;
    }

    private function isActionOnly(string $method): bool
    {
        $method = strtolower($method);
        $exact = [
            'destroy', 'delete', 'store', 'update', 'download', 'excel', 'pdf', 'print', 'upload',
            'sync', 'approve', 'reject', 'active', 'unactive', 'mark_read', 'toggle', 'restore',
            'publish', 'unpublish', 'pay', 'send',
        ];

        return in_array($method, $exact, true)
            || str_starts_with($method, 'download')
            || str_starts_with($method, 'export')
            || str_starts_with($method, 'ajax');
    }

    /**
     * @param  array{uri: string, method: string, action: string}  $route
     */
    private function score(string $permission, array $route): int
    {
        $method = strtolower($route['method']);
        $permission = strtolower($permission);
        $score = 100 - min(40, substr_count($route['uri'], '/'));

        if (in_array($method, ['index', 'home', 'dashboard', 'manage'], true)) {
            $score += 40;
        }
        if (str_contains($permission, 'create') && $method === 'create') {
            $score += 60;
        }
        if ((str_contains($permission, 'list') || str_contains($permission, 'view') || str_contains($permission, 'show'))
            && in_array($method, ['index', 'show', 'dashboard', 'home', 'manage'], true)) {
            $score += 30;
        }
        if (str_contains($permission, 'edit') && $method === 'edit') {
            $score += 40;
        }
        if (str_contains($permission, 'report') && str_contains($method, 'report')) {
            $score += 40;
        }
        if (in_array($method, ['index', 'create', 'edit', 'show', 'dashboard', 'home', 'manage'], true)) {
            $score += 10;
        }

        return $score;
    }

    public function imageName(string $path): string
    {
        return sha1($path).'.jpg';
    }
}
