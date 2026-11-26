<?php
/**
 * Firmenfilter der globalen Suche (J4 Infra): Technik, Consulting, Services und LWL finden alles außer Infra,
 * Infra findet nur Infra.
 */

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../lib/searcheverywhere.lib.php';

final class EntityFilterTest extends TestCase
{
	/**
	 * @return array<string, array{string, int[]}>
	 */
	public static function entityLists(): array
	{
		return array(
			'leer' => array('', array()),
			'nur Leerzeichen' => array('   ', array()),
			'eine Firma' => array('6', array(6)),
			'mehrere, unsortiert, doppelt' => array('7, 6,6', array(6, 7)),
			'Semikolon und Leerzeichen' => array('6; 7 8', array(6, 7, 8)),
			'Müll wird ignoriert' => array('6,abc,-3,0,2.5,1)', array(6)),
			'SQL-Versuch ergibt keine Firma' => array('6) OR 1=1 --', array()),
		);
	}

	/**
	 * @param int[] $expected
	 */
	#[DataProvider('entityLists')]
	public function testParseEntityList(string $value, array $expected): void
	{
		$this->assertSame($expected, searcheverywhereParseEntityList($value));
	}

	public function testOhneEinstellungKeinFilterWieBisher(): void
	{
		$this->assertSame('', searcheverywhereEntityFilterSql('llx_facture.entity', 1, false, ''));
	}

	public function testTechnikSchliesstInfraAus(): void
	{
		foreach (array(1, 2, 3, 5) as $entity) {
			$this->assertSame(' AND llx_facture.entity NOT IN (6) ', searcheverywhereEntityFilterSql('llx_facture.entity', $entity, false, '6'));
		}
	}

	public function testInfraNurEigeneFirma(): void
	{
		$this->assertSame(' AND llx_facture.entity = 6 ', searcheverywhereEntityFilterSql('llx_facture.entity', 6, true, ''));
	}

	public function testNurEigeneFirmaGehtVorAusschluss(): void
	{
		$this->assertSame(' AND llx_facture.entity = 6 ', searcheverywhereEntityFilterSql('llx_facture.entity', 6, true, '1,2'));
	}

	public function testEigeneFirmaWirdNieAusgeschlossen(): void
	{
		$this->assertSame('', searcheverywhereEntityFilterSql('llx_facture.entity', 6, false, '6'));
		$this->assertSame(' AND llx_facture.entity NOT IN (6) ', searcheverywhereEntityFilterSql('llx_facture.entity', 1, false, '1,6'));
	}

	public function testUngueltigerWertFiltertNichts(): void
	{
		$this->assertSame('', searcheverywhereEntityFilterSql('llx_facture.entity', 1, false, 'Infra'));
	}
}
