<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\City;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class RoutePlanner
{
    public function __construct(
        private HttpClientInterface $http,
        private CacheItemPoolInterface $cache,
        #[Autowire('%env(NOMINATIM_URL)%')] private string $nominatimUrl,
        #[Autowire('%env(OSRM_URL)%')] private string $osrmUrl,
        #[Autowire('%env(API_USER_AGENT)%')] private string $userAgent,
        #[Autowire('%kernel.project_dir%/var/api')] private string $rateDirectory,
    ) {
    }

    /** Explicit city search only: no autocomplete, no personal addresses. */
    public function geocode(string $city): ?array
    {
        $city = trim($city);
        if (mb_strlen($city) < 2 || mb_strlen($city) > 100) {
            throw new \DomainException('Nom de ville invalide.');
        }
        $key = 'geocode.'.hash('sha256', mb_strtolower($city));

        return $this->cached($key, function () use ($city) {
            $data = $this->request('nominatim', rtrim($this->nominatimUrl, '/').'/search', ['q' => $city, 'countrycodes' => 'ma', 'format' => 'jsonv2', 'limit' => 1]);
            if (!isset($data[0]['lat'],$data[0]['lon']) || !is_numeric($data[0]['lat']) || !is_numeric($data[0]['lon'])) {
                return null;
            }
            $lat = (float) $data[0]['lat'];
            $lon = (float) $data[0]['lon'];
            if (!is_finite($lat) || !is_finite($lon) || $lat < 20 || $lat > 37 || $lon < -18 || $lon > 0) {
                return null;
            }

            return ['latitude' => (string) $lat, 'longitude' => (string) $lon];
        });
    }

    /** @param list<City> $cities */
    public function plan(array $cities): array
    {
        if (count($cities) < 2 || count($cities) > 8) {
            throw new \DomainException('Un trajet comporte de 2 à 8 étapes.');
        }
        $coordinates = implode(';', array_map(fn (City $c) => $c->longitude.','.$c->latitude, $cities));
        $verified = $this->cached('route.'.hash('sha256', $coordinates), function () use ($coordinates, $cities) {
            $data = $this->request('osrm', rtrim($this->osrmUrl, '/').'/route/v1/driving/'.$coordinates, ['overview' => 'full', 'geometries' => 'geojson', 'steps' => 'false']);
            $r = $data['routes'][0] ?? null;
            if (($data['code'] ?? '') !== 'Ok' || !$r || count($r['legs'] ?? []) !== count($cities) - 1 || ($r['geometry']['type'] ?? '') !== 'LineString' || count($r['geometry']['coordinates'] ?? []) < 2 || count($r['geometry']['coordinates']) > 100000) {
                return null;
            }
            foreach ($r['geometry']['coordinates'] as $point) {
                if (!is_array($point) || count($point) < 2 || !is_numeric($point[0]) || !is_numeric($point[1]) || abs((float) $point[0]) > 180 || abs((float) $point[1]) > 90) {
                    return null;
                }
            }
            $legs = [];
            foreach ($r['legs'] as $leg) {
                if (!is_numeric($leg['distance'] ?? null) || !is_numeric($leg['duration'] ?? null) || $leg['distance'] <= 0 || $leg['distance'] > 5000000 || $leg['duration'] <= 0 || $leg['duration'] > 604800) {
                    return null;
                }
                $legs[] = ['distance' => (int) round($leg['distance']), 'duration' => (int) round($leg['duration'])];
            }

            return ['source' => 'osrm', 'legs' => $legs, 'geometry' => $r['geometry']];
        });
        if ($verified) {
            return $verified;
        }
        $legs = [];
        for ($i = 0; $i < count($cities) - 1; ++$i) {
            $a = $cities[$i];
            $b = $cities[$i + 1];
            $lat1 = deg2rad((float) $a->latitude);
            $lat2 = deg2rad((float) $b->latitude);
            $h = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(deg2rad((float) $b->longitude - (float) $a->longitude) / 2) ** 2;
            $distance = (int) round(6371000 * 2 * asin(min(1, sqrt($h))) * 1.3);
            $legs[] = ['distance' => $distance, 'duration' => (int) round($distance / 20)];
        }

        return ['source' => 'estimate', 'legs' => $legs, 'geometry' => null];
    }

    public function suggestedPrice(int $meters): int
    {
        return max(100, (int) round($meters * 0.045));
    }

    private function cached(string $key, callable $fetch): ?array
    {
        $item = $this->cache->getItem($key);
        if ($item->isHit()) {
            return $item->get();
        }
        try {
            $result = $fetch();
        } catch (\Throwable) {
            $result = null;
        }
        $item->set($result)->expiresAfter($result ? 2592000 : 60);
        $this->cache->save($item);

        return $result;
    }

    private function request(string $service, string $url, array $query): array
    {
        if (!is_dir($this->rateDirectory)) {
            @mkdir($this->rateDirectory, 0770, true);
        }
        $handle = fopen($this->rateDirectory.'/'.$service.'.lock', 'c+');
        if (!$handle || !flock($handle, LOCK_EX)) {
            throw new \RuntimeException('API limiter unavailable');
        }
        try {
            $last = (float) stream_get_contents($handle);
            $wait = 1.1 - (microtime(true) - $last);
            if ($wait > 0) {
                usleep((int) ($wait * 1000000));
            }
            $response = $this->http->request('GET', $url, ['query' => $query, 'headers' => ['User-Agent' => $this->userAgent, 'Accept' => 'application/json'], 'timeout' => 5, 'max_duration' => 8, 'max_redirects' => 0]);
            $body = $response->getContent();
            if (strlen($body) > 8000000) {
                throw new \RuntimeException('API response too large');
            }

            return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } finally {
            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, (string) microtime(true));
            fflush($handle);
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
