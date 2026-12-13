<?php

declare(strict_types=1);

namespace liteform;

/**
 * Why a form came back without an answer. Passed as the 2nd argument to onClose callbacks.
 *
 * CLOSED and BUSY are only told apart after LiteForm::register($plugin); otherwise it is always UNKNOWN.
 */
enum CloseReason{
	/** The player closed the form (X button / back / escape). */
	case CLOSED;
	/** The client refused to show it because another screen was open (chat, inventory, loading). Resend later. */
	case BUSY;
	/** Closed, reason not known (LiteForm::register() was not called). */
	case UNKNOWN;
}
