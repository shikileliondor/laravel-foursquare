<?php

namespace App\Http\Middleware;

use App\Support\PublicCache;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Sert les lectures publiques depuis PublicCache. Placé avant la limitation de
 * débit (bootstrap/app.php) : une réponse en cache ne coûte ni requête SQL ni
 * compteur, ce qui absorbe les pics d'ouverture de l'application.
 */
class CachePublicResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        // Les recherches libres et les listes d'identifiants (une par
        // téléphone) varient trop pour qu'un cache serve.
        if (! $request->isMethod('GET') || $request->filled('search') || $request->has('ids')) {
            return $next($request);
        }

        // Cache indisponible (droits du dossier, base) : on répond sans cache
        // plutôt que de faire échouer l'API publique.
        try {
            $store = PublicCache::store();
            $key = PublicCache::key($request);
            $version = PublicCache::version();
            $cached = $store->get($key);
        } catch (Throwable $e) {
            report($e);

            return $next($request);
        }

        if (is_array($cached) && ($cached['version'] ?? null) === $version && is_string($cached['body'] ?? null)) {
            return self::notShared(new JsonResponse($cached['body'], 200, ['X-Cache' => 'HIT'], json: true));
        }

        $response = $next($request);
        $body = $response->getContent();

        if ($response instanceof JsonResponse && $response->getStatusCode() === 200 && is_string($body)) {
            try {
                $store->put($key, ['version' => $version, 'body' => $body], PublicCache::ttl());
                $response->headers->set('X-Cache', 'MISS');
                self::notShared($response);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $response;
    }

    /**
     * Interdit au cache de l'hébergeur (Varnish chez LWS) de garder la
     * réponse : personne ne peut le vider quand le panel publie, et avec
     * « public, max-age » les téléphones recevaient l'ancienne copie pendant
     * tout le TTL, même en tirant pour recharger. Le cache ci-dessus, lui,
     * est vidé à chaque modification et évite déjà la base de données.
     */
    private static function notShared(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-cache, private');

        return $response;
    }
}
