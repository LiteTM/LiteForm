<?php

declare(strict_types=1);

namespace liteform\element;

/** Drop-down list. Answer: index of the chosen option. */
class Dropdown extends OptionControl{

	protected function getType() : string{ return "dropdown"; }

	protected function serializeFields() : array{
		return ["options" => $this->options, "default" => $this->default];
	}
}
