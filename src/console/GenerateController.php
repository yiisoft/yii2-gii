<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yii\gii\console;

use Yii;
use yii\console\Controller;
use yii\di\Instance;
use yii\gii\Generator;

/**
 * This is the command line version of Gii - a code generator.
 *
 * You can use this command to generate models, controllers, etc. For example,
 * to generate an ActiveRecord model based on a DB table, you can run:
 *
 * ```
 * $ ./yii gii/model --tableName=city --modelClass=City
 * ```
 *
 * @author Tobias Munk <schmunk@usrbin.de>
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class GenerateController extends Controller
{
    /**
     * @var \yii\gii\Module
     */
    public $module;
    /**
     * @var bool whether to overwrite all existing code files when in non-interactive mode.
     * Defaults to false, meaning none of the existing code files will be overwritten.
     * This option is used only when `--interactive=0`.
     */
    public $overwrite = false;
    /**
     * @var array<string, Generator> a list of the available code generators
     */
    public $generators = [];

    /**
     * @var array<string, mixed> generator option values
     */
    private array $_options = [];


    /**
     * {@inheritdoc}
     */
    #[\Override]
    public function __get($name)
    {
        return isset($this->_options[$name]) ? $this->_options[$name] : null;
    }

    /**
     * {@inheritdoc}
     */
    #[\Override]
    public function __set($name, $value)
    {
        $this->_options[$name] = $value;
    }

    /**
     * {@inheritdoc}
     */
    #[\Override]
    public function init(): void
    {
        parent::init();
        foreach ($this->generators as $id => $config) {
            $this->generators[$id] = Instance::ensure(
                $config,
                Generator::class
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    #[\Override]
    public function createAction($id)
    {
        $action = parent::createAction($id);
        if (!$action instanceof GenerateAction) {
            return $action;
        }
        foreach ($this->_options as $name => $value) {
            $action->generator->$name = $value;
        }
        return $action;
    }

    /**
     * {@inheritdoc}
     */
    #[\Override]
    public function actions()
    {
        $actions = [];
        foreach ($this->generators as $name => $generator) {
            $actions[$name] = [
                'class' => 'yii\gii\console\GenerateAction',
                'generator' => $generator,
            ];
        }
        return $actions;
    }

    public function actionIndex(): void
    {
        $this->run('/help', ['gii']);
    }

    /**
     * {@inheritdoc}
     */
    #[\Override]
    public function getUniqueID()
    {
        return $this->id;
    }

    /**
     * {@inheritdoc}
     */
    #[\Override]
    public function options($id)
    {
        $options = parent::options($id);
        $options[] = 'overwrite';

        if (!isset($this->generators[$id])) {
            return $options;
        }

        $attributes = $this->generators[$id]->attributes;
        unset($attributes['templates']);
        return array_merge(
            $options,
            array_map('strval', array_keys($attributes))
        );
    }

    /**
     * {@inheritdoc}
     */
    #[\Override]
    public function getActionHelpSummary($action)
    {
        if (!$action instanceof GenerateAction) {
            return parent::getActionHelpSummary($action);
        }

        return $action->generator->getName();
    }

    /**
     * {@inheritdoc}
     */
    #[\Override]
    public function getActionHelp($action)
    {
        if (!$action instanceof GenerateAction) {
            return parent::getActionHelp($action);
        }

        $description = $action->generator->getDescription();

        return wordwrap(preg_replace('/\s+/', ' ', $description) ?? $description);
    }

    /**
     * {@inheritdoc}
     * @return array<string, array<string, mixed>>
     */
    #[\Override]
    public function getActionArgsHelp($action): array
    {
        return [];
    }

    /**
     * {@inheritdoc}
     * @return array<string, array<string, mixed>>
     */
    #[\Override]
    public function getActionOptionsHelp($action): array
    {
        if (!$action instanceof GenerateAction) {
            return parent::getActionOptionsHelp($action);
        }
        $attributes = $action->generator->attributes;
        unset($attributes['templates']);
        $hints = $action->generator->hints();

        $options = parent::getActionOptionsHelp($action);
        foreach ($attributes as $name => $value) {
            $type = gettype($value);
            $options[$name] = [
                'type' => $type === 'NULL' ? 'string' : $type,
                'required' => $value === null && $action->generator->isAttributeRequired($name),
                'default' => $value,
                'comment' => isset($hints[$name]) ? $this->formatHint($hints[$name]) : '',
            ];
        }

        return $options;
    }

    protected function formatHint(string $hint): string
    {
        $hint = preg_replace('%<code>(.*?)</code>%', '\1', $hint) ?? $hint;
        $hint = preg_replace('/\s+/', ' ', $hint) ?? $hint;
        return wordwrap($hint);
    }
}
