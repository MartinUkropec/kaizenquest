<?php

namespace App\Domain\Llm;

use RuntimeException;

/**
 * User-facing failure of an AI feature; the message is shown in the UI (Slovak).
 */
class LlmException extends RuntimeException {}
