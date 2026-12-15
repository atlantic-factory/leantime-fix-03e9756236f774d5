<?php

namespace Unit\app\Domain\Reports\Templates;

use Unit\TestCase;

/**
 * The Status Report's placeholder for the estimated completion date says what will appear.
 */
class CompletionEstimateWordingTest extends TestCase
{
    public function test_the_placeholder_names_the_estimated_finish_date_in_english(): void
    {
        foreach (['en-US', 'en-GB'] as $language) {
            $strings = parse_ini_file(APP_ROOT.'/app/Language/'.$language.'.ini', false, INI_SCANNER_RAW);
            $this->assertIsArray($strings);
            $this->assertArrayHasKey('label.complete_more_todos', $strings);

            $line = (string) $strings['label.complete_more_todos'];

            // Projects::getProjectProgress() shows the estimate once 10 to-dos are closed.
            $this->assertStringNotContainsString('see that', $line, $language);
            $this->assertStringContainsString('Estimated finish date', $line, $language);
            $this->assertStringContainsString('10 To-Dos', $line, $language);
        }
    }
}
