<?php

declare(strict_types=1);

namespace Tests\Feature;

use AlternativeLaravelCache\Pool\HierarchicalFilesystemCachePool;
use AlternativeLaravelCache\Vendors\Common\Exception\CachePoolException;
use AlternativeLaravelCache\Vendors\FileSystem\FilesystemCachePool;
use ErrorException;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FilesystemCachePoolTest extends TestCase
{
    public static function poolsProvider(): array
    {
        return [
            'file' => [FilesystemCachePool::class],
            'hierarchical_file' => [HierarchicalFilesystemCachePool::class],
        ];
    }

    #[DataProvider('poolsProvider')]
    public function testSaveReturnsFalseWhenFileDisappearsBeforeChmod(string $poolClass): void
    {
        $filesystem = $this->filesystemWithChmodFailure(new ErrorException('chmod failed'), false);
        $pool = new $poolClass($filesystem, 'cache', 0644);

        static::assertFalse($pool->save($pool->getItem('key')->set('value')));
    }

    #[DataProvider('poolsProvider')]
    public function testSavePropagatesChmodErrorWhenFileStillExists(string $poolClass): void
    {
        $error = new ErrorException('chmod failed');
        $pool = new $poolClass($this->filesystemWithChmodFailure($error, true), 'cache', 0644);

        try {
            $pool->save($pool->getItem('key')->set('value'));
            static::fail('Expected a chmod error.');
        } catch (CachePoolException $e) {
            static::assertSame($error, $e->getPrevious());
        }
    }

    private function filesystemWithChmodFailure(ErrorException $error, bool $fileExists): Filesystem
    {
        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->method('get')->willThrowException(new FileNotFoundException());
        $filesystem->expects(static::once())->method('put')->willReturn(1);
        $filesystem->expects(static::once())->method('chmod')->willThrowException($error);
        $filesystem->method('exists')->willReturn($fileExists);

        return $filesystem;
    }
}
