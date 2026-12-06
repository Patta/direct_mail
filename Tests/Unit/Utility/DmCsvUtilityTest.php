<?php

namespace DirectMailTeam\DirectMail\Tests\Unit\Utility;

use DirectMailTeam\DirectMail\Utility\DmCsvUtility;
use TYPO3\CMS\Core\Tests\UnitTestCase;

class DmCsvUtilityTest extends UnitTestCase
{
    private const DEFAULT_FIELD_LIST = [
        'uid',
        'name',
        'first_name',
        'middle_name',
        'last_name',
        'title',
        'email',
        'phone',
        'www',
        'address',
        'company',
        'city',
        'zip',
        'country',
        'fax',
        'module_sys_dmail_category',
        'module_sys_dmail_html',
    ];

    private mixed $previousDmConfig = null;
    private bool $hadDmConfig = false;
    private DmCsvUtility $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hadDmConfig = array_key_exists('direct_mail', $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'] ?? []);
        $this->previousDmConfig = $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail'] ?? null;
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail'] = [];
        $this->subject = new DmCsvUtility();
    }

    protected function tearDown(): void
    {
        if ($this->hadDmConfig) {
            $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail'] = $this->previousDmConfig;
        } else {
            unset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail']);
        }
        parent::tearDown();
    }

    /** @test */
    public function rearrangeCsvValuesParsesPlainCsvWithoutHeaderRow(): void
    {
        $csv = "Jane Doe,jane@example.com\nJohn Smith,john@example.com";

        self::assertSame([
            ['name' => 'Jane Doe', 'email' => 'jane@example.com'],
            ['name' => 'John Smith', 'email' => 'john@example.com'],
        ], $this->subject->rearrangeCsvValues(
            $this->subject->getCsvValues($csv),
            self::DEFAULT_FIELD_LIST
        ));
    }

    /** @test */
    public function rearrangeCsvValuesSkipsHeaderAndMapsPlainColumnNames(): void
    {
        $csv = "name,email,user_segment\nJane Doe,jane@example.com,vip";

        self::assertSame([
            ['name' => 'Jane Doe', 'email' => 'jane@example.com', 'user_segment' => 'vip'],
        ], $this->subject->rearrangeCsvValues(
            $this->subject->getCsvValues($csv),
            self::DEFAULT_FIELD_LIST
        ));
    }

    /** @test */
    public function rearrangeCsvValuesHandlesMissingColumnsAndEmptyInput(): void
    {
        self::assertSame([], $this->subject->rearrangeCsvValues([], self::DEFAULT_FIELD_LIST));
        self::assertSame([
            ['name' => 'Jane Doe', 'email' => ''],
        ], $this->subject->rearrangeCsvValues(
            [['Jane Doe']],
            self::DEFAULT_FIELD_LIST
        ));
    }

    /** @test */
    public function rearrangeCsvValuesAppliesOverrideAndAccumulatorModifiers(): void
    {
        $csv = "name,email,module_sys_dmail_html[=1],module_sys_dmail_category[+1],module_sys_dmail_category[+2]\n"
            . "Jane Doe,jane@example.com,1,1,1";

        self::assertSame([
            [
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
                'module_sys_dmail_html' => '1',
                'module_sys_dmail_category' => 3,
            ],
        ], $this->subject->rearrangeCsvValues(
            $this->subject->getCsvValues($csv),
            self::DEFAULT_FIELD_LIST
        ));
    }
}
