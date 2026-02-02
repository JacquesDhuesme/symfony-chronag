<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ContactControllerTest extends WebTestCase
{
    public function testContactWithValidData(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/contact', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'contact@example.com',
            'name' => 'John Doe',
            'message' => 'This is a test message for the contact form.',
        ]));

        $this->assertResponseIsSuccessful();

        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('Votre demande a été envoyée.', $response['message']);
    }

    public function testContactWithInvalidEmail(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/contact', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'invalid-email',
            'name' => 'John Doe',
            'message' => 'Test message',
        ]));

        $this->assertResponseStatusCodeSame(422);
    }

    public function testContactWithMissingMessage(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/contact', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'contact@example.com',
            'name' => 'John Doe',
        ]));

        $this->assertResponseStatusCodeSame(422);
    }

    public function testContactWithShortName(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/contact', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'contact@example.com',
            'name' => 'J',
            'message' => 'Test message',
        ]));

        $this->assertResponseStatusCodeSame(422);
    }
}
