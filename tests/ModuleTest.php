<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\gii;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use yii\gii\Module;
use yii\web\Request;

final class ModuleTest extends TestCase
{
    public function testDefaultVersion(): void
    {
        $app = $this->mockApplication();
        $app->extensions['yiisoft/yii2-gii'] = [
            'name' => 'yiisoft/yii2-gii',
            'version' => '2.0.6',
        ];

        $module = new Module('gii');

        self::assertSame('2.0.6', $module->getVersion());
    }

    /**
     * Data provider for [[testCheckAccess()]]
     * @return list<array{list<string>, string|null, bool}>
     */
    public static function dataProviderCheckAccess(): array
    {
        return [
            [[], '10.20.30.40', false],
            [['10.20.30.40'], '10.20.30.40', true],
            [['*'], '10.20.30.40', true],
            [['10.20.30.*'], '10.20.30.40', true],
            [['10.20.30.*'], '10.20.40.40', false],
            [['172.16.0.0/12'], '172.15.1.2', false],
            [['172.16.0.0/12'], '172.16.0.0', true],
            [['172.16.0.0/12'], '172.22.33.44', true],
            [['172.16.0.0/12'], '172.31.255.255', true],
            [['172.16.0.0/12'], '172.32.1.2', false],
            [['10.*', '172.16.0.0/12'], null, false],
            [['*'], null, true],
        ];
    }

    /** @param list<string> $allowedIPs */
    #[DataProvider('dataProviderCheckAccess')]
    public function testCheckAccess(array $allowedIPs, ?string $userIp, bool $expectedResult): void
    {
        $module = new Module('gii');
        $module->allowedIPs = $allowedIPs;
        $request = self::createStub(Request::class);
        $request->method('getUserIP')->willReturn($userIp);
        $this->mockWebApplication()->set('request', $request);
        self::assertSame($expectedResult, (new ReflectionMethod($module, 'checkAccess'))->invoke($module));
    }
}
