<?php

namespace DVB\Core\SDK\Tests\Unit\Client;

use DVB\Core\SDK\DvbApiClient;
use DVB\Core\SDK\DTOs\ApiResponse;
use DVB\Core\SDK\Tests\TestCase;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Log\LoggerInterface;

class CommunicationClientTest extends TestCase
{
    public function test_send_email_returns_api_response()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'Email sent successfully'
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/send-email', $this->callback(function ($options) {
                return isset($options['json']['email']) && $options['json']['email'] === 'test@example.com' &&
                       isset($options['json']['subject']) && $options['json']['subject'] === 'Test Subject' &&
                       isset($options['json']['body']) && $options['json']['body'] === 'Test Body';
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->sendEmail('test@example.com', 'Test Subject', 'Test Body');

        // Assert
        $this->assertInstanceOf(ApiResponse::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('Email sent successfully', $result->message);
    }

    public function test_send_sms_returns_api_response()
    {
        // Arrange
        $httpClient = $this->createMock(ClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $client = new DvbApiClient($httpClient, $logger, 'test-key');

        $expectedResponse = [
            'code' => 200,
            'message' => 'SMS sent successfully'
        ];

        $httpClient->expects($this->once())
            ->method('request')
            ->with('POST', 'https://dev-epoch.nft-investment.io/api/remote/v1/send-sms', $this->callback(function ($options) {
                return isset($options['json']['phone']) && $options['json']['phone'] === '+1234567890' &&
                       isset($options['json']['body']) && $options['json']['body'] === 'Test SMS';
            }))
            ->willReturn(new Response(200, [], json_encode($expectedResponse)));

        // Act
        $result = $client->sendSms('+1234567890', 'Test SMS');

        // Assert
        $this->assertInstanceOf(ApiResponse::class, $result);
        $this->assertEquals(200, $result->code);
        $this->assertEquals('SMS sent successfully', $result->message);
    }
}