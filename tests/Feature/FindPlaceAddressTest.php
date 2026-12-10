<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FindPlaceAddressTest extends TestCase
{
    use RefreshDatabase;

    private const FULL_ADDRESS = 'Jl. Melati Contoh III No.45, RT.12/RW.6, Kampung Contoh, Kec. Palmerah, Kota Jakarta Barat, Daerah Khusus Ibukota Jakarta 11480';

    public function test_find_prioritizes_a_matching_street_and_house_number(): void
    {
        Http::fake(fn () => Http::response(['features' => [
            $this->feature('Jalan Melati Contoh III', 'street'),
            $this->feature('Building 45', 'house', 'Jalan Mawar', '45'),
            $this->feature('Building 45', 'house', 'Jalan Melati Contoh III', 'No. 45'),
        ]]));

        $this->actingAs(User::factory()->create())->postJson(route('locations.find'), ['q' => self::FULL_ADDRESS])
            ->assertOk()->assertJsonPath('result.precision', 'address')->assertJsonPath('result.lat', -6.18);
        Http::assertSent(fn (Request $request) => $request->data()['q'] === 'Jalan Melati Contoh III 45, Kampung Contoh, Palmerah');
    }

    public function test_find_falls_back_to_the_matching_street_when_the_house_number_is_missing(): void
    {
        Http::fake(fn (Request $request) => Http::response(['features' => str_contains($request->data()['q'], '45')
            ? [$this->feature('Building 45', 'house', 'Jalan Mawar', '45')]
            : [$this->feature('Jalan Melati Contoh III', 'street')],
        ]));

        $this->actingAs(User::factory()->create())->postJson(route('locations.find'), ['q' => self::FULL_ADDRESS])
            ->assertOk()->assertJsonPath('result.precision', 'street')
            ->assertJsonPath('result.label', 'Jalan Melati Contoh III, Jakarta');
        Http::assertSentCount(2);
    }

    public function test_find_does_not_return_an_unrelated_location_and_allows_retry_on_service_failure(): void
    {
        Http::fakeSequence()
            ->pushStatus(503)
            ->push(['features' => [$this->feature('Another Place', 'locality')]]);

        $this->actingAs(User::factory()->create());
        $this->postJson(route('locations.find'), ['q' => 'Unknown Road'])->assertStatus(503);
        $this->postJson(route('locations.find'), ['q' => 'Unknown Road'])->assertOk()->assertJsonPath('result', null);
    }

    private function feature(string $name, string $type, string $street = '', string $number = ''): array
    {
        return [
            'geometry' => ['coordinates' => [106.8, -6.18]],
            'properties' => ['name' => $name, 'street' => $street, 'housenumber' => $number, 'type' => $type, 'city' => 'Jakarta'],
        ];
    }
}
