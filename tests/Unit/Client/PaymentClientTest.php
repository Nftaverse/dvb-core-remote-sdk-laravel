<?php

namespace DVB\Core\SDK\Tests\Unit\Client;

use DVB\Core\SDK\DvbApiClient;
use DVB\Core\SDK\DTOs\CreatePaymentResponseDTO;
use DVB\Core\SDK\DTOs\PaymentDetailsResponseDTO;
use DVB\Core\SDK\DTOs\PaymentGatewayResponseDTO;
use DVB\Core\SDK\DTOs\PaymentMethodListResponseDTO;
use DVB\Core\SDK\Tests\TestCase;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Log\LoggerInterface;

class PaymentClientTest extends TestCase
{
    public function test_create_payment_request_returns_create_payment_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'paymentLink' => [
                    'paymentId' => 'payment123',
                    'status' => 'pending'
                ]
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/payment-requests', $this->callback(function ($options) {
                return isset($options['json']['amount']) && $options['json']['amount'] === 100;
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->createPaymentRequest(['amount' => 100]);

        // Assert
        $this->assertInstanceOf(CreatePaymentResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('payment123', $result->data->paymentId);
        $this->assertEquals('pending', $result->data->status);
    }

    public function test_get_payment_request_returns_payment_details_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'payment' => [
                    'paymentId' => 'payment123',
                    'status' => 'completed'
                ]
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/payment-requests/payment123')
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getPaymentRequest('payment123');

        // Assert
        $this->assertInstanceOf(PaymentDetailsResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('payment123', $result->data->paymentId);
        $this->assertEquals('completed', $result->data->status);
    }

    public function test_get_payment_gateway_returns_payment_gateway_response_dto()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'gateway' => [
                    'gatewayId' => 'gateway123',
                    'name' => 'Test Gateway'
                ]
            ]
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/payment-gateways/gateway123')
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getPaymentGateway('gateway123');

        // Assert
        $this->assertInstanceOf(PaymentGatewayResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('gateway123', $result->data->gatewayId);
        $this->assertEquals('Test Gateway', $result->data->name);
    }

    public function test_get_payment_methods_returns_payment_method_list_response_dto()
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
            ->with('GET', 'https://dev-epoch.nft-investment.io/api/remote/v1/payment-method')
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->getPaymentMethods();

        // Assert
        $this->assertInstanceOf(PaymentMethodListResponseDTO::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertIsArray($result->data->items);
        $this->assertNull($result->data->cursor);
        $this->assertFalse($result->data->hasMore);
    }
}