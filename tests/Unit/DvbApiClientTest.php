<?php

namespace DVB\Core\SDK\Tests\Unit;

use DVB\Core\SDK\DvbApiClient;
use DVB\Core\SDK\Tests\TestCase;
use DVB\Core\SDK\Exceptions\DvbApiException;
use DVB\Core\SDK\DTOs\UserResponseDTO;
use DVB\Core\SDK\DTOs\PermissionsResponseDTO;
use DVB\Core\SDK\DTOs\CheckPermissionResponseDTO;
use DVB\Core\SDK\DTOs\ApiResponse;
use DVB\Core\SDK\DTOs\CollectionEventListResponseDTO;
use DVB\Core\SDK\DTOs\CheckCollectionResponseDTO;
use DVB\Core\SDK\DTOs\NftListResponseDTO;
use DVB\Core\SDK\DTOs\NftMetadataResponseDTO;
use DVB\Core\SDK\DTOs\NftJobDetailsResponseDTO;
use DVB\Core\SDK\DTOs\NftDetailResponseDTO;
use DVB\Core\SDK\DTOs\WebhookListResponseDTO;
use DVB\Core\SDK\DTOs\WebhookDetailsResponseDTO;
use DVB\Core\SDK\DTOs\CreatePaymentResponseDTO;
use DVB\Core\SDK\DTOs\PaymentDetailsResponseDTO;
use DVB\Core\SDK\DTOs\PaymentGatewayResponseDTO;
use DVB\Core\SDK\DTOs\PaymentMethodListResponseDTO;
use DVB\Core\SDK\DTOs\NetworkListResponseDTO;
use DVB\Core\SDK\DTOs\NetworkDetailResponseDTO;
use DVB\Core\SDK\DTOs\IpfsUploadResponseDTO;
use DVB\Core\SDK\DTOs\IpfsFolderUploadResponseDTO;
use DVB\Core\SDK\DTOs\IpfsStatsResponseDTO;
use DVB\Core\SDK\DTOs\VersionResponseDTO;
use DVB\Core\SDK\DTOs\VersionDataDTO;
use DVB\Core\SDK\Enums\WebhookType;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Exception\RequestException;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LoggerInterface;

class DvbApiClientTest extends TestCase
{
    public function test_it_can_be_instantiated(): void
    {
        $client = new DvbApiClient();
        
        $this->assertInstanceOf(DvbApiClient::class, $client);
    }

    public function test_it_can_be_instantiated_with_dependencies(): void
    {
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);
        
        $client = new DvbApiClient($httpClient, $logger, 'test-key', 'test-domain', 'http');

        $this->assertInstanceOf(DvbApiClient::class, $client);
        $this->assertEquals('test-key', $client->getApiKey());
        $this->assertEquals('test-domain', $client->getBaseDomain());
        $this->assertEquals('http', $client->getProtocol());
    }


    public function test_get_collection_events_returns_collection_event_list_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);
        
        $client = new DvbApiClient($httpClient, $logger, 'test-key');
        
        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'items' => [],
                'cursor' => null,
                'hasMore' => false
            ]
        ];
        
        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/collection/0x123/event', $this->callback(function ($options) {
                return isset($options['query']['chain_id']) && $options['query']['chain_id'] === 1;
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));
        
        // Act
        $result = $client->getCollectionEvents('0x123', 1);
        
        // Assert
        $this->assertInstanceOf(CollectionEventListResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertIsArray($result->data->items);
        $this->assertNull($result->data->cursor);
        $this->assertFalse($result->data->hasMore);
    }

    public function test_check_collection_returns_check_collection_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);
        
        $client = new DvbApiClient($httpClient, $logger, 'test-key');
        
        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => true
        ];
        
        $httpClient->expects($this->once())
            ->method('request')
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/collection/check', $this->callback(function ($options) {
                return isset($options['query']['chain_id']) && $options['query']['chain_id'] === 1 &&
                       isset($options['query']['address']) && $options['query']['address'] === '0x123' &&
                       isset($options['query']['to_address']) && $options['query']['to_address'] === '0x456';
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));
        
        // Act
        $result = $client->checkCollection(1, '0x123', '0x456');
        
        // Assert
        $this->assertInstanceOf(CheckCollectionResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('Success', $result->message);
        $this->assertTrue($result->data);
    }


    public function test_get_version_info_returns_version_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'API Version',
            'data' => [
                'api_version' => '1.2.3',
                'core_version' => '1.0.0'
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/version')
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getVersionInfo();

        // Assert
        $this->assertInstanceOf(VersionResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('API Version', $result->message);
        $this->assertInstanceOf(VersionDataDTO::class, $result->data);
        $this->assertEquals('1.2.3', $result->data->api_version);
        $this->assertEquals('1.0.0', $result->data->core_version);
    }


    public function test_paginate_returns_pagination_iterator()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);
        
        $client = new DvbApiClient($httpClient, $logger, 'test-key');
        
        // Act
        $result = $client->paginate('getNftsByContract', ['0x123', 1]);
        
        // Assert
        $this->assertInstanceOf(\DVB\Core\SDK\PaginationIterator::class, $result);
    }

    public function test_request_throws_exception_on_json_error()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);
        
        $client = new DvbApiClient($httpClient, $logger, 'test-key');
        
        $httpClient->expects($this->once())
            ->method('request')
            ->willReturn(new Response(200, [], 'invalid json'));
        
        // Assert
        $this->expectException(DvbApiException::class);
        $this->expectExceptionMessage('Invalid JSON response');
        
        // Act
        $client->getProfile();
    }

}