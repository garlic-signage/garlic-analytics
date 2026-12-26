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

namespace App\Framework\Query;

use App\Framework\Exceptions\DatabaseException;
use App\Framework\Exceptions\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Stream;

/**
 * GET /v1/<module>/export: all raw events of a player in a time range as CSV, in one answer. The modules extend it.
 *
 * 200 text/csv, 422 on invalid parameters, 500 if the database fails: nothing is sent before the file is complete.
 */
abstract readonly class ExportController
{
    /** what is larger than 8 MiB goes from the memory to a temporary file */
    private const string FILE = 'php://temp/maxmemory:8388608';

    public function __construct(
        private PageQueryValidator        $validator,
        private ExportRepositoryInterface $repository
    ) {}

    /**
     * @throws ValidationException
     * @throws DatabaseException
     */
    public function export(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $query = $this->validator->validate($request->getQueryParams());

        $file = fopen(self::FILE, 'w+');
        if ($file === false)
            throw new DatabaseException('The temporary file of the export can not be opened.');

        $this->repository->export($query, $file);
        rewind($file);

        return $response->withBody(new Stream($file))->withHeader('Content-Type', 'text/csv; charset=utf-8');
    }
}
