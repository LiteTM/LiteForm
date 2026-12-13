<?php

declare(strict_types=1);

namespace liteform\element;

/** On/off switch. Answer: bool. */
class Toggle extends Control{

	public function __construct(string $name, string $text, protected bool $default = false, ?string $tooltip = null){
		parent::__construct($name, $text, $tooltip);
	}

	public function getDefault() : bool{ return $this->default; }

	protected function getType() : string{ return "toggle"; }

	protected function serializeFields() : array{
		return ["default" => $this->default];
	}

	public function validate(mixed $value) : bool{
		if(is_bool($value)){
			return $value;
		}
		if($value === 0 || $value === 1){
			return $value === 1;
		}
		throw self::wrongType("bool", $value);
	}
}
