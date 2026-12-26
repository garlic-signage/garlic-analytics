<?php
/*
  GarlicSignage: Open Source Digital Signage Stack

 Copyright (C) 2026 Nikolaos Sagiadinos <garlic@saghiadinos.de>
 This file is part of the GarlicSignage source code

 This program is free software: you can redistribute it and/or modify
 it under the terms of the GNU Affero General Public License, version 3,
 as published by the Free Software Foundation.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU Affero General Public License for more details.

 You should have received a copy of the GNU Affero General Public License
 along with this program.  If not, see <http://www.gnu.org/licenses/>.
*/
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Modules\Auth\ApiKeyMiddleware;
use App\Modules\ConnectLog\ConnectLogController;
use App\Modules\ConnectLog\ConnectLogGroupController;
use App\Modules\ConnectLog\ConnectLogQueryController;
use App\Modules\ConnectLog\ConnectLogRawQueryController;
use App\Modules\EventLog\EventLogController;
use App\Modules\EventLog\EventLogExportController;
use App\Modules\EventLog\EventLogQueryController;
use App\Modules\PlayLog\PlayLogController;
use App\Modules\PlayLog\PlayLogExportController;
use App\Modules\PlayLog\PlayLogQueryController;
use App\Modules\PlayLog\PlayLogStatsController;
use App\Modules\PlayLog\PlayLogStatsGroupController;
use App\Modules\PlayLog\PlayLogStatsPeriodController;
use App\Modules\PlayLog\PlayLogStatsPeriodGroupController;
use App\Modules\PlayLog\PlayLogStatsPlayerGroupController;
use App\Modules\SystemLog\SystemLogController;
use App\Modules\SystemLog\SystemLogExportController;
use App\Modules\SystemLog\SystemLogQueryController;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void
{
    $app->get('/v1/health', function (Request $request, Response $response)
    {
        $response->getBody()->write(json_encode(['status' => 'ok'], JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json');
    });

    // everything else under /v1 needs an API key
    $app->group('/v1', function (RouteCollectorProxy $group): void
    {
        $group->post('/playlog', [PlayLogController::class, 'ingest']);
        $group->get('/playlog', [PlayLogQueryController::class, 'list']);
        $group->get('/playlog/export', [PlayLogExportController::class, 'export']);
        $group->get('/playlog/stats', [PlayLogStatsController::class, 'list']);
        $group->get('/playlog/stats/period', [PlayLogStatsPeriodController::class, 'list']);
        // the query of a group of players: a POST because the list of IDs can be too long for a URL, it only reads
        $group->post('/playlog/stats/group', [PlayLogStatsGroupController::class, 'list'])->setArgument('scope', 'read');
        $group->post('/playlog/stats/group/period', [PlayLogStatsPeriodGroupController::class, 'list'])->setArgument('scope', 'read');
        $group->post('/playlog/stats/group/player', [PlayLogStatsPlayerGroupController::class, 'list'])->setArgument('scope', 'read');
        $group->post('/eventlog', [EventLogController::class, 'ingest']);
        $group->get('/eventlog', [EventLogQueryController::class, 'list']);
        $group->get('/eventlog/export', [EventLogExportController::class, 'export']);
        $group->post('/systemlog', [SystemLogController::class, 'ingest']);
        $group->get('/systemlog', [SystemLogQueryController::class, 'list']);
        $group->get('/systemlog/export', [SystemLogExportController::class, 'export']);
        $group->post('/connectlog', [ConnectLogController::class, 'ingest']);
        $group->get('/connectlog', [ConnectLogQueryController::class, 'list']);
        $group->get('/connectlog/raw', [ConnectLogRawQueryController::class, 'list']);
        $group->post('/connectlog/group', [ConnectLogGroupController::class, 'list'])->setArgument('scope', 'read');
    })->add(ApiKeyMiddleware::class);
};