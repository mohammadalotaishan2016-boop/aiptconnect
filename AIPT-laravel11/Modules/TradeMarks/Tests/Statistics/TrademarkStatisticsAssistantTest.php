<?php

namespace Modules\TradeMarks\Tests\Statistics;

use Illuminate\Support\Facades\Http;
use Modules\TradeMarks\Services\Statistics\TrademarkStatisticsAssistant;

class TrademarkStatisticsAssistantTest extends StatisticsTestCase
{
    private function assistant(): TrademarkStatisticsAssistant
    {
        $this->ticket(['id' => 10, 'country_id' => self::QA, 'filing_date' => '2025-03-10', 'created_at' => '2025-03-10 09:00:00', 'updated_at' => '2025-03-10 09:00:00']);
        $this->ticket(['id' => 20, 'country_id' => self::KSA, 'filing_date' => '2026-03-10', 'created_at' => '2026-03-10 09:00:00', 'updated_at' => '2026-03-10 09:00:00']);
        $this->ticket(['id' => 21, 'country_id' => self::KSA, 'filing_date' => '2026-03-11', 'created_at' => '2026-03-11 09:00:00', 'updated_at' => '2026-03-11 09:00:00']);
        $this->ticket(['id' => 22, 'country_id' => self::UAE, 'filing_date' => '2026-04-10', 'created_at' => '2026-04-10 09:00:00', 'updated_at' => '2026-04-10 09:00:00']);

        $dashboard = $this->service()->buildDashboard('general', 2026);

        return new TrademarkStatisticsAssistant(
            $dashboard['report'],
            $dashboard['charts'],
            $this->service()->countryNames(array_column($dashboard['charts']['countries'], 'country_id'))
        );
    }

    public function test_local_answers_cover_totals_countries_and_months(): void
    {
        config(['trademarks.statistics_assistant.provider' => 'none']);
        $assistant = $this->assistant();

        $this->assertSame('analyst', $assistant->answer('How many in total?')['source']);
        $this->assertStringContainsString('3', $assistant->answerLocally('How many in total?'));
        $this->assertStringContainsString('KSA', $assistant->answerLocally('Top 5 countries'));
        $this->assertStringContainsString('March', $assistant->answerLocally('KSA in March'));
        $this->assertStringContainsString('2', $assistant->answerLocally('Tell me about KSA'));
        $this->assertStringContainsString('I answer questions', $assistant->answerLocally('What can you do?'));
        $this->assertNotEmpty($assistant->suggestions());
        $this->assertFalse($assistant->isAiEnabled());
    }

    public function test_ai_provider_is_used_when_configured_and_falls_back_on_failure(): void
    {
        config([
            'trademarks.statistics_assistant.provider' => 'openai',
            'trademarks.statistics_assistant.model' => 'gpt-4o-mini',
            'services.openai.api_key' => 'sk-test',
            'services.openai.base_url' => 'https://api.openai.com/v1',
        ]);
        $assistant = $this->assistant();
        $this->assertTrue($assistant->isAiEnabled());

        Http::fake(['api.openai.com/*' => Http::sequence()
            ->push(['choices' => [['message' => ['content' => '**3** trademarks created, led by KSA.']]]], 200)
            ->push('nope', 500)]);

        $answer = $assistant->answer('Summarize the year');
        $this->assertSame('ai', $answer['source']);
        $this->assertStringContainsString('KSA', $answer['reply']);

        $fallback = $assistant->answer('Summarize the year');
        $this->assertSame('analyst', $fallback['source']);
        $this->assertStringContainsString('Summary', $fallback['reply']);
    }

    public function test_context_never_invents_a_total_different_from_the_report(): void
    {
        config(['trademarks.statistics_assistant.provider' => 'none']);
        $assistant = $this->assistant();
        $dashboard = $this->service()->buildDashboard('general', 2026);

        $this->assertSame($dashboard['report']['grand_total'], $assistant->context()['total']);
        $this->assertSame($dashboard['charts']['completed_months'], $assistant->context()['selection']['completed_months']);
    }
}
