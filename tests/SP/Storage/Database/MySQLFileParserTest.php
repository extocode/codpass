<?php

namespace SP\Tests\Storage\Database;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SP\Storage\Database\MySQLFileParser;
use SP\Storage\File\FileHandler;

/**
 * The installer and the database upgrade use this parser.
 * These tests parse each SQL file that codPass supplies.
 */
#[Group('unit')]
class MySQLFileParserTest extends TestCase
{
    public function testParseInstallSchema(): void
    {
        $queries = (new MySQLFileParser(new FileHandler(SQL_PATH . DIRECTORY_SEPARATOR . 'dbstructure.sql')))->parse();

        $this->assertNotEmpty($queries);
        $this->assertNotEmpty(preg_grep('/^CREATE TABLE `Account`/', $queries));

        foreach ($queries as $query) {
            $this->assertStringEndsNotWith(';', $query);
        }
    }

    public function testParseUpgradeFiles(): void
    {
        $files = array_diff(glob(SQL_PATH . DIRECTORY_SEPARATOR . '*.sql'), [SQL_PATH . DIRECTORY_SEPARATOR . 'dbstructure.sql']);

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $queries = (new MySQLFileParser(new FileHandler($file)))->parse('$$');

            $this->assertNotEmpty($queries, $file);

            foreach ($queries as $query) {
                $this->assertStringEndsNotWith('$$', $query, $file);
            }
        }
    }
}
