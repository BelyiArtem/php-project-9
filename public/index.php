<?php

require_once __DIR__ . '/../vendor/autoload.php';

use DI\Container;
use Slim\Factory\AppFactory;
use Slim\Flash\Messages;
use Slim\Views\PhpRenderer;
use App\UrlRepository;
use Valitron\Validator;
use App\Url;
use App\UrlCheckRepository;
use App\UrlCheck;

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

session_start();

$container = new Container();
$container->set('renderer', function () {
    return new PhpRenderer(__DIR__ . '/../templates');
});

$databaseUrl = parse_url($_ENV['DATABASE_URL']);
$username = $databaseUrl['user'];
$password = $databaseUrl['pass'];
$host = $databaseUrl['host'];
$port = $databaseUrl['port'];
$dbName = ltrim($databaseUrl['path'], '/');

$container->set(\PDO::class, function () use ($host, $port, $dbName, $username, $password) {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbName";

    $conn = new \PDO($dsn, $username, $password);

    $conn->setAttribute(
        \PDO::ATTR_DEFAULT_FETCH_MODE,
        \PDO::FETCH_ASSOC
    );

    return $conn;
});

//$initFilePath = implode('/', [dirname(__DIR__), 'init.sql']);
//$initSql = file_get_contents($initFilePath);
//$container->get(\PDO::class)->exec($initSql);

$container->set('flash', function () {
    return new Messages();
});

$app = AppFactory::createFromContainer($container);
$app->addErrorMiddleware(true, true, true);

$router = $app->getRouteCollector()->getRouteParser();
/** @var \App\UrlRepository */
$repo = $container->get(UrlRepository::class);
$repoChecks = $container->get(UrlCheckRepository::class);

$app->get('/', function ($request, $response) {
    $flash = $this->get('flash')->getMessages();
    $params = [
        'flash' => $flash,
    ];

    return $this->get('renderer')->render($response, 'index.phtml', $params);
})->setName('analyser.index');

$app->get('/urls', function ($request, $response) use ($repo) {
    $flash = $this->get('flash')->getMessages();
    $params = [
        'flash' => $flash,
        'urls' => $repo->getEntities()
    ];

    return $this->get('renderer')->render($response, 'urls/index.phtml', $params);
})->setName('analyser.urls.index');

$app->get('/urls/{id}', function ($request, $response, array $args) use ($router, $repo, $repoChecks) {
    $flash = $this->get('flash')->getMessages();
    $id = (int) $args['id'];
    $url = $repo->find($id);

    if ($url === null) {
        $this->get('flash')->addMessage('false', 'Произошла ошибка при проверке, страница не существует');
        return $response->withHeader('Location', $router->urlFor('analyser.index'))->withStatus(404);
    }

    $checks = $repoChecks->findByUrlId($id);

    $params = [
        'url' => $url,
        'checks' => $checks,
        'flash' => $flash,
        'errors' => [],
    ];
    return $this->get('renderer')->render($response, 'urls/show.phtml', $params);
})->setName('analyser.urls.show');

$app->post('/urls', function ($request, $response) use ($repo, $router) {
    $postData = $request->getParsedBodyParam('url');
    if (!is_string($postData)) {
        $postData = '';
    }

    $validator = new Validator(['url' => $postData]);

    $validator->rule('required', 'url')->message('URL не должен быть пустым');
    $validator->rule('url', 'url')->message('Некорректный URL');
    $validator->rule('lengthMax', 'url', 255)->message('URL превышает 255 символов');
    $validator->validate();

    $urlExists = $repo->isUrlExists($postData);

    if ($urlExists) {
        $validator->error('url', 'Страница уже существует');
    }

    if (empty($validator->errors())) {
        $url = Url::fromArray(['name' => $postData]);
        $id = $repo->save($url);

        $this->get('flash')->addMessage('success', 'Страница успешно добавлена');

        return $response
        ->withHeader('Location', $router->urlFor('analyser.urls.show', ['id' => $id]))
        ->withStatus(302);
    }

    $errors = $validator->errors();
    $urlErrors = $errors['url'] ?? [];

    foreach ($urlErrors as $error) {
        $this->get('flash')->addMessage('error', $error);
    }

    return $response->withHeader('Location', $router->urlFor('analyser.index'))->withStatus(422);
});

$app->post('/urls/{id}/checks', function ($request, $response, array $args) use ($repo, $repoChecks, $router) {
    $id = (int) $args['id'];
    $url = $repo->find($id);

    if ($url === null) {
        $this->get('flash')->addMessage('false', 'Произошла ошибка при проверке, страница не существует');
        return $response->withHeader('Location', $router->urlFor('analyser.index'))->withStatus(404);
    }

    $checkData = UrlCheck::fromArray(['url_id' => $id, 'status_code' => 200, 'title' => 'test']);
    $repoChecks->save($checkData);
    $this->get('flash')->addMessage('success', 'Страница успешно проверена');

    return $response
        ->withHeader('Location', $router->urlFor('analyser.urls.show', ['id' => $id]))
        ->withStatus(302);
});

$app->run();
