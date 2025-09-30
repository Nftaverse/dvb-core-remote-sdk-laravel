<?php

namespace DVB\Core\SDK\Tests\Unit\Client;

use DVB\Core\SDK\DvbApiClient;
use DVB\Core\SDK\DTOs\WebhookListResponseDTO;
use DVB\Core\SDK\DTOs\WebhookDetailsResponseDTO;
use DVB\Core\SDK\Enums\WebhookType;
use DVB\Core\SDK\Tests\TestCase;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Log\LoggerInterface;

class WebhookClientTest extends TestCase
{
    public function test_get_webhooks_returns_webhook_list_response_dto()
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
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/webhook')
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getWebhooks();

        // Assert
        $this->assertInstanceOf(WebhookListResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertIsArray($result->data->items);
        $this->assertNull($result->data->cursor);
        $this->assertFalse($result->data->hasMore);
    }

    public function test_create_webhook_with_valid_data_returns_webhook_list_response_dto()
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
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/webhook', $this->callback(function ($options) {
                return isset($options['json']['url']) && $options['json']['url'] === 'https://example.com/webhook' &&
                       isset($options['json']['type']) && $options['json']['type'] === 'MINT_NFT' &&
                       isset($options['json']['collectionAddress']) && $options['json']['collectionAddress'] === '0x123' &&
                       isset($options['json']['collectionChainId']) && $options['json']['collectionChainId'] === '1';
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->createWebhook('https://example.com/webhook', WebhookType::mint_nft, null, '0x123', '1');

        // Assert
        $this->assertInstanceOf(WebhookListResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertIsArray($result->data->items);
        $this->assertNull($result->data->cursor);
        $this->assertFalse($result->data->hasMore);
    }

    public function test_create_webhook_without_required_collection_data_throws_exception()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Collection address and chain ID are required for this webhook type.');

        // Act
        $client->createWebhook('https://example.com/webhook', WebhookType::mint_nft);
    }

    public function test_create_webhook_with_non_collection_type_does_not_require_collection_data()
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
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/webhook', $this->callback(function ($options) {
                return isset($options['json']['url']) && $options['json']['url'] === 'https://example.com/webhook' &&
                       isset($options['json']['type']) && $options['json']['type'] === 'USER_PROFILE_UPDATE';
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->createWebhook('https://example.com/webhook', WebhookType::user_profile_update);

        // Assert
        $this->assertInstanceOf(WebhookListResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertIsArray($result->data->items);
        $this->assertNull($result->data->cursor);
        $this->assertFalse($result->data->hasMore);
    }

    public function test_get_webhook_returns_webhook_details_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'id' => 'webhook123',
                'url' => 'https://example.com/webhook'
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/webhook/webhook123')
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getWebhook('webhook123');

        // Assert
        $this->assertInstanceOf(WebhookDetailsResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('webhook123', $result->data->id);
        $this->assertEquals('https://example.com/webhook', $result->data->url);
    }

    public function test_delete_webhook_returns_webhook_details_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Webhook deleted',
            'data' => [
                'id' => 'webhook123',
                'url' => 'https://example.com/webhook'
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('DELETE', 'https://dev-epoch.nft-investment.io/api/remote/v1/webhook/webhook123')
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->deleteWebhook('webhook123');

        // Assert
        $this->assertInstanceOf(WebhookDetailsResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('Webhook deleted', $result->message);
        $this->assertEquals('webhook123', $result->data->id);
        $this->assertEquals('https://example.com/webhook', $result->data->url);
    }
}