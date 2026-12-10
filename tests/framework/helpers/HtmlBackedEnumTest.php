<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\helpers;

use yii\base\DynamicModel;
use yii\helpers\Html;
use yiiunit\framework\helpers\stubs\IntBackedHtmlStatus;
use yiiunit\framework\helpers\stubs\StringBackedHtmlColor;
use yiiunit\TestCase;

/**
 * Tests the list helpers of [[Html]] with backed enum cases as the selected values.
 *
 * @group helpers
 * @requires PHP >= 8.1
 */
class HtmlBackedEnumTest extends TestCase
{
    private const STATUSES = [0 => 'Draft', 1 => 'Published'];
    private const COLORS = ['red' => 'Red', 'blue' => 'Blue'];

    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__ . '/stubs/HtmlBackedEnumStubs.php';
        $this->mockApplication();
    }

    public function testRenderSelectOptionsWithBackedEnum(): void
    {
        $this->assertSame(
            "<option value=\"0\">Draft</option>\n<option value=\"1\" selected>Published</option>",
            Html::renderSelectOptions(IntBackedHtmlStatus::Published, self::STATUSES)
        );
        $this->assertSame(
            "<option value=\"0\" selected>Draft</option>\n<option value=\"1\">Published</option>",
            Html::renderSelectOptions(IntBackedHtmlStatus::Draft, self::STATUSES)
        );
        $this->assertSame(
            "<option value=\"red\">Red</option>\n<option value=\"blue\" selected>Blue</option>",
            Html::renderSelectOptions(StringBackedHtmlColor::Blue, self::COLORS)
        );

        $tagOptions = ['strict' => true];
        $this->assertSame(
            "<option value=\"0\">Draft</option>\n<option value=\"1\" selected>Published</option>",
            Html::renderSelectOptions(IntBackedHtmlStatus::Published, self::STATUSES, $tagOptions)
        );

        $this->assertSame(
            "<option value=\"red\" selected>Red</option>\n<option value=\"blue\" selected>Blue</option>",
            Html::renderSelectOptions([StringBackedHtmlColor::Red, StringBackedHtmlColor::Blue], self::COLORS)
        );
        $this->assertSame(
            "<option value=\"red\" selected>Red</option>\n<option value=\"blue\" selected>Blue</option>",
            Html::renderSelectOptions([StringBackedHtmlColor::Red, 'blue'], self::COLORS)
        );
    }

    public function testDropDownListAndListBoxWithBackedEnum(): void
    {
        $this->assertStringContainsString(
            '<option value="1" selected>Published</option>',
            Html::dropDownList('status', IntBackedHtmlStatus::Published, self::STATUSES)
        );
        $this->assertStringContainsString(
            '<option value="blue" selected>Blue</option>',
            Html::listBox('colors', [StringBackedHtmlColor::Blue], self::COLORS, ['multiple' => true])
        );
    }

    public function testCheckboxListWithBackedEnum(): void
    {
        $html = Html::checkboxList('colors', StringBackedHtmlColor::Blue, self::COLORS);
        $this->assertStringContainsString('value="blue" checked>', $html);
        $this->assertStringNotContainsString('value="red" checked>', $html);

        $html = Html::checkboxList('statuses', [IntBackedHtmlStatus::Draft, IntBackedHtmlStatus::Published], self::STATUSES);
        $this->assertStringContainsString('value="0" checked>', $html);
        $this->assertStringContainsString('value="1" checked>', $html);

        $html = Html::checkboxList('statuses', [IntBackedHtmlStatus::Published], self::STATUSES, ['strict' => true]);
        $this->assertStringContainsString('value="1" checked>', $html);
        $this->assertStringNotContainsString('value="0" checked>', $html);
    }

    public function testRadioListWithBackedEnum(): void
    {
        $html = Html::radioList('status', IntBackedHtmlStatus::Draft, self::STATUSES);
        $this->assertStringContainsString('value="0" checked>', $html);
        $this->assertStringNotContainsString('value="1" checked>', $html);

        $html = Html::radioList('color', StringBackedHtmlColor::Blue, self::COLORS);
        $this->assertStringContainsString('value="blue" checked>', $html);
    }

    public function testActiveListInputsWithBackedEnumAttribute(): void
    {
        $model = new DynamicModel([
            'status' => IntBackedHtmlStatus::Published,
            'color' => StringBackedHtmlColor::Blue,
            'colors' => [StringBackedHtmlColor::Red],
        ]);

        $this->assertStringContainsString(
            '<option value="1" selected>Published</option>',
            Html::activeDropDownList($model, 'status', self::STATUSES)
        );
        $this->assertStringContainsString('value="blue" checked>', Html::activeRadioList($model, 'color', self::COLORS));
        $this->assertStringContainsString('value="red" checked>', Html::activeCheckboxList($model, 'colors', self::COLORS));
    }
}
