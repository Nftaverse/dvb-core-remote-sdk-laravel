<?php

namespace DVB\Core\SDK\Tests\Unit\Client;

use DVB\Core\SDK\DvbApiClient;
use DVB\Core\SDK\DTOs\IpfsUploadResponseDTO;
use DVB\Core\SDK\DTOs\IpfsFolderUploadResponseDTO;
use DVB\Core\SDK\DTOs\IpfsJsonUploadResponseDTO;
use DVB\Core\SDK\DTOs\IpfsStatsResponseDTO;
use DVB\Core\SDK\Tests\TestCase;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Log\LoggerInterface;

class IpfsClientTest extends TestCase
{
    public function test_upload_file_to_ipfs_returns_ipfs_upload_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'cid' => 'QmTest123',
            'url' => 'https://ipfs.example.com/QmTest123'
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/ipfs/upload-file', $this->callback(function ($options) {
                return isset($options['multipart']) && is_array($options['multipart']);
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->uploadFileToIpfs('test-file');

        // Assert
        $this->assertInstanceOf(IpfsUploadResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('QmTest123', $result->data->cid);
        $this->assertEquals('https://ipfs.example.com/QmTest123', $result->data->url);
    }

    public function test_upload_folder_to_ipfs_returns_ipfs_folder_upload_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'folder_cid' => 'QmFolder123',
            'folder_url' => 'https://ipfs.example.com/QmFolder123'
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/ipfs/upload-files-to-folder', $this->callback(function ($options) {
                return isset($options['multipart']) && is_array($options['multipart']);
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->uploadFolderToIpfs([fopen('php://memory', 'rb')]);

        // Assert
        $this->assertInstanceOf(IpfsFolderUploadResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('QmFolder123', $result->data->cid);
        $this->assertEquals('https://ipfs.example.com/QmFolder123', $result->data->url);
    }

    public function test_upload_json_to_ipfs_returns_ipfs_json_upload_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'cid' => 'QmJson123',
            'url' => 'https://ipfs.example.com/QmJson123'
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/ipfs/upload-json', $this->callback(function ($options) {
                return isset($options['json']['json']) && $options['json']['json'] === json_encode(['key' => 'value'])
                    && isset($options['query']['to_cdn']) && $options['query']['to_cdn'] === true;
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->uploadJsonToIpfs(['key' => 'value']);

        // Assert
        $this->assertInstanceOf(\DVB\Core\SDK\DTOs\IpfsJsonUploadResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('QmJson123', $result->data->cid);
        $this->assertEquals('https://ipfs.example.com/QmJson123', $result->data->url);
    }

    public function test_get_ipfs_stats_returns_ipfs_stats_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'user_stats' => [
                'total_uploads' => 100,
                'total_storage' => 1024000,
                'uploads_by_type' => [
                    'raw' => 50,
                    'json' => 30,
                    'folder' => 20,
                ],
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/ipfs/upload-stats')
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getIpfsStats();

        // Assert
        $this->assertInstanceOf(IpfsStatsResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('Success', $result->message);
        $this->assertInstanceOf(\DVB\Core\SDK\DTOs\IpfsStatsDTO::class, $result->data);
        $this->assertEquals(100, $result->data->totalUploads);
        $this->assertEquals(1024000, $result->data->totalSize);
    }
}