<?php

use Illuminate\Support\Facades\Storage;

/**
 * Record Amazon S3 as the chosen disk, with every setting it needs.
 */
function chooseS3Disk(): void
{
    test()->setConfig([
        'file_management.general.settings.default_driver' => 's3',
        'file_management.amazon_s3.settings.key' => 'key',
        'file_management.amazon_s3.settings.secret' => 'secret',
        'file_management.amazon_s3.settings.region' => 'us-east-1',
        'file_management.amazon_s3.settings.bucket' => 'lazy-bucket',
    ]);
}

/**
 * Drop the resolved filesystem manager, so the next use of storage resolves it afresh.
 */
function forgetFilesystem(): void
{
    app()->forgetInstance('filesystem');

    Storage::clearResolvedInstances();
}

// ============================================================================
// Applying The Chosen Disk Lazily
// ============================================================================

it('should leave the disk configuration alone until storage is first used', function () {
    config(['filesystems.default' => 'public']);

    chooseS3Disk();

    forgetFilesystem();

    expect(config('filesystems.default'))->toBe('public')
        ->and(config('filesystems.disks.s3.bucket'))->not->toBe('lazy-bucket');
});

it('should apply the chosen disk once storage is first resolved', function () {
    config(['filesystems.default' => 'public']);

    chooseS3Disk();

    forgetFilesystem();

    expect(Storage::getDefaultDriver())->toBe('s3')
        ->and(config('filesystems.disks.s3.bucket'))->toBe('lazy-bucket');
});

it('should apply the chosen disk before the default disk is built', function () {
    config(['filesystems.default' => 'public']);

    chooseS3Disk();

    forgetFilesystem();

    expect(Storage::disk()->getConfig()['bucket'] ?? null)->toBe('lazy-bucket');
});
