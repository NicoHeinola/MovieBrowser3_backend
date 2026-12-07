<?php

use App\Actions\Download\Client\ResolveMagnetInfoHashAction;

test('it reads the info hash of a magnet as lowercase hex', function (string $magnet, ?string $hash) {
    expect(ResolveMagnetInfoHashAction::run($magnet))->toBe($hash);
})->with([
    'hex' => ['magnet:?xt=urn:btih:12C03CF9CC60EA7C13931E0195FA54903D8AF85F&dn=Show', '12c03cf9cc60ea7c13931e0195fa54903d8af85f'],
    'base32' => ['magnet:?xt=urn:btih:CLADZ6OMMDVHYE4TDYAZL6SUSA6YV6C7&dn=Show', '12c03cf9cc60ea7c13931e0195fa54903d8af85f'],
    'lowercase base32' => ['magnet:?xt=urn:btih:cladz6ommdvhye4tdyazl6susa6yv6c7', '12c03cf9cc60ea7c13931e0195fa54903d8af85f'],
    'no info hash' => ['magnet:?dn=Show&tr=udp://tracker.test', null],
    'neither 40 nor 32 characters' => ['magnet:?xt=urn:btih:12c03cf9cc60ea7c', null],
    '40 characters that are not hex' => ['magnet:?xt=urn:btih:12c03cf9cc60ea7c13931e0195fa54903d8af8zz', null],
    'a character base32 does not have' => ['magnet:?xt=urn:btih:CLADZ6OMMDVHYE4TDYAZL6SUSA6YV6C1', null],
]);
