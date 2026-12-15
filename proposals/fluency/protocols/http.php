<?php

declare(strict_types=1);

use KaririCode\Framework\Http\HttpKernel;
use KaririCode\Http\Message\{Response, ServerRequest, Stream};
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\RequestHandlerInterface;

if (PHP_SAPI !== 'cli-server' || $_SERVER['REMOTE_ADDR'] !== '127.0.0.1'
    || $_SERVER['HTTP_HOST'] !== '127.0.0.1:' . $_SERVER['SERVER_PORT']) {
    http_response_code(403);
    exit;
}
require __DIR__ . '/Checkout.php';
loadChannel('transports');

final readonly class Orders implements RequestHandlerInterface
{
    public function __construct(private Checkout $checkout) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getUri()->getPath() !== '/orders') {
            return new Response(404);
        }
        if ($request->getMethod() !== 'POST') {
            return new Response(405, '', ['Allow'=>'POST']);
        }
        if (strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'))[0])) !== 'application/json') {
            return new Response(415);
        }
        $reply = $this->checkout->invoke($request->getHeaderLine('Authorization'), (string) $request->getBody());
        $code = match ($reply->status) {
            'paid'=>201, 'replayed'=>200, 'denied'=>401, 'oversize'=>413, 'malformed'=>400,
            'invalid'=>422, 'unavailable'=>503, 'conflict','out_of_stock','insufficient_funds'=>409,
            'unknown_sku'=>404,
        };
        $headers = ['Content-Type'=>'application/json'];
        if ($code === 401) {
            $headers['WWW-Authenticate'] = 'Bearer';
        }
        return new Response($code, '', $headers, Stream::fromString($reply->json()));
    }
}

$request = new ServerRequest($_SERVER['REQUEST_METHOD'], 'http://localhost' . $_SERVER['REQUEST_URI'],
    getallheaders(), Stream::fromString(file_get_contents('php://input', false, null, 0, Checkout::LIMIT + 1)));
$response = (new HttpKernel(new Orders($checkout)))->handle($request);
http_response_code($response->getStatusCode());
foreach ($response->getHeaders() as $name=>$values) {
    header($name . ': ' . implode(', ', $values));
}
echo $response->getBody();
