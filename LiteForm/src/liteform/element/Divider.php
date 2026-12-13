<?php

declare(strict_types=1);

namespace liteform\element;

/** Horizontal line. Works in SimpleForm and CustomForm (Bedrock 1.21.70+). */
class Divider implements Element{

	public function jsonSerialize() : array{
		return ["type" => "divider", "text" => ""];
	}
}
