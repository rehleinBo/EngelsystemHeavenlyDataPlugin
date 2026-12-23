<?php

declare(strict_types=1);

namespace HeavenlyData;

use Engelsystem\Controllers\Api\ApiController;
use Engelsystem\Http\Exceptions\HttpNotFound;
use Engelsystem\Http\Request;
use Engelsystem\Http\Response;
use Engelsystem\Models\User\User;

class Controller extends ApiController
{
    // This plugin uses its own permission checks
    public array $permissions = [];

    private function checkAuth(Request $request): void
    {
        $secret = $request->getHeaderLine('X-Heavenly-Data-Key');
        if (empty($secret) || $secret !== config('heavenly-data-api-key')) {
            throw new HttpNotFound();
        }
    }


    public function userInfoList(Request $request): Response
    {
        $this->checkAuth($request);
        $pageSize = config('heavenly-data-page-size', 100);
        if (!is_int($pageSize)) {
            $pageSize = 100;
        }
        $pageSize = abs($pageSize);

        $paginatedData = User::join('users_state', 'users_state.user_id', 'users.id')
            ->where('users_state.user_info', '!=', "")
            ->whereNotNull('users_state.user_info')
            ->orderBy('users.id')
            ->with('state')
            ->simplePaginate($pageSize)
            ->through(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'info' => $user->state->user_info,
                    'arrived' => $user->state->arrived,
                    'dect' => $user->state->dect,
                ];
            });

        return $this->response
            ->withContent(json_encode($paginatedData));
    }
}
