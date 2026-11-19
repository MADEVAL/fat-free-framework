<?php

declare(strict_types=1);

namespace Tests\Integration\Db\GeneratedColumns;

use PHPUnit\Framework\TestCase;

/**
 * Shared cases: generated (computed) columns are read-only for
 * DB\SQL\Mapper. Each provider subclass connects and creates
 * table ff_generated with:
 *   id        auto-increment primary key
 *   email     plain NOT NULL text
 *   email_lc  generated LOWER(email), with a unique index
 *   email_len generated length of email
 */
abstract class GeneratedColumnTestCase extends TestCase
{
    /** @var array<string,\DB\SQL|null> one connection per provider */
    private static array $connections = [];

    protected \DB\SQL $db;

    abstract protected static function connect(): ?\DB\SQL;

    abstract protected function createTable(): void;

    public static function tearDownAfterClass(): void
    {
        $db = self::$connections[static::class] ?? null;
        if ($db !== null) {
            static::dropTable($db, 'ff_generated');
        }
        unset(self::$connections[static::class]);
    }

    protected static function dropTable(\DB\SQL $db, string $table): void
    {
        $db->exec('DROP TABLE IF EXISTS ' . $db->quotekey($table));
    }

    protected function setUp(): void
    {
        if (!array_key_exists(static::class, self::$connections)) {
            self::$connections[static::class] = static::connect();
        }
        $db = self::$connections[static::class];
        if ($db === null) {
            $this->markTestSkipped(static::class . ': database not reachable');
        }
        $this->db = $db;
        static::dropTable($db, 'ff_generated');
        $this->createTable();
    }

    protected function mapper(): \DB\SQL\Mapper
    {
        return new \DB\SQL\Mapper($this->db, 'ff_generated');
    }

    protected function seed(string $email): \DB\SQL\Mapper
    {
        $m = $this->mapper();
        $m->email = $email;
        $m->save();
        return $m;
    }

    protected function reload($id): \DB\SQL\Mapper
    {
        $m = $this->mapper();
        $m->load(['id=?', $id]);
        $this->assertFalse($m->dry(), 'row ' . $id . ' not found');
        return $m;
    }

    public function testSchemaFlagsGeneratedColumns(): void
    {
        $schema = $this->db->schema('ff_generated');
        $this->assertSame(['id', 'email', 'email_lc', 'email_len'], array_keys($schema));
        $this->assertTrue($schema['email_lc']['generated']);
        $this->assertTrue($schema['email_len']['generated']);
        $this->assertFalse($schema['id']['generated']);
        $this->assertFalse($schema['email']['generated']);

        $m = $this->mapper();
        $this->assertTrue($m->generated('email_lc'));
        $this->assertFalse($m->generated('email'));
        $this->assertFalse($m->generated('no_such_field'));
    }

    public function testInsertNewRecordReadsGeneratedValueBack(): void
    {
        $m = $this->seed('Alice@Example.COM');
        $this->assertGreaterThan(0, (int) $m->id);
        $this->assertSame('alice@example.com', $m->email_lc);
        $this->assertSame(17, (int) $m->email_len);
    }

    public function testLoadAndFindReadGeneratedValues(): void
    {
        $m = $this->reload($this->seed('Bob@X.io')->id);
        $this->assertSame('bob@x.io', $m->email_lc);
        $this->assertSame(8, (int) $m->email_len);
        $this->assertSame('bob@x.io', $m->cast()['email_lc']);
        $this->assertCount(1, $this->mapper()->find(['email_lc=?', 'bob@x.io']));
    }

    public function testUpdateLoadedRecord(): void
    {
        $id = $this->seed('Carol@X.io')->id;
        $m = $this->reload($id);
        $m->email = 'CAROLINE@X.io';
        $m->update();

        $m = $this->reload($id);
        $this->assertSame('caroline@x.io', $m->email_lc);
        $this->assertSame(13, (int) $m->email_len);
    }

    public function testInsertOnLoadedRecordDuplicatesWithoutGeneratedColumns(): void
    {
        $first = $this->seed('Dave@X.io');
        $m = $this->reload($first->id);
        $m->email = 'Dave2@X.io';
        $m->insert(); // used to fail: generated columns were in the INSERT

        $this->assertNotEquals($first->id, $m->id);
        $this->assertSame('dave2@x.io', $m->email_lc);
        $this->assertSame(2, $this->mapper()->count());
        $this->assertSame('dave@x.io', $this->reload($first->id)->email_lc);
    }

    public function testUniqueIndexOnGeneratedColumnStillEnforced(): void
    {
        $this->seed('eve@x.io');
        $this->expectException(\PDOException::class);
        $this->seed('EVE@X.IO');
    }

    public function testSetOnGeneratedColumnIsIgnored(): void
    {
        $id = $this->seed('Frank@X.io')->id;
        $m = $this->reload($id);

        $m->email_lc = 'hacked';
        $m->set('email_len', 999);
        $this->assertFalse($m->changed('email_lc'));
        $this->assertFalse($m->changed('email_len'));
        $this->assertFalse($m->changed());
        $this->assertSame('frank@x.io', $m->email_lc);

        $m->email = 'Frank2@X.io';
        $m->update();
        $m = $this->reload($id);
        $this->assertSame('frank2@x.io', $m->email_lc);
        $this->assertSame(11, (int) $m->email_len);
    }

    public function testSetOnGeneratedColumnOfNewRecordThenInsert(): void
    {
        $m = $this->mapper();
        $m->email = 'Gina@X.io';
        $m->email_lc = 'ignored';
        $m->insert();
        $this->assertSame('gina@x.io', $m->email_lc);
    }

    public function testCopyfromSkipsGeneratedColumns(): void
    {
        $id = $this->seed('Hank@X.io')->id;
        $m = $this->reload($id);
        $row = $m->cast();
        $row['email'] = 'HANK2@X.io';
        $row['email_lc'] = 'bogus';
        $row['email_len'] = -1;

        $m->copyfrom($row);
        $m->save();
        $m = $this->reload($id);
        $this->assertSame('hank2@x.io', $m->email_lc);
        $this->assertSame(10, (int) $m->email_len);
    }

    public function testUpdateAllIgnoresGeneratedColumns(): void
    {
        $this->seed('a@x.io');
        $this->seed('b@x.io');
        $m = $this->mapper();
        $m->email_lc = 'bogus';
        $this->assertSame(0, $m->updateAll());
    }

    public function testRequiredIsFalseForGeneratedColumns(): void
    {
        $m = $this->mapper();
        $this->assertTrue($m->required('email'));
        $this->assertFalse($m->required('email_lc'));
    }

    public function testTableWithoutGeneratedColumnsHasNoFlags(): void
    {
        static::dropTable($this->db, 'ff_plain');
        $this->db->exec('CREATE TABLE ff_plain (id INT PRIMARY KEY, name VARCHAR(32))');
        try {
            $schema = $this->db->schema('ff_plain');
            $this->assertSame(['id', 'name'], array_keys($schema));
            $this->assertFalse($schema['id']['generated']);
            $this->assertFalse($schema['name']['generated']);
        } finally {
            static::dropTable($this->db, 'ff_plain');
        }
    }
}
