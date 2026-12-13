<?php

declare(strict_types=1);

namespace liteform\element;

use pocketmine\form\FormValidationException;

/** A control that picks one entry from a list (Dropdown, StepSlider). Answer: the chosen index. */
abstract class OptionControl extends Control{

	/** @var list<string> */
	protected array $options;

	/** @param list<string> $options */
	public function __construct(string $name, string $text, array $options, protected int $default = 0, ?string $tooltip = null){
		parent::__construct($name, $text, $tooltip);
		if(count($options) === 0){
			throw new \InvalidArgumentException("\"$name\" needs at least one option");
		}
		$this->options = array_values(array_map(strval(...), $options));
		if(!isset($this->options[$default])){
			throw new \InvalidArgumentException("Default index $default of \"$name\" is out of range (0.." . (count($this->options) - 1) . ")");
		}
	}

	/** @return list<string> */
	public function getOptions() : array{ return $this->options; }

	public function getOption(int $index) : ?string{ return $this->options[$index] ?? null; }

	public function getDefault() : int{ return $this->default; }

	public function validate(mixed $value) : int{
		if(is_float($value) && floor($value) === $value){
			$value = (int) $value;
		}
		if(!is_int($value)){
			throw self::wrongType("int", $value);
		}
		if(!isset($this->options[$value])){
			throw new FormValidationException("Option index $value is out of range (0.." . (count($this->options) - 1) . ")");
		}
		return $value;
	}
}
