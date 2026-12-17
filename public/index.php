<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Url;
use App\UrlCheckRepository;
use App\UrlCheck;
use App\UrlChecker;
use App\HtmlParser;
use App\UrlRepository;
use DI\Container;
use Slim\Factory\AppFactory;
use Slim\Flash\Messages;
use Slim\Views\PhpRenderer;
use Valitron\Validator;

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

session_start();

$container = new Container([
    PDO::class => function () {
        $databaseUrl = $_ENV['DATABASE_URL'] ?? null;

        if (!$databaseUrl) {
            throw new RuntimeException('DATABASE_URL is not configured');
        }

        $databaseUrl = parse_url($databaseUrl);

        if ($databaseUrl === false) {
            throw new RuntimeException('Invalid DATABASE_URL');
        }

        $username = $databaseUrl['user'];
        $password = $databaseUrl['pass'];
        $host = $databaseUrl['host'];
        $port = $databaseUrl['port'] ?? 5432;
        $databaseName = ltrim($databaseUrl['path'], '/');

        $dsn = "pgsql:host=$host;port=$port;dbname=$databaseName";
        $connection = new PDO($dsn, $username, $password);

        $connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        $connection->exec("SET statement_timeout = '5s'");

        return $connection;
    },
    PhpRenderer::class => function () {
        $renderer = new PhpRenderer(__DIR__ . '/../templates');
        $renderer->setLayout('layouts/main.phtml');
        return $renderer;
    },
    'flash' => function () {
        return new Messages();
    }
]);

$app = AppFactory::createFromContainer($container);
$app->addErrorMiddleware(false, true, true);

$router = $app->getRouteCollector()->getRouteParser();
$urlRepository = $container->get(UrlRepository::class);
$urlCheckRepository = $container->get(UrlCheckRepository::class);

$app->get('/', function ($request, $response) {
    $flash = $this->get('flash')->getMessages();
    $templateData = [
        'page' => 'Анализатор страниц',
        'flash' => $flash,
    ];

    return $this->get(PhpRenderer::class)->render($response, 'index.phtml', $templateData);
})->setName('analyser.index');

$app->get('/urls', function ($request, $response) use ($urlRepository) {
    $flash = $this->get('flash')->getMessages();
    $templateData = [
        'flash' => $flash,
        'page' => 'Сайты',
        'urls' => $urlRepository->findAll()
    ];

    return $this->get(PhpRenderer::class)->render($response, 'urls/index.phtml', $templateData);
})->setName('analyser.urls.index');

$app->get('/urls/{id:[0-9]+}', function ($request, $response, array $args) use ($router, $urlRepository, $urlCheckRepository) {
    $urlId = (int) $args['id'];
    $url = $urlRepository->find($urlId);

    if ($url === null) {
        $this->get('flash')->addMessage('error', 'Произошла ошибка при проверке, страница не существует');
        return $response->withHeader('Location', $router->urlFor('analyser.index'))->withStatus(302);
    }

    $urlChecks = $urlCheckRepository->findByUrlId($urlId);

    $templateData = [
        'url' => $url,
        'urlChecks' => $urlChecks,
        'flash' => $this->get('flash')->getMessages()
    ];
    return $this->get(PhpRenderer::class)->render($response, 'urls/show.phtml', $templateData);
})->setName('analyser.urls.show');

$app->post('/urls', function ($request, $response) use ($urlRepository, $router) {
    $submittedUrl = $request->getParsedBodyParam('url');
    if (!is_string($submittedUrl)) {
        $submittedUrl = '';
    }

    $validator = new Validator(['url' => $submittedUrl]);

    $validator->rule('required', 'url')->message('URL не должен быть пустым');
    $validator->rule('url', 'url')->message('Некорректный URL');
    $validator->rule('lengthMax', 'url', 255)->message('URL превышает 255 символов');
    $isValid = $validator->validate();

    if ($isValid && $urlRepository->isUrlExists($submittedUrl)) {
        $validator->error('url', 'Страница уже существует');
    }

    if (empty($validator->errors())) {
        $url = Url::fromArray(['name' => $submittedUrl]);
        $urlId = $urlRepository->save($url);

        $this->get('flash')->addMessage('success', 'Страница успешно добавлена');

        return $response
        ->withHeader('Location', $router->urlFor('analyser.urls.show', ['id' => $urlId]))
        ->withStatus(303);
    }

    $validationErrors = $validator->errors();
    $urlValidationErrors = $validationErrors['url'] ?? [];

    foreach ($urlValidationErrors as $validationError) {
        $this->get('flash')->addMessage('error', $validationError);
    }

    return $response->withHeader('Location', $router->urlFor('analyser.index'))->withStatus(303);
});

$app->post('/urls/{id:[0-9]+}/checks', function ($request, $response, array $args) use ($urlRepository, $urlCheckRepository, $router) {
    $urlId = (int) $args['id'];
    $url = $urlRepository->find($urlId);

    if ($url === null) {
        $this->get('flash')->addMessage('error', 'Произошла ошибка при проверке, страница не существует');
        return $response->withHeader('Location', $router->urlFor('analyser.index'))->withStatus(302);
    }

    $urlChecker = new UrlChecker($url->name);
    $httpResponse = $urlChecker->check();
    if ($httpResponse === null) {
        $this->get('flash')->addMessage('error', 'Произошла ошибка при проверке, не удалось подключиться');
        return $response->withHeader('Location', $router->urlFor('analyser.urls.show', ['id' => $urlId]))
            ->withStatus(303);
    }

    $statusCode = $httpResponse->getStatusCode();
    $htmlContent = (string) $httpResponse->getBody();
    $parsedHtml = new HtmlParser($htmlContent)->parse();

    $checkData = UrlCheck::fromArray(
        [
            'url_id' => $urlId,
            'status_code' => $statusCode,
            'title' => $parsedHtml['title'],
            'h1' => $parsedHtml['h1'],
            'description' => $parsedHtml['description']
        ]
    );

    $urlCheckRepository->save($checkData);
    $this->get('flash')->addMessage('success', 'Страница успешно проверена');

    return $response
        ->withHeader('Location', $router->urlFor('analyser.urls.show', ['id' => $urlId]))
        ->withStatus(302);
});

$app->run();
