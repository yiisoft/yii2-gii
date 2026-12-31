<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\gii\generators;

use PHPUnit\Framework\Attributes\DataProvider;
use yii\db\mysql\ColumnSchema;
use yii\db\TableSchema;
use yii\gii\CodeFile;
use yii\gii\generators\model\Generator as ModelGenerator;
use yiiunit\gii\GiiTestCase;

/**
 * @phpstan-type Relation array{name: string, relation: string, expected: bool}
 * @phpstan-type Column array{columnName: string, propertyRow: string}
 *
 * ModelGeneratorTest checks that Gii model generator produces valid results
 */
final class ModelGeneratorTest extends GiiTestCase
{
    public function testDefaultUseClassConstant(): void
    {
        $generator = new ModelGenerator();
        self::assertTrue($generator->useClassConstant);

        $generator = new ModelGenerator([
            'useClassConstant' => false,
        ]);
        self::assertFalse($generator->useClassConstant);

        $generator = new ModelGenerator([
            'useClassConstant' => true,
        ]);
        self::assertTrue($generator->useClassConstant);
    }

    public function testAll(): void
    {
        $generator = new ModelGenerator();
        $generator->template = 'default';
        $generator->tableName = '*';

        $generator->queryNs = 'application\models';

        $valid = $generator->validate();
        self::assertFalse($valid);
        self::assertSame('Namespace must be associated with an existing directory.', $generator->getFirstError('queryNs'));

        $generator->queryNs = 'app\models';

        $valid = $generator->validate();
        self::assertTrue($valid, 'Validation failed: ' . print_r($generator->getErrors(), true));

        $files = $generator->generate();
        self::assertCount(12, $files);
        $expectedNames = [
            'Attribute.php',
            'BlogRtl.php',
            'Category.php',
            'CategoryPhoto.php',
            'Customer.php',
            'IdentityProvider.php',
            'Organization.php',
            'Product.php',
            'ProductLanguage.php',
            'Profile.php',
            'Supplier.php',
            'UserRtl.php',
        ];
        $fileNames = array_map(static fn (CodeFile $file): string => basename($file->path), $files);
        sort($fileNames);
        self::assertSame($expectedNames, $fileNames);
    }

    public function testInverseRelations(): void
    {
        $generator = new ModelGenerator([
            'tableName' => 'category_photo',
            'generateRelations' => ModelGenerator::RELATIONS_ALL_INVERSE,
        ]);

        $code = $generator->generate()[0]->content;
        self::assertStringContainsString("->hasOne(Category::class, ['id' => 'category_id'])->inverseOf('categoryPhotos');", $code);
    }

    /** @return list<array{string, string, bool, list<Relation>, 4?: bool}> */
    public static function relationsProvider(): array
    {
        return [
            ['category', 'Category.php', false, [
                [
                    'name' => 'function getCategoryPhotos()',
                    'relation' => "\$this->hasMany(CategoryPhoto::className(), ['category_id' => 'id']);",
                    'expected' => true,
                ],
                [
                    'name' => 'function getProduct()',
                    'relation' => "\$this->hasOne(Product::className(), ['category_id' => 'id', 'category_language_code' => 'language_code']);",
                    'expected' => true,
                ],
            ]],
            ['category_photo', 'CategoryPhoto.php', false, [
                [
                    'name' => 'function getCategory()',
                    'relation' => "\$this->hasOne(Category::className(), ['id' => 'category_id']);",
                    'expected' => true,
                ],
            ]],
            ['supplier', 'Supplier.php', false, [
                [
                    'name' => 'function getProducts()',
                    'relation' => "\$this->hasMany(Product::className(), ['supplier_id' => 'id']);",
                    'expected' => true,
                ],
                [
                    'name' => 'function getAttributes0()',
                    'relation' => "\$this->hasMany(Attribute::className(), ['supplier_id' => 'id']);",
                    'expected' => true,
                ],
                [
                    'name' => 'function getAttributes()',
                    'relation' => "\$this->hasOne(Attribute::className(), ['supplier_id' => 'id']);",
                    'expected' => false,
                ],
                [
                    'name' => 'function getProductLanguage()',
                    'relation' => "\$this->hasOne(ProductLanguage::className(), ['supplier_id' => 'id']);",
                    'expected' => true,
                ],
            ]],
            ['product', 'Product.php', false, [
                [
                    'name' => 'function getSupplier()',
                    'relation' => "\$this->hasOne(Supplier::className(), ['id' => 'supplier_id']);",
                    'expected' => true,
                ],
                [
                    'name' => 'function getCategory()',
                    'relation' => "\$this->hasOne(Category::className(), ['id' => 'category_id', 'language_code' => 'category_language_code']);",
                    'expected' => true,
                ],
                [
                    'name' => 'function getProductLanguage()',
                    'relation' => "\$this->hasOne(ProductLanguage::className(), ['supplier_id' => 'supplier_id', 'id' => 'id']);",
                    'expected' => true,
                ],
            ]],
            ['product_language', 'ProductLanguage.php', false, [
                [
                    'name' => 'function getSupplier()',
                    'relation' => "\$this->hasOne(Product::className(), ['supplier_id' => 'supplier_id', 'id' => 'id']);",
                    'expected' => true,
                ],
                [
                    'name' => 'function getSupplier0()',
                    'relation' => "\$this->hasOne(Supplier::className(), ['id' => 'supplier_id']);",
                    'expected' => true,
                ],
            ]],
            ['product_language', 'ProductLanguage.php', false, [
                [
                    'name' => 'function getProduct()',
                    'relation' => "\$this->hasOne(Product::className(), ['supplier_id' => 'supplier_id', 'id' => 'id']);",
                    'expected' => true,
                ],
                [
                    'name' => 'function getSupplier()',
                    'relation' => "\$this->hasOne(Supplier::className(), ['id' => 'supplier_id']);",
                    'expected' => true,
                ],
            ],
             true // $fromDestTable
            ],

            ['organization', 'Organization.php', false, [
                [
                    'name' => 'function getIdentityProviders()',
                    'relation' => "\$this->hasMany(IdentityProvider::className(), ['organization_id' => 'id']);",
                    'expected' => true,
                ],
            ]],
            ['identity_provider', 'IdentityProvider.php', false, [
                [
                    'name' => 'function getOrganization()',
                    'relation' => "\$this->hasOne(Organization::className(), ['id' => 'organization_id']);",
                    'expected' => true,
                ],
            ]],
            ['user_rtl', 'UserRtl.php', false, [
                [
                    'name' => 'function getBlogRtls()',
                    'relation' => "\$this->hasMany(BlogRtl::className(), ['id_user' => 'id']);",
                    'expected' => true,
                ],
            ]],
            ['blog_rtl', 'BlogRtl.php', false, [
                [
                    'name' => 'function getUser()',
                    'relation' => "\$this->hasOne(UserRtl::className(), ['id' => 'id_user']);",
                    'expected' => true,
                ],
            ]],
            ['blog_rtl', 'BlogRtl.php', false, [
                [
                    'name' => 'function getUserRtl()',
                    'relation' => "\$this->hasOne(UserRtl::className(), ['id' => 'id_user']);",
                    'expected' => true,
                ],
            ],
             true
            ],

            // useClassConstant = true
            ['category', 'Category.php', true, [
                [
                    'name' => 'function getCategoryPhotos()',
                    'relation' => "\$this->hasMany(CategoryPhoto::class, ['category_id' => 'id']);",
                    'expected' => true,
                ],
                [
                    'name' => 'function getProduct()',
                    'relation' => "\$this->hasOne(Product::class, ['category_id' => 'id', 'category_language_code' => 'language_code']);",
                    'expected' => true,
                ],
            ]],
        ];
    }

    /** @param list<Relation> $relations */
    #[DataProvider('relationsProvider')]
    public function testRelations(string $tableName, string $fileName, bool $useClassConstant, array $relations, bool $fromDestTable = false): void
    {
        $generator = new ModelGenerator();
        $generator->template = 'default';
        $generator->generateRelationsFromCurrentSchema = false;
        $generator->generateRelationNameFromDestinationTable = $fromDestTable;
        $generator->useClassConstant = $useClassConstant;
        $generator->tableName = $tableName;

        $files = $generator->generate();
        self::assertCount(1, $files);
        self::assertSame($fileName, basename($files[0]->path));

        $code = $files[0]->content;
        foreach ($relations as $relation) {
            foreach ([$relation['name'], $relation['relation']] as $fragment) {
                if ($relation['expected']) {
                    self::assertStringContainsString($fragment, $code);
                } else {
                    self::assertStringNotContainsString($fragment, $code);
                }
            }
        }
    }

    /** @return list<array{string, string, bool, list<string>}> */
    public static function rulesProvider(): array
    {
        return [
            ['category_photo', 'CategoryPhoto.php', false, [
                "[['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => Category::className(), 'targetAttribute' => ['category_id' => 'id']],",
                "[['category_id', 'display_number'], 'unique', 'targetAttribute' => ['category_id', 'display_number']],",
            ]],
            ['product', 'Product.php', false, [
                "[['supplier_id'], 'exist', 'skipOnError' => true, 'targetClass' => Supplier::className(), 'targetAttribute' => ['supplier_id' => 'id']],",
                "[['category_id', 'category_language_code'], 'exist', 'skipOnError' => true, 'targetClass' => Category::className(), 'targetAttribute' => ['category_id' => 'id', 'category_language_code' => 'language_code']],",
                "[['category_id', 'category_language_code'], 'unique', 'targetAttribute' => ['category_id', 'category_language_code']],"
            ]],
            ['product_language', 'ProductLanguage.php', false, [
                "[['supplier_id', 'id'], 'exist', 'skipOnError' => true, 'targetClass' => Product::className(), 'targetAttribute' => ['supplier_id' => 'supplier_id', 'id' => 'id']],",
                "[['supplier_id'], 'exist', 'skipOnError' => true, 'targetClass' => Supplier::className(), 'targetAttribute' => ['supplier_id' => 'id']],",
                "[['supplier_id'], 'unique']",
                "[['id', 'supplier_id', 'language_code'], 'unique', 'targetAttribute' => ['id', 'supplier_id', 'language_code']]",
                "[['id', 'supplier_id'], 'unique', 'targetAttribute' => ['id', 'supplier_id']]",
            ]],

            // useClassConstant = true
            ['product_language', 'ProductLanguage.php', true, [
                "[['supplier_id', 'id'], 'exist', 'skipOnError' => true, 'targetClass' => Product::class, 'targetAttribute' => ['supplier_id' => 'supplier_id', 'id' => 'id']],",
                "[['supplier_id'], 'exist', 'skipOnError' => true, 'targetClass' => Supplier::class, 'targetAttribute' => ['supplier_id' => 'id']],",
                "[['supplier_id'], 'unique']",
                "[['id', 'supplier_id', 'language_code'], 'unique', 'targetAttribute' => ['id', 'supplier_id', 'language_code']]",
                "[['id', 'supplier_id'], 'unique', 'targetAttribute' => ['id', 'supplier_id']]",
            ]],
        ];
    }

    /** @param list<string> $rules */
    #[DataProvider('rulesProvider')]
    public function testRules(string $tableName, string $fileName, bool $useClassConstant, array $rules): void
    {
        $generator = new ModelGenerator();
        $generator->template = 'default';
        $generator->tableName = $tableName;
        $generator->useClassConstant = $useClassConstant;

        $files = $generator->generate();
        self::assertCount(1, $files);
        self::assertSame($fileName, basename($files[0]->path));

        $code = $files[0]->content;
        foreach ($rules as $rule) {
            self::assertStringContainsString($rule, $code);
        }
    }

    public function testGenerateStandardizedCapitalsForClassNames(): void
    {
        $modelGenerator = new ModelGeneratorMock();
        $modelGenerator->standardizeCapitals = true;

        $tableNames = [
            'lower_underline_name' => 'LowerUnderlineName',
            'Ucwords_Underline_Name' => 'UcwordsUnderlineName',
            'UPPER_UNDERLINE_NAME' => 'UpperUnderlineName',
            'lower-hyphen-name' => 'LowerHyphenName',
            'Ucwords-Hyphen-Name' => 'UcwordsHyphenName',
            'UPPER-HYPHEN-NAME' => 'UpperHyphenName',
            'CamelCaseName' => 'CamelCaseName',
            'lowerUcwordsName' => 'LowerUcwordsName',
            'lowername' => 'Lowername',
            'UPPERNAME' => 'Uppername',
        ];

        foreach ($tableNames as $tableName => $expectedClassName) {
            $generatedClassName = $modelGenerator->publicGenerateClassName($tableName);
            self::assertSame($expectedClassName, $generatedClassName);
        }
    }

    public function testGenerateNotStandardizedCapitalsForClassNames(): void
    {
        $modelGenerator = new ModelGeneratorMock();
        $modelGenerator->standardizeCapitals = false;

        $tableNames = [
            'lower_underline_name' => 'LowerUnderlineName',
            'Ucwords_Underline_Name' => 'UcwordsUnderlineName',
            'UPPER_UNDERLINE_NAME' => 'UPPERUNDERLINENAME',
            'ABBRMyTable' => 'ABBRMyTable',
            'lower-hyphen-name' => 'Lower-hyphen-name',
            'Ucwords-Hyphen-Name' => 'Ucwords-Hyphen-Name',
            'UPPER-HYPHEN-NAME' => 'UPPER-HYPHEN-NAME',
            'CamelCaseName' => 'CamelCaseName',
            'lowerUcwordsName' => 'LowerUcwordsName',
            'lowername' => 'Lowername',
            'UPPERNAME' => 'UPPERNAME',
            'PARTIALUpperName' => 'PARTIALUpperName',
        ];

        foreach ($tableNames as $tableName => $expectedClassName) {
            $generatedClassName = $modelGenerator->publicGenerateClassName($tableName);
            self::assertSame($expectedClassName, $generatedClassName);
        }
    }

    public function testGenerateSingularizedClassNames(): void
    {
        $modelGenerator = new ModelGeneratorMock();
        $modelGenerator->singularize = true;

        $tableNames = [
            'clients' => 'Client',
            'client_programs' => 'ClientProgram',
            'noneexistingwords' => 'Noneexistingword',
            'noneexistingword' => 'Noneexistingword',
            'children' => 'Child',
            'good_children' => 'GoodChild',
            'user' => 'User',
        ];

        foreach ($tableNames as $tableName => $expectedClassName) {
            $generatedClassName = $modelGenerator->publicGenerateClassName($tableName);
            self::assertSame($expectedClassName, $generatedClassName);
        }
    }

    public function testGenerateNotSingularizedClassNames(): void
    {
        $modelGenerator = new ModelGeneratorMock();

        $tableNames = [
            'clients' => 'Clients',
            'client_programs' => 'ClientPrograms',
            'noneexistingwords' => 'Noneexistingwords',
            'noneexistingword' => 'Noneexistingword',
            'children' => 'Children',
            'good_children' => 'GoodChildren',
            'user' => 'User',
        ];

        foreach ($tableNames as $tableName => $expectedClassName) {
            $generatedClassName = $modelGenerator->publicGenerateClassName($tableName);
            self::assertSame($expectedClassName, $generatedClassName);
        }
    }

    /** @return list<array{tableName: string, columns: list<Column>}> */
    public static function tablePropertiesProvider(): array
    {
        return [
            [
                'tableName' => 'category_photo',
                'columns' => [
                    [
                        'columnName' => 'id',
                        'propertyRow' => '* @property int $id',
                    ],
                    [
                        'columnName' => 'category_id',
                        'propertyRow' => '* @property int $category_id',
                    ],
                    [
                        'columnName' => 'display_number',
                        'propertyRow' => '* @property int $display_number',
                    ],

                ]
            ],
            [
                'tableName' => 'product',
                'columns' => [
                    [
                        'columnName' => 'id',
                        'propertyRow' => '* @property int $id',
                    ],
                    [
                        'columnName' => 'category_id',
                        'propertyRow' => '* @property int $supplier_id',
                    ],
                    [
                        'columnName' => 'category_language_code',
                        'propertyRow' => '* @property string $category_language_code',
                    ],
                    [
                        'columnName' => 'category_id',
                        'propertyRow' => '* @property int $category_id',
                    ],
                    [
                        'columnName' => 'internal_name',
                        'propertyRow' => '* @property string|null $internal_name',
                    ],

                ]
            ],
        ];
    }

    /** @param list<Column> $columns */
    #[DataProvider('tablePropertiesProvider')]
    public function testGenerateProperties(string $tableName, array $columns): void
    {
        $generator = new ModelGenerator();
        $generator->template = 'default';
        $generator->tableName = $tableName;

        $files = $generator->generate();

        $code = $files[0]->content;
        foreach ($columns as $column) {
            self::assertStringContainsString($column['propertyRow'], $code, $column['columnName']);
        }
    }

    public function testGenerateDecimalAndMoneyProperties(): void
    {
        $generator = new ModelGeneratorMock();
        $schema = new TableSchema();
        $schema->name = 'financial_record';
        $schema->columns = [
            'amount' => new ColumnSchema([
                'name' => 'amount',
                'allowNull' => false,
                'type' => 'decimal',
                'phpType' => 'string',
                'dbType' => 'decimal(20,2)',
                'size' => 20,
                'precision' => 2,
                'isPrimaryKey' => false,
                'autoIncrement' => false,
                'unsigned' => false,
                'comment' => '',
            ]),
            'fee' => new ColumnSchema([
                'name' => 'fee',
                'allowNull' => true,
                'type' => 'money',
                'phpType' => 'string',
                'dbType' => 'money',
                'size' => null,
                'precision' => null,
                'isPrimaryKey' => false,
                'autoIncrement' => false,
                'unsigned' => false,
                'comment' => '',
            ]),
        ];

        $properties = $generator->publicGenerateProperties($schema);
        self::assertSame('string', $properties['amount']['type']);
        self::assertSame('string|null', $properties['fee']['type']);

        $params = [
            'tableName' => $schema->name,
            'className' => 'FinancialRecord',
            'queryClassName' => false,
            'tableSchema' => $schema,
            'properties' => $properties,
            'labels' => $generator->generateLabels($schema),
            'rules' => $generator->generateRules($schema),
            'relations' => [],
            'relationsClassHints' => [],
            'enum' => $generator->getEnum($schema->columns),
        ];

        $code = $generator->render('model.php', $params);
        self::assertStringContainsString('* @property string $amount', $code);
        self::assertStringContainsString('* @property string|null $fee', $code);
    }

    public function testEnum(): void
    {
        $generator = new ModelGenerator();
        $generator->template = 'default';
        $generator->tableName = 'category_photo';

        $tableSchema = $this->createEnumTableSchema();
        $params = [
            'tableName' => $tableSchema->name,
            'className' => 'TestEnumModel',
            'queryClassName' => false,
            'tableSchema' => $tableSchema,
            'properties' => [],
            'labels' => $generator->generateLabels($tableSchema),
            'rules' => $generator->generateRules($tableSchema),
            'relations' => [],
            'relationsClassHints' => [],
            'enum' => $generator->getEnum($tableSchema->columns),
        ];
        $generator->baseClass = EnumModel::class;
        $codeFile = $generator->render('model.php', $params);

        $class = $generator->ns . '\\' . $params['className'];
        if (!class_exists($class, false)) {
            eval(substr($codeFile, strlen('<?php')));
        }

        $testEnumModel = new $class();
        self::assertInstanceOf(EnumModel::class, $testEnumModel);
        $testEnumModel::$testTableSchema = $tableSchema;

        /** test assigning and method is... */
        $testEnumModel->type = constant($class . '::TYPE_CLIENT');
        self::assertTrue($testEnumModel->isTypeClient());
        self::assertFalse($testEnumModel->isTypeConsignees());

        $testEnumModel->type = constant($class . '::TYPE_CONSIGNEES');
        self::assertFalse($testEnumModel->isTypeClient());
        self::assertTrue($testEnumModel->isTypeConsignees());
        self::assertSame(constant($class . '::TYPE_CONSIGNEES'), $testEnumModel->displayType());

        /** test validate */
        self::assertTrue($testEnumModel->validate());
        $testEnumModel->type = '11111';
        self::assertFalse($testEnumModel->validate());
    }

    private function createEnumTableSchema(): TableSchema
    {
        $schema = new TableSchema();
        $schema->name = 'company_type';
        $schema->fullName = 'company_type';
        $schema->primaryKey = ['id'];
        $schema->columns = [
            'id' => new ColumnSchema([
                'name' => 'id',
                'allowNull' => false,
                'type' => 'smallint',
                'phpType' => 'integer',
                'dbType' => 'smallint(5) unsigned',
                'size' => 5,
                'precision' => 5,
                'isPrimaryKey' => true,
                'autoIncrement' => true,
                'unsigned' => true,
                'comment' => ''
            ]),
            'type' => new ColumnSchema([
                'name' => 'type',
                'allowNull' => true,
                'type' => 'string',
                'phpType' => 'string',
                'dbType' => 'enum(\'Client\',\'Consignees\',\'Car cleaner\')',
                'enumValues' => [
                    0 => 'Client',
                    1 => 'Consignees',
                    2 => 'Car cleaner',
                ],
                'size' => null,
                'precision' => null,
                'isPrimaryKey' => false,
                'autoIncrement' => false,
                'unsigned' => false,
                'comment' => ''
            ]),
        ];

        return $schema;
    }
}
