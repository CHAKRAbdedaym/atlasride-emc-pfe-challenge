<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\City;
use App\Service\RoutePlanner;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class RoutePlannerTest extends TestCase
{
    private function planner(array $responses): RoutePlanner
    {
        return new RoutePlanner(new MockHttpClient($responses), new ArrayAdapter(), 'https://nominatim.test', 'https://osrm.test', 'AtlasRide-Test', sys_get_temp_dir().'/atlasride-api-test-'.bin2hex(random_bytes(5)));
    }

    private function cities(): array
    {
        $a = new City();
        $a->latitude = '30.4278';
        $a->longitude = '-9.5981';
        $b = new City();
        $b->latitude = '31.6295';
        $b->longitude = '-7.9811';

        return [$a, $b];
    }

    public function testVerifiedRouteAndExactPriceSuggestion(): void
    {
        $p = $this->planner([new MockResponse(json_encode(['code' => 'Ok', 'routes' => [['legs' => [['distance' => 250000, 'duration' => 11000]], 'geometry' => ['type' => 'LineString', 'coordinates' => [[-9.5, 30.4], [-7.9, 31.6]]]]]]))]);
        $r = $p->plan($this->cities());
        self::assertSame('osrm', $r['source']);
        self::assertSame(250000, $r['legs'][0]['distance']);
        self::assertSame(11250, $p->suggestedPrice(250000));
        self::assertSame($r, $p->plan($this->cities()));
    }

    public function testHttpFailureFallsBackWithExplicitSource(): void
    {
        $p = $this->planner([new MockResponse('unavailable', ['http_code' => 503])]);
        $r = $p->plan($this->cities());
        self::assertSame('estimate', $r['source']);
        self::assertNull($r['geometry']);
        self::assertGreaterThan(0, $r['legs'][0]['distance']);
    }

    public function testMalformedRouteIsNotReportedAsRoadDistance(): void
    {
        $p = $this->planner([new MockResponse('{"code":"Ok","routes":[{"legs":[]}]}')]);
        self::assertSame('estimate', $p->plan($this->cities())['source']);
    }

    public function testExplicitGeocodeIsCached(): void
    {
        $p = $this->planner([new MockResponse('[{"lat":"30.4278","lon":"-9.5981"}]')]);
        $r = $p->geocode('Agadir');
        self::assertSame('30.4278', $r['latitude']);
        self::assertSame($r, $p->geocode('Agadir'));
    }

    public function testGeocodeRejectsCoordinatesOutsideMorocco(): void
    {
        self::assertNull($this->planner([new MockResponse('[{"lat":"51","lon":"0"}]')])->geocode('Agadir'));
    }
}
