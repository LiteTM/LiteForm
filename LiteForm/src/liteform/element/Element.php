<?php

declare(strict_types=1);

namespace liteform\element;

/** Anything that can be placed in a form's element list. */
interface Element extends \JsonSerializable{

	/** @return array<string, mixed> */
	public function jsonSerialize() : array;
}
