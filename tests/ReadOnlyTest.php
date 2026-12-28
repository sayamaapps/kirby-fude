<?php

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Sayamaapps\Fude\Config;

/**
 * `actions => []` declares a read-only collection: the schema lists its
 * fields and entries so the bot can read them, but no draft can change it.
 */
#[CoversClass(Config::class)]
#[RunTestsInSeparateProcesses]
final class ReadOnlyTest extends TestCase
{
	public function testBehaviour(): void
	{
		[$tmp, $app] = fude_fixture();
		try {
			$options = fude_declare($tmp, 'readonly', <<<'PHP'
            ['collections' => [
                'profil' => [
                    'kind' => 'page', 'page' => 'standort',
                    'actions' => [],
                    'fields' => ['kurzname' => ['type' => 'text']],
                ],
            ]]
            PHP);

			[$code, $json] = fude_call($app, 'schema', options: $options);
			same(200, $code, 'Schema');
			$profil = $json['collections']['profil'];
			$namen = array_map(static fn ($e) => $e['kurzname'], $profil['entries']);
			same([[], ['Standort']], [$profil['actions'], $namen], 'Schema shows entries, no actions');

			foreach (['update', 'create', 'delete'] as $action) {
				[$code, $j] = fude_call($app, 'draft', ['collection' => 'profil', 'action' => $action, 'fields' => ['kurzname' => 'x']], options: $options);
				same(422, $code, "Draft $action refused", $j);
			}
			same(false, $app()->page('standort')->version('changes')->exists(), 'Refusals write nothing');
		} finally {
			cleanup($tmp);
		}
	}
}
