<?php

declare(strict_types=1);

namespace liteform;

use liteform\element\Control;
use liteform\element\Input;
use liteform\element\OptionControl;
use liteform\element\Slider;
use liteform\element\Toggle;

/**
 * The validated answers of a CustomForm, read by control name.
 *
 *   $r->getBool("ranked")      Toggle
 *   $r->getString("note")      Input
 *   $r->getFloat("volume")     Slider
 *   $r->getInt("rounds")       Slider (rounded), Dropdown / StepSlider (index)
 *   $r->getOption("kit")       Dropdown / StepSlider (chosen text)
 *
 * Asking for a name that does not exist, or with the wrong type, throws \InvalidArgumentException
 * (a bug in your plugin, not bad player input).
 */
final class CustomFormResponse{

	/**
	 * @param array<string, Control>                      $controls
	 * @param array<string, bool|int|float|string>        $values
	 */
	public function __construct(
		private array $controls,
		private array $values
	){}

	public function has(string $name) : bool{
		return array_key_exists($name, $this->values);
	}

	/** Raw validated value: bool (toggle), string (input), float (slider), int (dropdown / step slider index). */
	public function get(string $name) : bool|int|float|string{
		return $this->values[$name] ?? throw new \InvalidArgumentException("No control named \"$name\" in this form");
	}

	public function getBool(string $name) : bool{
		$this->expect($name, Toggle::class);
		return (bool) $this->values[$name];
	}

	public function getString(string $name) : string{
		$this->expect($name, Input::class);
		return (string) $this->values[$name];
	}

	public function getFloat(string $name) : float{
		$this->expect($name, Slider::class);
		return (float) $this->values[$name];
	}

	/** Slider value rounded to the nearest int, or the chosen index of a Dropdown / StepSlider. */
	public function getInt(string $name) : int{
		$this->expect($name, Slider::class, OptionControl::class);
		return (int) round((float) $this->values[$name]);
	}

	/** Text of the chosen Dropdown option or StepSlider step. */
	public function getOption(string $name) : string{
		$control = $this->expect($name, OptionControl::class);
		/** @var OptionControl $control */
		return $control->getOptions()[(int) $this->values[$name]];
	}

	/** @return array<string, bool|int|float|string> every answer, keyed by control name, in form order */
	public function getAll() : array{
		return $this->values;
	}

	/** The control definition (e.g. to read a Dropdown's option list). */
	public function getControl(string $name) : Control{
		return $this->controls[$name] ?? throw new \InvalidArgumentException("No control named \"$name\" in this form");
	}

	/** @param class-string<Control> ...$classes */
	private function expect(string $name, string ...$classes) : Control{
		$control = $this->getControl($name);
		foreach($classes as $class){
			if($control instanceof $class){
				return $control;
			}
		}
		$short = (new \ReflectionClass($control))->getShortName();
		throw new \InvalidArgumentException("Control \"$name\" is a $short, which this getter cannot read");
	}
}
