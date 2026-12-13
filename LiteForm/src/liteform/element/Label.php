<?php

declare(strict_types=1);

namespace liteform\element;

/** Plain text. Works in SimpleForm and CustomForm. */
class Label implements Element{

	public function __construct(protected string $text){}

	public function getText() : string{ return $this->text; }

	public function jsonSerialize() : array{
		return ["type" => "label", "text" => $this->text];
	}
}
