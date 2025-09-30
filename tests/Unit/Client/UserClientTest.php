<?php

namespace DVB\Core\SDK\Tests\Unit\Client;

use DVB\Core\SDK\DvbApiClient;
use DVB\Core\SDK\DTOs\UserResponseDTO;
use DVB\Core\SDK\DTOs\PermissionsResponseDTO;
use DVB\Core\SDK\DTOs\CheckPermissionResponseDTO;
use DVB\Core\SDK\Tests\TestCase;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Exception\RequestException;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LoggerInterface;

class UserClientTest extends TestCase
{
    public function test_get_profile_returns_user_response_dto(): void
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'uid' => 'user123',
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'avatar' => 'https://example.com/avatar.jpg',
                'wallet' => [
                    ['wallet_address' => '0x123', 'chainId' => 1],
                ],
                'createdAt' => '2023-01-01T00:00:00Z',
                'updatedAt' => '2023-01-02T00:00:00Z',
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/profile', $this->callback(function ($options) {
                return isset($options['headers']['Authorization']) &&
                       $options['headers']['Authorization'] === 'Bearer test-key' &&
                       $options['headers']['Accept'] === 'application/json' &&
                       $options['headers']['Content-Type'] === 'application/json';
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getProfile();

        // Assert
        $this->assertInstanceOf(UserResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('Success', $result->message);
        $this->assertInstanceOf(\DVB\Core\SDK\DTOs\UserDTO::class, $result->data);
        $this->assertEquals('user123', $result->data->uid);
        $this->assertEquals('John Doe', $result->data->name);
        $this->assertEquals('john@example.com', $result->data->email);
        $this->assertEquals('https://example.com/avatar.jpg', $result->data->avatar);
        $this->assertIsArray($result->data->wallet);
        $this->assertInstanceOf(\DVB\Core\SDK\DTOs\WalletDTO::class, $result->data->wallet[0]);
        $this->assertEquals('0x123', $result->data->wallet[0]->wallet_address);
        $this->assertFalse($result->data->wallet[0]->is_treasury);
    }

    public function test_get_profile_throws_exception_on_api_error()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'invalid-key');

        $httpClient->expects($this->once())
            ->method('request')
            ->willThrowException(new RequestException(
                'Unauthorized',
                $this->createMock(RequestInterface::class)
            ));

        // Assert
        $this->expectException(\DVB\Core\SDK\Exceptions\DvbApiException::class);

        // Act
        $client->getProfile();
    }

    public function test_query_user_returns_user_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'uid' => 'user456',
                'name' => 'Jane Smith',
                'email' => 'jane@example.com',
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/query/user', $this->callback(function ($options) {
                return isset($options['json']['field']) && $options['json']['field'] === 'email' &&
                       isset($options['json']['value']) && $options['json']['value'] === 'jane@example.com' &&
                       isset($options['headers']['Authorization']) &&
                       $options['headers']['Authorization'] === 'Bearer test-key';
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->queryUser('email', 'jane@example.com');

        // Assert
        $this->assertInstanceOf(UserResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('Success', $result->message);
        $this->assertInstanceOf(\DVB\Core\SDK\DTOs\UserDTO::class, $result->data);
        $this->assertEquals('user456', $result->data->uid);
        $this->assertEquals('Jane Smith', $result->data->name);
        $this->assertEquals('jane@example.com', $result->data->email);
    }
}