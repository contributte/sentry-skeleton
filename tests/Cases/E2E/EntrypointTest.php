<?php declare(strict_types = 1);

namespace Tests\Cases\E2E;

use App\Bootstrap;
use Contributte\Sentry\Tracy\MultiLogger;
use Contributte\Utils\FileSystem;
use Nette\Application\Application as WebApplication;
use Nette\DI\Container;
use Sentry\DataCollection\HttpMessageType;
use Sentry\DataCollection\KeyValueCollectionBehavior;
use Sentry\SentrySdk;
use Tester\Assert;
use Tester\TestCase;
use Tests\Toolkit\Tests;
use Tracy\Debugger;

require_once __DIR__ . '/../../bootstrap.php';

final class EntrypointTest extends TestCase
{

	public function setUp(): void
	{
		parent::setUp();

		if (!file_exists(Tests::ROOT_PATH . '/config/local.neon')) {
			FileSystem::copy(
				Tests::ROOT_PATH . '/config/local.neon.example',
				Tests::ROOT_PATH . '/config/local.neon'
			);
		}
	}

	public function testWeb(): void
	{
		$container = Bootstrap::boot()->createContainer();
		$container->getByType(WebApplication::class);

		Assert::type(Container::class, $container);
	}

	public function testSentry(): void
	{
		$container = Bootstrap::boot()->createContainer();
		$client = SentrySdk::getClient();

		Assert::same($container->getService('sentry.client'), $client);
		Assert::type(MultiLogger::class, Debugger::getLogger());

		// Sentry SDK ignores invalid options silently, so check that they are really used
		$options = $client->getOptions();
		$dataCollection = $options->getDataCollection();

		Assert::notNull($options->getDsn());
		Assert::same([realpath(Tests::ROOT_PATH)], $options->getPrefixes());
		Assert::false($dataCollection->shouldCollectUserInfo());
		Assert::true($dataCollection->getCookies()->isOff());
		Assert::equal([HttpMessageType::incomingRequest()], $dataCollection->getHttpBodies());
		Assert::same(KeyValueCollectionBehavior::MODE_DENY_LIST, $dataCollection->getHttpHeaders()['request']->getMode());
		Assert::contains('x-forwarded-for', $dataCollection->getHttpHeaders()['request']->getTerms());
	}

}

(new EntrypointTest())->run();
