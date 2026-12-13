<?php

declare(strict_types=1);

namespace liteform\element;

use pocketmine\form\FormValidationException;

/** Number slider from $min to $max in $step increments. Answer: float. */
class Slider extends Control{

	protected float $default;

	public function __construct(
		string $name,
		string $text,
		protected float $min,
		protected float $max,
		protected float $step = 1.0,
		?float $default = null,
		?string $tooltip = null
	){
		parent::__construct($name, $text, $tooltip);
		if($min > $max){
			throw new \InvalidArgumentException("Slider min ($min) is greater than max ($max)");
		}
		if($step <= 0){
			throw new \InvalidArgumentException("Slider step must be positive, got $step");
		}
		$default ??= $min;
		if($default < $min || $default > $max){
			throw new \InvalidArgumentException("Slider default $default is outside $min..$max");
		}
		$this->default = $default;
	}

	public function getMin() : float{ return $this->min; }

	public function getMax() : float{ return $this->max; }

	public function getStep() : float{ return $this->step; }

	public function getDefault() : float{ return $this->default; }

	protected function getType() : string{ return "slider"; }

	protected function serializeFields() : array{
		return ["min" => $this->min, "max" => $this->max, "step" => $this->step, "default" => $this->default];
	}

	public function validate(mixed $value) : float{
		if(!is_int($value) && !is_float($value)){
			throw self::wrongType("number", $value);
		}
		$value = (float) $value;
		$epsilon = 1e-6 * max(1.0, abs($this->max - $this->min));
		if($value < $this->min - $epsilon || $value > $this->max + $epsilon){
			throw new FormValidationException("Value $value is outside {$this->min}..{$this->max}");
		}
		return min($this->max, max($this->min, $value));
	}
}
