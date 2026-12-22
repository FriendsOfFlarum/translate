<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Translate\Api\Controller;

use Flarum\Http\RequestUtil;
use FoF\Translate\Usage\UsageReport;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Admin-only: `GET /api/fof-translate/usage?period=week|month|year`, a month by default.
 */
class ShowUsageController implements RequestHandlerInterface
{
    public function __construct(
        protected UsageReport $report,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertAdmin();

        $period = $request->getQueryParams()['period'] ?? null;

        return new JsonResponse(['data' => $this->report->for(is_string($period) ? $period : UsageReport::MONTH, $actor)]);
    }
}
