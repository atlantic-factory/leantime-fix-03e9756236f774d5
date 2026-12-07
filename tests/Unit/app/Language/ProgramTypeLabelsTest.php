<?php

namespace Unit\app\Language;

use Unit\TestCase;

/**
 * The program project type is called "Program". Its type name, selector, menu, report headline,
 * subtitles and stakeholder report labels used to say "Plan" while the create screen said
 * "Program", so users saw two names for one level of the hierarchy.
 */
class ProgramTypeLabelsTest extends TestCase
{
    private const PROGRAM_TYPE_KEYS = [
        'projectType.program',
        'selectorLabel.program',
        'menu.create_program',
        'label.create_plan',
        'headlines.plan_report',
        'subtitles.program_goals',
        'subtitles.program_summaries',
        'label.plans_and_projects',
        'stakeholder.rc.res_label',
        'stakeholder.rc.cov_label',
        'stakeholder.rc.empty_title',
    ];

    public function test_english_labels_call_the_program_type_program(): void
    {
        foreach (['en-US', 'en-GB'] as $language) {
            $strings = $this->load($language.'.ini');

            foreach (self::PROGRAM_TYPE_KEYS as $key) {
                $this->assertStringContainsStringIgnoringCase('program', $strings[$key], $language.' '.$key);
                $this->assertDoesNotMatchRegularExpression('/\bplans?\b/i', $strings[$key], $language.' '.$key);
            }
        }
    }

    public function test_every_language_names_the_program_type_like_its_program_report(): void
    {
        $files = glob(dirname(__DIR__, 4).'/app/Language/*.ini');
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $strings = $this->load(basename($file));

            if (! isset($strings['projectType.program'])) {
                continue;
            }

            $typeName = mb_strtolower($strings['projectType.program']);

            foreach (['stakeholder.rc.bd_col_program', 'stakeholder.overview.narrative_program_fallback'] as $key) {
                if (isset($strings[$key])) {
                    $this->assertSame($typeName, mb_strtolower($strings[$key]), basename($file).' '.$key);
                }
            }
        }
    }

    private function load(string $file): array
    {
        $strings = parse_ini_file(dirname(__DIR__, 4).'/app/Language/'.$file, false, INI_SCANNER_RAW);
        $this->assertIsArray($strings, $file.' does not parse');

        return $strings;
    }
}
