<?php

namespace App\Domain\Llm;

final class BudgetExceeded extends LlmException
{
    public static function forMonth(float $spent, float $budget): self
    {
        return new self(sprintf(
            'Mesačný rozpočet na AI (%.2f USD) je vyčerpaný: minuté %.2f USD. Zvýš LLM_MONTHLY_BUDGET alebo počkaj do ďalšieho mesiaca.',
            $budget,
            $spent,
        ));
    }
}
