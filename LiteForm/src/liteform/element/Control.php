<?php

declare(strict_types=1);

namespace liteform\element;

use pocketmine\form\FormValidationException;

/**
 * A CustomForm element the player fills in. Its answer is read back by name.
 * Extend this to add your own control types.
 */
abstract class Control implements Element{

	public function __construct(
		protected string $name,
		protected string $text,
		protected ?string $tooltip = null
	){
		if($name === ""){
			throw new \InvalidArgumentException("Control name cannot be empty");
		}
	}

	public function getName() : string{ return $this->name; }

	public function getText() : string{ return $this->text; }

	public function getTooltip() : ?string{ return $this->tooltip; }

	/** Hover text next to the control (newer clients; ignored by old ones). @return $this */
	public function setTooltip(?string $tooltip) : static{
		$this->tooltip = $tooltip;
		return $this;
	}

	/** The JSON "type" of this control, e.g. "toggle". */
	abstract protected function getType() : string;

	/** @return array<string, mixed> the type-specific JSON fields */
	abstract protected function serializeFields() : array;

	/**
	 * Checks the raw value the client sent and returns it normalized.
	 *
	 * @throws FormValidationException
	 */
	abstract public function validate(mixed $value) : bool|int|float|string;

	/** The value shown before the player changes anything. */
	abstract public function getDefault() : bool|int|float|string;

	final public function jsonSerialize() : array{
		$json = ["type" => $this->getType(), "text" => $this->text] + $this->serializeFields();
		if($this->tooltip !== null){
			$json["tooltip"] = $this->tooltip;
		}
		return $json;
	}

	protected static function wrongType(string $expected, mixed $value) : FormValidationException{
		return new FormValidationException("Expected $expected, got " . get_debug_type($value));
	}
}
