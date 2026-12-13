<?php

declare(strict_types=1);

namespace liteform\element;

use liteform\FormIcon;
use pocketmine\player\Player;

/** A SimpleForm button with optional icon, click handler and id value. */
class Button implements Element{

	/**
	 * @param (\Closure(Player, Button, int) : void)|null $onClick
	 * @param string|null $value your own id for the button; getValue() falls back to the text
	 */
	public function __construct(
		protected string $text,
		protected ?FormIcon $icon = null,
		protected ?\Closure $onClick = null,
		protected ?string $value = null
	){}

	/** @param (\Closure(Player, Button, int) : void)|null $onClick */
	public static function create(string $text, FormIcon|string|null $icon = null, ?\Closure $onClick = null, ?string $value = null) : static{
		return new static($text, FormIcon::from($icon), $onClick, $value);
	}

	public function getText() : string{ return $this->text; }

	public function getIcon() : ?FormIcon{ return $this->icon; }

	public function getValue() : string{ return $this->value ?? $this->text; }

	/** @return (\Closure(Player, Button, int) : void)|null */
	public function getClickHandler() : ?\Closure{ return $this->onClick; }

	/** @param (\Closure(Player, Button, int) : void)|null $onClick @return $this */
	public function onClick(?\Closure $onClick) : static{
		$this->onClick = $onClick;
		return $this;
	}

	public function jsonSerialize() : array{
		$json = ["text" => $this->text];
		if($this->icon !== null){
			$json["image"] = $this->icon;
		}
		return $json;
	}
}
