<?php

use App\Actions\File\EnsureDiskSpaceAction;
use App\Actions\File\ResolveDiskSpaceAction;
use App\Dtos\File\DiskSpaceData;
use App\Exceptions\NotEnoughDiskSpaceException;

const ONE_GIGABYTE = 1024 ** 3;

/**
 * Fakes the disk of `/videos` with this much free space. Null is a disk that can't be measured.
 */
function diskWithFreeBytes(?int $freeBytes): void
{
    ResolveDiskSpaceAction::mock()->shouldReceive('handle')->with('/videos')
        ->andReturn($freeBytes === null ? null : new DiskSpaceData($freeBytes, 10 * ONE_GIGABYTE));
}

test('a file fits when the disk keeps one gigabyte free after it', function () {
    diskWithFreeBytes(ONE_GIGABYTE + 100);

    EnsureDiskSpaceAction::run('/videos', 100);
})->throwsNoExceptions();

test('a file that would leave less than one gigabyte free is refused', function () {
    diskWithFreeBytes(ONE_GIGABYTE + 99);

    expect(fn () => EnsureDiskSpaceAction::run('/videos', 100))->toThrow(function (NotEnoughDiskSpaceException $exception) {
        expect($exception->params)->toBe(['needed_bytes' => (string) (ONE_GIGABYTE + 100), 'free_bytes' => (string) (ONE_GIGABYTE + 99)]);
    });
});

test('a disk that can not be measured counts as big enough', function () {
    diskWithFreeBytes(null);

    EnsureDiskSpaceAction::run('/videos', PHP_INT_MAX - ONE_GIGABYTE);
})->throwsNoExceptions();
