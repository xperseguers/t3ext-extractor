<?php

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace Causal\Extractor\Tests\Unit\Service\Api;

use Causal\Extractor\Service\Api\ApiService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\OnlineMedia\Helpers\OnlineMediaHelperInterface;
use TYPO3\CMS\Core\Resource\OnlineMedia\Helpers\OnlineMediaHelperRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Test cases for class \Causal\Extractor\Service\Api\ApiService.
 *
 * No real HTTP request is ever made: the request factory is mocked.
 */
class ApiServiceTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    private function createService(array $settings): ApiService
    {
        // The constructor needs the DI container, bypass it
        $service = (new \ReflectionClass(ApiService::class))->newInstanceWithoutConstructor();

        $dispatcher = self::createStub(EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnArgument(0);

        $reflection = new \ReflectionClass(ApiService::class);
        $reflection->getParentClass()->getProperty('settings')->setValue($service, $settings);
        $reflection->getParentClass()->getProperty('eventDispatcher')->setValue($service, $dispatcher);

        return $service;
    }

    private function createFile(string $extension): File
    {
        $file = self::createStub(File::class);
        $file->method('getExtension')->willReturn($extension);
        $file->method('getUid')->willReturn(123);
        $file->method('getCombinedIdentifier')->willReturn('1:/videos/test.' . $extension);

        $helper = self::createStub(OnlineMediaHelperInterface::class);
        $helper->method('getOnlineMediaId')->willReturn('abc123');
        $registry = self::createStub(OnlineMediaHelperRegistry::class);
        $registry->method('getOnlineMediaHelper')->willReturn($helper);
        GeneralUtility::setSingletonInstance(OnlineMediaHelperRegistry::class, $registry);

        return $file;
    }

    /**
     * Registers a request factory returning the given response and capturing the request options.
     */
    private function mockRequest(?Response $response, ?\Throwable $exception = null, ?array &$captured = null): void
    {
        $factory = $this->getMockBuilder(RequestFactory::class)->disableOriginalConstructor()->getMock();
        $invocation = $factory->expects($this->once())->method('request')->willReturnCallback(
            function (string $uri, string $method, array $options) use ($response, $exception, &$captured) {
                $captured = ['uri' => $uri, 'method' => $method, 'options' => $options];
                if ($exception !== null) {
                    throw $exception;
                }
                return $response;
            }
        );
        GeneralUtility::addInstance(RequestFactory::class, $factory);
    }

    private function createResponse(int $status, string $body): Response
    {
        $response = new Response(null, $status);
        $response->getBody()->write($body);
        $response->getBody()->rewind();
        return $response;
    }

    #[Test]
    public function supportedFileExtensionsAreOnlineMediaTypes(): void
    {
        $service = $this->createService([]);

        self::assertSame(['youtube', 'vimeo'], $service->getSupportedFileExtensions());
    }

    #[Test]
    public function extractMetadataFromLocalFileIsNotApplicable(): void
    {
        $service = $this->createService([]);

        self::assertSame([], $service->extractMetadataFromLocalFile('/tmp/foo.youtube'));
    }

    #[Test]
    #[DataProvider('missingKeyProvider')]
    public function noRequestIsMadeWithoutApiKey(string $extension, array $settings): void
    {
        $factory = $this->getMockBuilder(RequestFactory::class)->disableOriginalConstructor()->getMock();
        $factory->expects($this->never())->method('request');
        GeneralUtility::addInstance(RequestFactory::class, $factory);
        $service = $this->createService($settings);

        self::assertSame([], $service->extractMetadata($this->createFile($extension)));

        // The (never used) mock was queued: drop it
        GeneralUtility::purgeInstances();
    }

    public static function missingKeyProvider(): array
    {
        return [
            'YouTube, key not set' => ['youtube', []],
            'YouTube, empty key' => ['youtube', ['youtube_api_key' => '']],
            'YouTube, blank key' => ['youtube', ['youtube_api_key' => '   ']],
            'Vimeo, key not set' => ['vimeo', []],
            'Vimeo, empty key' => ['vimeo', ['vimeo_api_key' => '']],
        ];
    }

    #[Test]
    public function unsupportedExtensionYieldsNoMetadata(): void
    {
        $service = $this->createService(['youtube_api_key' => 'dummy']);

        self::assertSame([], $service->extractMetadata($this->createFile('mp3')));
    }

    #[Test]
    public function youtubeMetadataAreFetchedWithDefaultApiBase(): void
    {
        $item = ['id' => 'abc123', 'snippet' => ['title' => 'Foo'], 'contentDetails' => ['duration' => 'PT1M']];
        $this->mockRequest($this->createResponse(200, json_encode(['items' => [$item]])), null, $captured);
        $service = $this->createService(['youtube_api_key' => 'dummy-key']);

        $metadata = $service->extractMetadata($this->createFile('youtube'));

        self::assertSame(['youtube' => $item], $metadata);
        self::assertSame('GET', $captured['method']);
        self::assertStringStartsWith('https://www.googleapis.com/youtube/v3/videos?', $captured['uri']);
        parse_str(parse_url($captured['uri'], PHP_URL_QUERY), $query);
        self::assertSame('abc123', $query['id']);
        self::assertSame('dummy-key', $query['key']);
        self::assertSame('contentDetails,snippet', $query['part']);
        self::assertGreaterThan(0, $captured['options']['timeout']);
    }

    #[Test]
    public function youtubeApiBaseCanBeOverridden(): void
    {
        $this->mockRequest($this->createResponse(200, '{"items":[]}'), null, $captured);
        $service = $this->createService(['youtube_api_key' => 'k', 'youtube_api_base' => 'https://example.test/yt']);

        $service->extractMetadata($this->createFile('youtube'));

        self::assertStringStartsWith('https://example.test/yt?', $captured['uri']);
    }

    #[Test]
    public function youtubeUnknownVideoYieldsNoMetadata(): void
    {
        $this->mockRequest($this->createResponse(200, '{"items":[]}'));
        $service = $this->createService(['youtube_api_key' => 'dummy']);

        self::assertSame([], $service->extractMetadata($this->createFile('youtube')));
    }

    #[Test]
    public function vimeoMetadataAreFetchedWithBearerToken(): void
    {
        $video = ['name' => 'Foo', 'duration' => 62, 'user' => ['name' => 'Bar']];
        $this->mockRequest($this->createResponse(200, json_encode($video)), null, $captured);
        $service = $this->createService(['vimeo_api_key' => 'dummy-token']);

        $metadata = $service->extractMetadata($this->createFile('vimeo'));

        self::assertSame(['vimeo' => $video], $metadata);
        self::assertSame('https://api.vimeo.com/videos/abc123', $captured['uri']);
        self::assertSame('Bearer dummy-token', $captured['options']['headers']['Authorization']);
    }

    #[Test]
    #[DataProvider('failingResponseProvider')]
    public function failingResponsesYieldNoMetadata(string $extension, array $settings, int $status, string $body): void
    {
        $this->mockRequest($this->createResponse($status, $body));
        $service = $this->createService($settings);

        $metadata = $service->extractMetadata($this->createFile($extension));

        self::assertSame([], $metadata);
    }

    public static function failingResponseProvider(): array
    {
        return [
            'YouTube, invalid key (403)' => ['youtube', ['youtube_api_key' => 'x'], 403, '{"error":{"code":403}}'],
            'YouTube, invalid JSON' => ['youtube', ['youtube_api_key' => 'x'], 200, '<html>oops</html>'],
            'Vimeo, invalid token (401)' => ['vimeo', ['vimeo_api_key' => 'x'], 401, '{"error":"unauthorized"}'],
            'Vimeo, not found (404)' => ['vimeo', ['vimeo_api_key' => 'x'], 404, '{"error":"not found"}'],
            'Vimeo, invalid JSON' => ['vimeo', ['vimeo_api_key' => 'x'], 200, 'not json'],
        ];
    }

    #[Test]
    public function transportExceptionYieldsNoMetadata(): void
    {
        $this->mockRequest(null, new \RuntimeException('Connection timed out'));
        $service = $this->createService(['youtube_api_key' => 'dummy']);

        self::assertSame([], $service->extractMetadata($this->createFile('youtube')));
    }
}
