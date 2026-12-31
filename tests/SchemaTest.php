<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\gii;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use yii\gii\generators\model\Generator as ModelGenerator;

/**
 * @phpstan-type RelationSets array<int, list<string|array<string, string>>>
 *
 * SchemaTest checks that Gii model generator supports multiple schemas
 */
#[Group('pgsql')]
final class SchemaTest extends GiiTestCase
{
    protected string $driverName = 'pgsql';

    public function testPrefixesGenerator(): void
    {
        $generator = new ModelGenerator();
        $generator->template = 'default';
        $generator->tableName = 'schema1.*';
        $generator->generateRelationsFromCurrentSchema = false;

        $files = $generator->generate();

        self::assertCount(5, $files);
        self::assertSame('Schema1Table1', basename($files[3]->path, '.php'));
        self::assertSame('Schema1Table2', basename($files[4]->path, '.php'));
    }

    /** @return list<array{string, string, int, bool, RelationSets}> */
    public static function relationsProvider(): array
    {
        return [
            // useClassConstant = false
            ['default', 'schema1.*', 5, false, [
                0 => [ // relations from junction1 table
                    "\$this->hasOne(Schema1Table1::className(), ['id' => 'table1_id']);",
                    "\$this->hasOne(Schema1MultiPk::className(), ['id1' => 'multi_pk_id1', 'id2' => 'multi_pk_id2']);",
                ],
                2 => [ // relations from multi_pk table
                    [
                        ModelGenerator::JUNCTION_RELATION_VIA_TABLE =>
                            "\$this->hasMany(Schema1Table1::className(), ['id' => 'table1_id'])->viaTable('junction1', ['multi_pk_id1' => 'id1', 'multi_pk_id2' => 'id2']);",
                        ModelGenerator::JUNCTION_RELATION_VIA_MODEL =>
                            "\$this->hasMany(Schema1Table1::className(), ['id' => 'table1_id'])->via('schema1Junction1s');",
                    ],
                    [
                        ModelGenerator::JUNCTION_RELATION_VIA_TABLE =>
                            "\$this->hasMany(Schema1Table1::className(), ['id' => 'table1_id'])->viaTable('junction2', ['multi_pk_id1' => 'id1', 'multi_pk_id2' => 'id2']);",
                        ModelGenerator::JUNCTION_RELATION_VIA_MODEL =>
                            "\$this->hasMany(Schema1Table1::className(), ['id' => 'table1_id'])->via('schema1Junction2s');",
                    ],
                    "\$this->hasMany(Schema1Junction1::className(), ['multi_pk_id1' => 'id1', 'multi_pk_id2' => 'id2']);",
                    "\$this->hasMany(Schema1Junction2::className(), ['multi_pk_id1' => 'id1', 'multi_pk_id2' => 'id2']);",
                ],
                3 => [ // relations from table1 table
                    "\$this->hasMany(Schema2Table1::className(), ['fk1' => 'fk2', 'fk2' => 'fk1']);",
                    "\$this->hasMany(Schema2Table1::className(), ['fk3' => 'fk4', 'fk4' => 'fk3']);",
                    "\$this->hasOne(Schema2Table2::className(), ['fk1' => 'fk1', 'fk2' => 'fk2']);",
                    [
                        ModelGenerator::JUNCTION_RELATION_VIA_TABLE =>
                            "\$this->hasMany(Schema1MultiPk::className(), ['id1' => 'multi_pk_id1', 'id2' => 'multi_pk_id2'])->viaTable('junction1', ['table1_id' => 'id']);",
                        ModelGenerator::JUNCTION_RELATION_VIA_MODEL =>
                            "\$this->hasMany(Schema1MultiPk::className(), ['id1' => 'multi_pk_id1', 'id2' => 'multi_pk_id2'])->via('schema1Junction1s');",
                    ],
                    [
                        ModelGenerator::JUNCTION_RELATION_VIA_TABLE =>
                            "\$this->hasMany(Schema1MultiPk::className(), ['id1' => 'multi_pk_id1', 'id2' => 'multi_pk_id2'])->viaTable('junction2', ['table1_id' => 'id']);",
                        ModelGenerator::JUNCTION_RELATION_VIA_MODEL =>
                            "\$this->hasMany(Schema1MultiPk::className(), ['id1' => 'multi_pk_id1', 'id2' => 'multi_pk_id2'])->via('schema1Junction2s');",
                    ],
                    "\$this->hasMany(Schema1Junction1::className(), ['table1_id' => 'id']);",
                    "\$this->hasMany(Schema1Junction2::className(), ['table1_id' => 'id']);",
                ],
            ]],
            ['default', 'schema2.*', 2, false, [
                0 => [
                    "\$this->hasOne(Schema1Table1::className(), ['fk2' => 'fk1', 'fk1' => 'fk2']);",
                    "\$this->hasOne(Schema1Table1::className(), ['fk4' => 'fk3', 'fk3' => 'fk4']);",
                    "\$this->hasOne(Schema2Table2::className(), ['fk5' => 'fk5', 'fk6' => 'fk6']);",
                ],
            ]],

            // useClassConstant = true
            ['default', 'schema1.*', 5, true, [
                0 => [ // relations from junction1 table
                    "\$this->hasOne(Schema1Table1::class, ['id' => 'table1_id']);",
                    "\$this->hasOne(Schema1MultiPk::class, ['id1' => 'multi_pk_id1', 'id2' => 'multi_pk_id2']);",
                ],
                2 => [ // relations from multi_pk table
                    [
                        ModelGenerator::JUNCTION_RELATION_VIA_TABLE =>
                            "\$this->hasMany(Schema1Table1::class, ['id' => 'table1_id'])->viaTable('junction1', ['multi_pk_id1' => 'id1', 'multi_pk_id2' => 'id2']);",
                        ModelGenerator::JUNCTION_RELATION_VIA_MODEL =>
                            "\$this->hasMany(Schema1Table1::class, ['id' => 'table1_id'])->via('schema1Junction1s');",
                    ],
                    [
                        ModelGenerator::JUNCTION_RELATION_VIA_TABLE =>
                            "\$this->hasMany(Schema1Table1::class, ['id' => 'table1_id'])->viaTable('junction2', ['multi_pk_id1' => 'id1', 'multi_pk_id2' => 'id2']);",
                        ModelGenerator::JUNCTION_RELATION_VIA_MODEL =>
                            "\$this->hasMany(Schema1Table1::class, ['id' => 'table1_id'])->via('schema1Junction2s');",
                    ],
                    "\$this->hasMany(Schema1Junction1::class, ['multi_pk_id1' => 'id1', 'multi_pk_id2' => 'id2']);",
                    "\$this->hasMany(Schema1Junction2::class, ['multi_pk_id1' => 'id1', 'multi_pk_id2' => 'id2']);",
                ],
                3 => [ // relations from table1 table
                    "\$this->hasMany(Schema2Table1::class, ['fk1' => 'fk2', 'fk2' => 'fk1']);",
                    "\$this->hasMany(Schema2Table1::class, ['fk3' => 'fk4', 'fk4' => 'fk3']);",
                    "\$this->hasOne(Schema2Table2::class, ['fk1' => 'fk1', 'fk2' => 'fk2']);",
                    [
                        ModelGenerator::JUNCTION_RELATION_VIA_TABLE =>
                            "\$this->hasMany(Schema1MultiPk::class, ['id1' => 'multi_pk_id1', 'id2' => 'multi_pk_id2'])->viaTable('junction1', ['table1_id' => 'id']);",
                        ModelGenerator::JUNCTION_RELATION_VIA_MODEL =>
                            "\$this->hasMany(Schema1MultiPk::class, ['id1' => 'multi_pk_id1', 'id2' => 'multi_pk_id2'])->via('schema1Junction1s');",
                    ],
                    [
                        ModelGenerator::JUNCTION_RELATION_VIA_TABLE =>
                            "\$this->hasMany(Schema1MultiPk::class, ['id1' => 'multi_pk_id1', 'id2' => 'multi_pk_id2'])->viaTable('junction2', ['table1_id' => 'id']);",
                        ModelGenerator::JUNCTION_RELATION_VIA_MODEL =>
                            "\$this->hasMany(Schema1MultiPk::class, ['id1' => 'multi_pk_id1', 'id2' => 'multi_pk_id2'])->via('schema1Junction2s');",
                    ],
                    "\$this->hasMany(Schema1Junction1::class, ['table1_id' => 'id']);",
                    "\$this->hasMany(Schema1Junction2::class, ['table1_id' => 'id']);",
                ],
            ]],
            ['default', 'schema2.*', 2, true, [
                0 => [
                    "\$this->hasOne(Schema1Table1::class, ['fk2' => 'fk1', 'fk1' => 'fk2']);",
                    "\$this->hasOne(Schema1Table1::class, ['fk4' => 'fk3', 'fk3' => 'fk4']);",
                    "\$this->hasOne(Schema2Table2::class, ['fk5' => 'fk5', 'fk6' => 'fk6']);",
                ],
            ]],
        ];
    }

    /** @param RelationSets $relationSets */
    #[DataProvider('relationsProvider')]
    public function testViaTableRelationsGenerator(string $template, string $tableName, int $filesCount, bool $useClassConstant, array $relationSets): void
    {
        $this->relationsGeneratorTest($template, $tableName, $filesCount, $useClassConstant, $relationSets, ModelGenerator::JUNCTION_RELATION_VIA_TABLE);
    }

    /** @param RelationSets $relationSets */
    #[DataProvider('relationsProvider')]
    public function testViaModelRelationsGenerator(string $template, string $tableName, int $filesCount, bool $useClassConstant, array $relationSets): void
    {
        $this->relationsGeneratorTest($template, $tableName, $filesCount, $useClassConstant, $relationSets, ModelGenerator::JUNCTION_RELATION_VIA_MODEL);
    }

    /** @param RelationSets $relationSets */
    private function relationsGeneratorTest(string $template, string $tableName, int $filesCount, bool $useClassConstant, array $relationSets, string $generateViaRelationMode): void
    {
        $generator = new ModelGenerator();
        $generator->template = $template;
        $generator->tableName = $tableName;
        $generator->generateRelationsFromCurrentSchema = false;
        $generator->useClassConstant = $useClassConstant;
        $generator->generateJunctionRelationMode = $generateViaRelationMode;

        $files = $generator->generate();
        self::assertCount($filesCount, $files);

        foreach ($relationSets as $index => $relations) {
            $modelCode = $files[$index]->content;
            $modelClass = basename($files[$index]->path, '.php');

            foreach ($relations as $relation) {
                if (is_array($relation)) {
                    $relation = $relation[$generateViaRelationMode];
                }
                self::assertStringContainsString($relation, $modelCode, $modelClass);
            }
        }
    }
}
