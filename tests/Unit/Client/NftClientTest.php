<?php

namespace DVB\Core\SDK\Tests\Unit\Client;

use DVB\Core\SDK\DvbApiClient;
use DVB\Core\SDK\DTOs\NftListResponseDTO;
use DVB\Core\SDK\DTOs\NftMetadataResponseDTO;
use DVB\Core\SDK\DTOs\NftJobDetailsResponseDTO;
use DVB\Core\SDK\DTOs\NftDetailResponseDTO;
use DVB\Core\SDK\DTOs\CheckCollectionResponseDTO;
use DVB\Core\SDK\Tests\TestCase;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Log\LoggerInterface;

class NftClientTest extends TestCase
{
    public function test_get_nfts_by_contract_returns_nft_list_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'next_cursor' => null,
                'prev_cursor' => null,
                'data' => [] // API 實際返回的結構是嵌套的 data 數組
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/nft/0x123', $this->callback(function ($options) {
                return isset($options['query']['chain_id']) && $options['query']['chain_id'] === 1;
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getNftsByContract('0x123', 1);

        // Assert
        $this->assertInstanceOf(NftListResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertIsArray($result->data->items);
        $this->assertNull($result->data->cursor);
        $this->assertFalse($result->data->hasMore);
    }

    public function test_get_nfts_by_contract_with_cursor_returns_nft_list_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'next_cursor' => 'next_cursor_value',
                'prev_cursor' => null,
                'data' => [] // API 實際返回的結構是嵌套的 data 數組
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/nft/0x123', $this->callback(function ($options) {
                return isset($options['query']['chain_id']) && $options['query']['chain_id'] === 1 &&
                       isset($options['query']['cursor']) && $options['query']['cursor'] === 'test_cursor';
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getNftsByContract('0x123', 1, 'test_cursor');

        // Assert
        $this->assertInstanceOf(NftListResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertIsArray($result->data->items);
        $this->assertEquals('next_cursor_value', $result->data->cursor);
        $this->assertTrue($result->data->hasMore);
    }

    public function test_get_nft_metadata_returns_nft_metadata_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'name' => 'Test NFT',
                'description' => 'Test Description',
                'image' => 'https://example.com/image.png'
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/nft/0x123/token123/metadata', $this->callback(function ($options) {
                return isset($options['query']['chain_id']) && $options['query']['chain_id'] === 1;
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getNftMetadata('0x123', 'token123', 1);

        // Assert
        $this->assertInstanceOf(NftMetadataResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('Test NFT', $result->data->name);
        $this->assertEquals('Test Description', $result->data->description);
        $this->assertEquals('https://example.com/image.png', $result->data->image);
    }

    public function test_get_nft_job_details_returns_nft_job_details_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Operation successful',
            'data' => [
                [
                    'token_id' => 1,
                    'network_id' => 'ethereum',
                    'token_address' => '0x1234567890123456789012345678901234567890',
                    'contract_type' => 'ERC721',
                    'name' => 'Test NFT',
                    'status' => 'minted',
                    'description' => 'Test NFT Description',
                    'asset' => 'https://example.com/asset.png',
                    'asset_type' => 'image/png',
                    'minter_address' => '0xabcdef1234567890abcdef1234567890abcdef12',
                    'reference' => 'ref123',
                    'created_at' => '2023-01-01T00:00:00Z',
                    'updated_at' => '2023-01-01T00:00:00Z'
                ]
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/nft/details/job123')
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getNftJobDetails('job123');

        // Assert
        $this->assertInstanceOf(NftJobDetailsResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('Operation successful', $result->message);
        $this->assertCount(1, $result->data);
        $this->assertInstanceOf(\DVB\Core\SDK\DTOs\MintNftDetailResourceDTO::class, $result->data[0]);
        $this->assertEquals(1, $result->data[0]->token_id);
        $this->assertEquals('ethereum', $result->data[0]->network_id);
        $this->assertEquals('0x1234567890123456789012345678901234567890', $result->data[0]->token_address);
        $this->assertEquals('ERC721', $result->data[0]->contract_type);
        $this->assertEquals('Test NFT', $result->data[0]->name);
        $this->assertEquals('minted', $result->data[0]->status);
        $this->assertEquals('Test NFT Description', $result->data[0]->description);
        $this->assertEquals('https://example.com/asset.png', $result->data[0]->asset);
        $this->assertEquals('image/png', $result->data[0]->asset_type);
        $this->assertEquals('0xabcdef1234567890abcdef1234567890abcdef12', $result->data[0]->minter_address);
        $this->assertEquals('ref123', $result->data[0]->reference);
        $this->assertEquals('2023-01-01T00:00:00Z', $result->data[0]->created_at);
        $this->assertEquals('2023-01-01T00:00:00Z', $result->data[0]->updated_at);
    }

    public function test_create_nft_event_returns_check_collection_response_dto()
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
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/nft/event', $this->callback(function ($options) {
                return isset($options['json']['test_field']) && $options['json']['test_field'] === 'test_value';
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->createNftEvent(['test_field' => 'test_value']);

        // Assert
        $this->assertInstanceOf(CheckCollectionResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertTrue($result->data);
    }

    public function test_get_nft_detail_returns_nft_detail_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'tokenId' => '1',
                'contractAddress' => '0x1234567890123456789012345678901234567890',
                'name' => 'Test NFT',
                'description' => 'Test NFT Description',
                'image' => 'https://example.com/image.png',
                'attributes' => [
                    ['trait_type' => 'type', 'value' => 'test'],
                ],
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/nft/0x123/1', $this->callback(function ($options) {
                return isset($options['query']['chain_id']) && $options['query']['chain_id'] === 1;
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getNftDetail('0x123', '1', 1);

        // Assert
        $this->assertInstanceOf(NftDetailResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('Success', $result->message);
        $this->assertIsArray($result->data);
        $this->assertEquals('1', $result->data['tokenId']);
        $this->assertEquals('0x1234567890123456789012345678901234567890', $result->data['contractAddress']);
        $this->assertEquals('Test NFT', $result->data['name']);
        $this->assertEquals('Test NFT Description', $result->data['description']);
        $this->assertEquals('https://example.com/image.png', $result->data['image']);
        $this->assertIsArray($result->data['attributes']);
        $this->assertCount(1, $result->data['attributes']);
    }
}