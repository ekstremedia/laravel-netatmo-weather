<?php

use Ekstremedia\NetatmoWeather\Models\NetatmoStation;
use Ekstremedia\NetatmoWeather\Models\NetatmoToken;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\get;

/**
 * Netatmo leaves keys out of dashboard_data: for a few minutes after local
 * midnight the daily min_temp/max_temp are missing while the day's extremes
 * reset, and a module that has just woken up can come back with only
 * a partial reading. Every widget must render a placeholder instead of throwing
 * "Undefined array key", which took the whole public page down with a 500.
 */
it('renders the public page when dashboard_data is missing keys on every module type', function () {
    $station = NetatmoStation::create([
        'user_id' => 1,
        'station_name' => 'Midnight Station',
        'client_id' => 'test_client_id',
        'client_secret' => 'test_client_secret',
        'is_public' => true,
        'device_id' => 'test_device_id',
    ]);

    NetatmoToken::create([
        'netatmo_station_id' => $station->id,
        'access_token' => 'valid_access_token',
        'refresh_token' => 'valid_refresh_token',
        'expires_at' => now()->addHour(),
    ]);

    // Non-empty (so the widgets take the "has data" branch) but without
    // time_utc, min/max or any other reading besides one temperature.
    $sparse = ['Temperature' => -0.8];

    $module = fn (string $id, string $type, string $name) => [
        '_id' => $id,
        'type' => $type,
        'module_name' => $name,
        'data_type' => [],
        'reachable' => true,
        'dashboard_data' => $sparse,
    ];

    Http::fake([
        config('netatmo-weather.netatmo_api_url').'/getstationsdata' => Http::response([
            'body' => [
                'devices' => [
                    [
                        '_id' => 'test_device_id',
                        'type' => 'NAMain',
                        'module_name' => 'Indoor',
                        'data_type' => [],
                        'reachable' => true,
                        'dashboard_data' => $sparse,
                        'modules' => [
                            $module('02:00:00:00:00:01', 'NAModule1', 'Outdoor'),
                            $module('06:00:00:00:00:02', 'NAModule2', 'Wind'),
                            $module('05:00:00:00:00:03', 'NAModule3', 'Rain'),
                            $module('03:00:00:00:00:04', 'NAModule4', 'Bedroom'),
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $this->app['auth']->forgetGuards();

    get(route('netatmo.public', $station->uuid))
        ->assertOk()
        ->assertSee('Outdoor')
        ->assertSee('Wind')
        ->assertSee('Rain')
        ->assertSee('Bedroom')
        ->assertSee('--°C', false)
        ->assertDontSee('1970');
});
