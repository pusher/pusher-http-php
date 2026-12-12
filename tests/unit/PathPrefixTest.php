<?php

namespace unit;

use GuzzleHttp;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Pusher\Pusher;

class PathPrefixTest extends TestCase
{
    private $request_history = [];

    private function mockPusher(array $options): Pusher
    {
        $mockHandler = new GuzzleHttp\Handler\MockHandler([
            new Response(200, [], "{}"),
            new Response(200, [], "{}"),
        ]);
        $history = GuzzleHttp\Middleware::history($this->request_history);
        $handlerStack = GuzzleHttp\HandlerStack::create($mockHandler);
        $handlerStack->push($history);
        $httpClient = new GuzzleHttp\Client(['handler' => $handlerStack]);

        return new Pusher("auth-key", "secret", "appid", $options, $httpClient);
    }

    public function testPathWithoutTrailingSlashIsKept(): void
    {
        $pusher = $this->mockPusher(['host' => 'proxy.example.com', 'path' => '/pusher']);
        $pusher->trigger('my-channel', 'my-event', 'hello');
        $pusher->get('/channels');

        self::assertEquals('/pusher/apps/appid/events', $this->request_history[0]['request']->getUri()->getPath());
        self::assertEquals('/pusher/apps/appid/channels', $this->request_history[1]['request']->getUri()->getPath());
    }

    public function testPathWithTrailingSlashIsKept(): void
    {
        $pusher = $this->mockPusher(['host' => 'proxy.example.com', 'path' => '/pusher/']);
        $pusher->trigger('my-channel', 'my-event', 'hello');

        self::assertEquals('/pusher/apps/appid/events', $this->request_history[0]['request']->getUri()->getPath());
    }

    public function testNoPathKeepsRootPaths(): void
    {
        $pusher = $this->mockPusher(['host' => 'proxy.example.com']);
        $pusher->trigger('my-channel', 'my-event', 'hello');

        self::assertEquals('/apps/appid/events', $this->request_history[0]['request']->getUri()->getPath());
    }
}
