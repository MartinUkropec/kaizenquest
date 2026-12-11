<?php

namespace App\Domain\Gamification;

/**
 * Milestone badges. Automatic ones are evaluated from a ProgressSnapshot; manual ones
 * (things the app cannot observe, like a paying client) are claimed by the user.
 */
enum Badge: string
{
    case FirstStep = 'first-step';
    case Hours50 = 'hours-50';
    case Hours200 = 'hours-200';
    case Hours500 = 'hours-500';
    case Streak7 = 'streak-7';
    case Streak30 = 'streak-30';
    case FirstLlmProject = 'first-llm-project';
    case RagAssistant = 'rag-assistant';
    case PhaseAi = 'phase-ai';
    case PhaseInfra = 'phase-infra';
    case PhaseSecurity = 'phase-security';
    case AwsCertified = 'aws-certified';
    case Reflective = 'reflective';
    case FirstAiClient = 'first-ai-client';
    case AiEngineerJob = 'ai-engineer-job';

    public function title(): string
    {
        return match ($this) {
            self::FirstStep => 'Prvý krok',
            self::Hours50 => '50 hodín',
            self::Hours200 => '200 hodín',
            self::Hours500 => '500 hodín',
            self::Streak7 => 'Týždeň v kuse',
            self::Streak30 => '30-dňový streak',
            self::FirstLlmProject => 'Prvý LLM projekt nasadený',
            self::RagAssistant => 'RAG v produkcii',
            self::PhaseAi => 'AI integrácie zvládnuté',
            self::PhaseInfra => 'Infraštruktúra zvládnutá',
            self::PhaseSecurity => 'Bezpečnosť zvládnutá',
            self::AwsCertified => 'AWS Solutions Architect',
            self::Reflective => 'Reflexia',
            self::FirstAiClient => 'Prvý platiaci AI klient',
            self::AiEngineerJob => 'AI Engineer',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::FirstStep => 'Dokončená prvá úloha.',
            self::Hours50 => '50 hodín zaznamenaného štúdia.',
            self::Hours200 => '200 hodín zaznamenaného štúdia.',
            self::Hours500 => '500 hodín zaznamenaného štúdia.',
            self::Streak7 => '7 aktívnych dní po sebe.',
            self::Streak30 => '30 aktívnych dní po sebe.',
            self::FirstLlmProject => 'Portfóliový projekt č. 1 dokončený a nasadený.',
            self::RagAssistant => 'Portfóliový projekt č. 2 (RAG asistent) dokončený.',
            self::PhaseAi => 'Dokončená fáza 1: AI integrácie.',
            self::PhaseInfra => 'Dokončená fáza 2: infraštruktúra.',
            self::PhaseSecurity => 'Dokončená fáza 3: bezpečnosť.',
            self::AwsCertified => 'Zložená skúška AWS SAA-C03.',
            self::Reflective => '4 týždenné retrospektívy.',
            self::FirstAiClient => 'Prvý klient zaplatil za AI automatizáciu.',
            self::AiEngineerJob => 'Prijatá ponuka na pozíciu AI Engineer.',
        };
    }

    public function isManual(): bool
    {
        return in_array($this, [self::FirstAiClient, self::AiEngineerJob], true);
    }

    /**
     * Whether the snapshot satisfies this badge (manual badges never auto-unlock).
     */
    public function isEarned(ProgressSnapshot $s): bool
    {
        return match ($this) {
            self::FirstStep => $s->completedTasks >= 1,
            self::Hours50 => $s->loggedHours >= 50,
            self::Hours200 => $s->loggedHours >= 200,
            self::Hours500 => $s->loggedHours >= 500,
            self::Streak7 => $s->longestStreak >= 7,
            self::Streak30 => $s->longestStreak >= 30,
            self::FirstLlmProject => $s->moduleCompleted('portfolio-invoice-pipeline'),
            self::RagAssistant => $s->moduleCompleted('portfolio-docs-assistant'),
            self::PhaseAi => $s->phaseCompleted('phase-1-ai-integrations'),
            self::PhaseInfra => $s->phaseCompleted('phase-2-infrastructure'),
            self::PhaseSecurity => $s->phaseCompleted('phase-3-security'),
            self::AwsCertified => $s->moduleCompleted('aws-saa-cost-exam'),
            self::Reflective => $s->retrospectives >= 4,
            self::FirstAiClient, self::AiEngineerJob => false,
        };
    }
}
