<?php

namespace App\Http\Middleware;

use App\Services\IMS\DocumentControlService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminOrDcCenter
{
    public function __construct(
        protected DocumentControlService $documentControlService
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->documentControlService->isDcCenterUser($request->user())) {
            abort(403, 'Akses hanya diperbolehkan untuk Admin atau DC Center.');
        }

        return $next($request);
    }
}
