<?php

namespace Modules\Litigation\Tests\Feature;

use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Tests\LitigationTestCase;

/**
 * SCRUM-103: the cases pages load their CSS from public/module-assets/litigation/css instead of an inline <style>.
 * Each page links its own file. Add and edit also link litigation-common.css (the rules both pages had, identical), before
 * their own file. LitigationTestCase points public_path() to a temporary folder, so the files are read from base_path('public/...').
 */
class CasesCssFilesTest extends LitigationTestCase
{
    private const DIR = 'public/module-assets/litigation/css/';

    /** css file => a rule that only this file has */
    private const OWN_RULE = [
        'litigation-common.css' => '.checkbox-title',
        'cases-add.css' => '.wizard-container',
        'cases-edit.css' => '.action-card',
        'cases-index.css' => '.stats-card',
        'cases-trademark-modal.css' => '.step-indicator',
    ];

    public function test_the_add_page_links_its_css_instead_of_an_inline_style(): void
    {
        $html = $this->actingAs($this->userWith('litigation-cases-create'))
            ->get(route('litigation.cases.create'))
            ->assertOk()
            ->getContent();

        $this->assertLinkedInOrder($html, ['litigation-common.css', 'cases-add.css']);
        $this->assertNotInline($html, ['litigation-common.css', 'cases-add.css']);
    }

    public function test_the_edit_page_links_its_css_and_the_trademark_modal_css(): void
    {
        $case = LiCases::factory()->create();

        $html = $this->actingAs($this->userWith('litigation-cases-edit'))
            ->get(route('litigation.cases.edit', $case->id))
            ->assertOk()
            ->getContent();

        $this->assertLinkedInOrder($html, ['litigation-common.css', 'cases-edit.css', 'cases-trademark-modal.css']);
        $this->assertNotInline($html, ['litigation-common.css', 'cases-edit.css', 'cases-trademark-modal.css']);
    }

    public function test_the_index_page_links_its_css_instead_of_an_inline_style(): void
    {
        $html = $this->actingAs($this->userWith('litigation-cases-list'))
            ->get(route('litigation.cases.index'))
            ->assertOk()
            ->getContent();

        $this->assertLinkedInOrder($html, ['cases-index.css']);
        $this->assertNotInline($html, ['cases-index.css']);
    }

    public function test_every_css_file_exists_and_holds_its_rules(): void
    {
        foreach (self::OWN_RULE as $file => $rule) {
            $path = base_path(self::DIR . $file);
            $this->assertFileExists($path);
            $this->assertMatchesRegularExpression($this->rulePattern($rule), file_get_contents($path), "$file should hold $rule");
        }
    }

    public function test_the_shared_rules_are_only_in_the_common_file(): void
    {
        foreach (['cases-add.css', 'cases-edit.css'] as $file) {
            $css = file_get_contents(base_path(self::DIR . $file));
            foreach (['@keyframes float', '.form-check-modern', '.checkbox-title'] as $rule) {
                $this->assertDoesNotMatchRegularExpression($this->rulePattern($rule), $css, "$rule belongs in litigation-common.css, not in $file");
            }
        }
    }

    private function assertLinkedInOrder(string $html, array $files): void
    {
        $positions = [];
        foreach ($files as $file) {
            $position = strpos($html, 'module-assets/litigation/css/' . $file);
            $this->assertNotFalse($position, "$file is not linked");
            $positions[] = $position;
        }

        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'CSS files are not linked in this order: ' . implode(', ', $files));
    }

    private function assertNotInline(string $html, array $files): void
    {
        foreach ($files as $file) {
            $rule = self::OWN_RULE[$file];
            $this->assertDoesNotMatchRegularExpression($this->rulePattern($rule), $html, "$rule is still written inline in the page");
        }
    }

    private function rulePattern(string $rule): string
    {
        return '/' . preg_quote($rule, '/') . '\s*\{/';
    }
}
