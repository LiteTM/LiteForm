<?php

declare(strict_types=1);

namespace liteform\element;

/** Large section title. Works in SimpleForm and CustomForm (Bedrock 1.21.70+). */
class Header implements Element{

	public function __construct(protected string $text){}

	public function getText() : string{ return $this->text; }

	public function jsonSerialize() : array{
		return ["type" => "header", "text" => $this->text];
	}
}
