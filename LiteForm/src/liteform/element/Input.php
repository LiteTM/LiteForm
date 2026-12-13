<?php

declare(strict_types=1);

namespace liteform\element;

/** Text field. Answer: string (may be empty; trim/validate it yourself). */
class Input extends Control{

	public function __construct(
		string $name,
		string $text,
		protected string $placeholder = "",
		protected string $default = "",
		?string $tooltip = null
	){
		parent::__construct($name, $text, $tooltip);
	}

	public function getPlaceholder() : string{ return $this->placeholder; }

	public function getDefault() : string{ return $this->default; }

	protected function getType() : string{ return "input"; }

	protected function serializeFields() : array{
		return ["placeholder" => $this->placeholder, "default" => $this->default];
	}

	public function validate(mixed $value) : string{
		if(!is_string($value)){
			throw self::wrongType("string", $value);
		}
		return $value;
	}
}
