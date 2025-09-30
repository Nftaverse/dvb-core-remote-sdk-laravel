<?php

namespace DVB\Core\SDK\Tests\Unit\Client;

use DVB\Core\SDK\DvbApiClient;
use DVB\Core\SDK\DTOs\NetworkListResponseDTO;
use DVB\Core\SDK\DTOs\NetworkDetailResponseDTO;
use DVB\Core\SDK\Tests\TestCase;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Log\LoggerInterface;

class NetworkClientTest extends TestCase
{
    public function test_get_networks_returns_network_list_response_dto()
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
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/networks')
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getNetworks();

        // Assert
        $this->assertInstanceOf(NetworkListResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertIsArray($result->data->items);
        $this->assertNull($result->data->cursor);
        $this->assertFalse($result->data->hasMore);
    }

    public function test_get_network_detail_returns_network_detail_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'network' => [
                    'chainId' => 1,
                    'name' => 'Ethereum'
                ]
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/network/detail', $this->callback(function ($options) {
                return isset($options['json']['chainId']) && $options['json']['chainId'] === 1;
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getNetworkDetail(1);

        // Assert
        $this->assertInstanceOf(NetworkDetailResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals(1, $result->data->chainId);
        $this->assertEquals('Ethereum', $result->data->name);
    }
}