<?php

namespace Unit\app\Domain\Goalcanvas\Templates;

use Illuminate\Contracts\Auth\Access\Gate;
use Leantime\Core\Auth\Permissions\PermissionService;
use Leantime\Core\Plugins\Plugins;
use Unit\TestCase;

/**
 * The goal dialog's progress readout renders the SAVED Start / Now / Goal. On the
 * Create New Goal form nothing is saved yet, so it read "Start 0 · Now 0 · Goal 0 · 0%"
 * while the user typed Start 200 / Goal 500. The new-goal dialog now hands the readout
 * to goalCanvasController.initProgressReadout(), which redraws it from the form fields.
 *
 * These render the dialog and the readout so the hooks that script needs (and the
 * server-side readout of a saved goal) fail here instead of in the browser.
 */
class ProgressReadoutRenderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! defined('BASE_URL')) {
            define('BASE_URL', 'http://localhost');
        }

        // The view factory discovers plugin composer paths and the readout asks the
        // Gate for goals.create / goals.edit; both hit the database otherwise.
        $plugins = $this->createMock(Plugins::class);
        $plugins->method('getEnabledPluginPaths')->willReturn([]);
        app()->instance(Plugins::class, $plugins);

        $permissions = $this->createMock(PermissionService::class);
        $permissions->method('isManagedPermission')->willReturn(true);
        $permissions->method('currentUserCan')->willReturn(true);
        app()->instance(PermissionService::class, $permissions);

        app()->instance(Gate::class, app(Gate::class)->forUser((object) ['id' => 1]));
    }

    public function test_new_goal_dialog_binds_the_readout_to_the_form_fields(): void
    {
        $html = view('goalcanvas::canvasDialog', $this->dialogData())->render();

        $this->assertStringContainsString('leantime.goalCanvasController.initProgressReadout();', $html);

        // The readout sits inside the goal form with the fields it follows.
        $form = substr($html, strpos($html, '<form class="formModal"'));
        $form = substr($form, 0, strpos($form, '</form>'));
        $this->assertStringContainsString('id="gvReadout"', $form);
        foreach (['metricType', 'startValue', 'endValue', 'currentValue'] as $field) {
            $this->assertStringContainsString('name="'.$field.'"', $form);
        }
    }

    public function test_new_goal_readout_carries_what_the_live_update_redraws(): void
    {
        $html = $this->renderReadout(['id' => '', 'startValue' => '', 'currentValue' => '', 'endValue' => '']);

        $this->assertStringContainsString('data-to-go="%s to go"', $html);
        $this->assertStringContainsString('data-goal-reached="Goal reached"', $html);
        $this->assertStringContainsString('gv-scale-col--start', $html);
        $this->assertStringContainsString('gv-scale-col--goal', $html);
        // No range yet: the to-go row and the marker are rendered but hidden, ready to be shown.
        $this->assertMatchesRegularExpression('/<div class="gv-mb-top"\s+style="display:none"/', $html);
        $this->assertMatchesRegularExpression('/<span class="gv-marker" style="left:0%;\s*display:none;\s*"/', $html);
        $this->assertStringContainsString('<span class="gv-mb-pct">0%</span>', $html);
    }

    public function test_saved_goal_readout_renders_its_stored_range(): void
    {
        $html = $this->renderReadout(['id' => 5, 'startValue' => 200, 'currentValue' => 260, 'endValue' => 500]);

        $this->assertMatchesRegularExpression('/<div class="gv-mb-top"\s*>/', $html);
        $this->assertStringContainsString('240 to go', $html);
        $this->assertStringContainsString('<span class="gv-mb-pct">20%</span>', $html);
        $this->assertMatchesRegularExpression('/<span class="gv-marker" style="left:20%;\s*"/', $html);
        $this->assertStringNotContainsString('initProgressReadout', $html);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function renderReadout(array $values): string
    {
        return view('goalcanvas::partials.progressReadout', [
            'canvasItem' => $values + ['metricType' => '', 'setting' => '', 'description' => '', 'projectId' => 1],
        ])->render();
    }

    /**
     * What EditCanvasItem::get() assigns for a new goal, plus a stub layout.
     *
     * @return array<string, mixed>
     */
    private function dialogData(): array
    {
        $layoutDir = sys_get_temp_dir().'/lt-goal-dialog-layout-'.getmypid();
        if (! is_dir($layoutDir)) {
            mkdir($layoutDir);
        }
        file_put_contents($layoutDir.'/stub.blade.php', '@yield("content")');
        app('view')->addNamespace('goaldialogtest', $layoutDir);

        return [
            'layout' => 'goaldialogtest::stub',
            // Stand-in for the Template global @dispatchEvent hooks call into.
            'tpl' => new class
            {
                public function __call(string $name, array $arguments): string
                {
                    return '';
                }
            },
            'id' => '',
            'currentCanvas' => 1,
            'canvasTypes' => ['goal' => ['icon' => 'fa-bullseye', 'title' => 'Goal']],
            'statusLabels' => [],
            'relatesLabels' => [],
            'milestones' => [],
            'canvasItem' => [
                'id' => '',
                'box' => 'goal',
                'title' => '',
                'description' => '',
                'status' => 'status_ontrack',
                'relates' => '',
                'startValue' => '',
                'currentValue' => '',
                'endValue' => '',
                'canvasId' => 1,
                'startDate' => '',
                'endDate' => '',
                'setting' => '',
                'metricType' => '',
                'projectId' => 1,
            ],
        ];
    }
}
