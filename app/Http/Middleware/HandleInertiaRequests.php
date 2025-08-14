<?php

namespace App\Http\Middleware;

use App\Models\Permission;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     * @var string
     */
    protected $rootView = 'admin.dashboard';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     * @param \Illuminate\Http\Request $request
     * @return string|null
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Defines the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function share(Request $request): array
    {

        $permissons = Permission::all();

        $menuSelected['selected'] = 0;
        $menuSelected['selected_parent'] = 0;
        $routeName = $request->route()->getName();

        $parts = explode(".", $routeName);
        if (count($parts) >= 3) {
            $routeName = sprintf("%s.%s.%s", $parts[0], $parts[1], $parts[2]);
        }

        foreach ($permissons as $v) {
            if ($v['name'] === $routeName) {
                $menuSelected['selected'] = $v['id'];
                $menuSelected['selected_parent'] = $v['pid'];
                break;
            }
        }

        return array_merge(parent::share($request), [
            'auth.user' => $request->user('admin')
                ? $request->user('admin')->only('id', 'name')
                : null,
            'flash' => [
                'message' => $request->session()->get('message')
            ],
            'query' => $request->query(),
            'menu' => build_tree($permissons),
            'menuSelected' => $menuSelected,
            'site_title' => ''
        ]);
    }
}
