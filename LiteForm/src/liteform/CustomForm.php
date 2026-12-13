<?php

declare(strict_types=1);

namespace liteform;

use liteform\element\Control;
use liteform\element\Divider;
use liteform\element\Dropdown;
use liteform\element\Element;
use liteform\element\Header;
use liteform\element\Input;
use liteform\element\Label;
use liteform\element\Slider;
use liteform\element\StepSlider;
use liteform\element\Toggle;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

/**
 * A settings-style form with inputs. Every input has a name you read the answer back by.
 *
 *   CustomForm::create("Duel Settings")
 *       ->header("Match")
 *       ->dropdown("kit", "Kit", ["NoDebuff", "Sumo", "Gapple"])
 *       ->slider("rounds", "Rounds", 1, 5, 1, 3)
 *       ->stepSlider("time", "Time limit", ["1m", "3m", "5m"], 1)
 *       ->divider()
 *       ->toggle("ranked", "Ranked", false, tooltip: "Counts toward ELO")
 *       ->input("note", "Note", "optional")
 *       ->onSubmit(function(Player $p, CustomFormResponse $r) : void{
 *           $p->sendMessage($r->getOption("kit") . " x" . $r->getInt("rounds") . ($r->getBool("ranked") ? " ranked" : ""));
 *       })
 *       ->send($player);
 */
class CustomForm extends BaseForm{

	/** @var list<Element> */
	protected array $elements = [];
	/** @var array<string, Control> */
	protected array $controls = [];

	protected ?FormIcon $icon = null;

	/** @var (\Closure(Player, CustomFormResponse) : void)|null */
	protected ?\Closure $submitHandler = null;

	public static function create(string $title = "") : static{
		return new static($title);
	}

	/**
	 * Icon shown on the tab when this form is used as the server-settings page
	 * (see LiteForm::setServerSettings). Ignored by normal forms.
	 *
	 * @return $this
	 */
	public function setIcon(FormIcon|string|null $icon) : static{
		$this->icon = FormIcon::from($icon);
		return $this;
	}

	public function getIcon() : ?FormIcon{ return $this->icon; }

	/** @return $this */
	public function addElement(Element $element) : static{
		if($element instanceof Control){
			$name = $element->getName();
			if(isset($this->controls[$name])){
				throw new \InvalidArgumentException("A control named \"$name\" already exists in this form");
			}
			$this->controls[$name] = $element;
		}
		$this->elements[] = $element;
		return $this;
	}

	/** @return $this */
	public function label(string $text) : static{
		return $this->addElement(new Label($text));
	}

	/** @return $this */
	public function header(string $text) : static{
		return $this->addElement(new Header($text));
	}

	/** @return $this */
	public function divider() : static{
		return $this->addElement(new Divider());
	}

	/** On/off switch. Answer: bool. @return $this */
	public function toggle(string $name, string $text, bool $default = false, ?string $tooltip = null) : static{
		return $this->addElement(new Toggle($name, $text, $default, $tooltip));
	}

	/** Text field. Answer: string. @return $this */
	public function input(string $name, string $text, string $placeholder = "", string $default = "", ?string $tooltip = null) : static{
		return $this->addElement(new Input($name, $text, $placeholder, $default, $tooltip));
	}

	/** Number slider. Answer: float (use getInt for whole numbers). Default = $min. @return $this */
	public function slider(string $name, string $text, float $min, float $max, float $step = 1.0, ?float $default = null, ?string $tooltip = null) : static{
		return $this->addElement(new Slider($name, $text, $min, $max, $step, $default, $tooltip));
	}

	/**
	 * Slider over fixed labels. Answer: index (getInt) or label (getOption).
	 * @param list<string> $steps
	 * @return $this
	 */
	public function stepSlider(string $name, string $text, array $steps, int $default = 0, ?string $tooltip = null) : static{
		return $this->addElement(new StepSlider($name, $text, $steps, $default, $tooltip));
	}

	/**
	 * Drop-down list. Answer: index (getInt) or option text (getOption).
	 * @param list<string> $options
	 * @return $this
	 */
	public function dropdown(string $name, string $text, array $options, int $default = 0, ?string $tooltip = null) : static{
		return $this->addElement(new Dropdown($name, $text, $options, $default, $tooltip));
	}

	/** @param \Closure(Player, CustomFormResponse) : void $handler @return $this */
	public function onSubmit(\Closure $handler) : static{
		$this->submitHandler = $handler;
		return $this;
	}

	/** @return list<Element> */
	public function getElements() : array{ return $this->elements; }

	/** @return array<string, Control> */
	public function getControls() : array{ return $this->controls; }

	public function getControl(string $name) : ?Control{ return $this->controls[$name] ?? null; }

	protected function handleSubmit(Player $player, mixed $data) : void{
		if(!is_array($data) || !array_is_list($data)){
			throw new FormValidationException("Expected a list of values, got " . gettype($data));
		}

		// Clients send one value per element (null for labels/headers/dividers).
		// Accept a list with only the control values too, in case decorations are left out.
		if(count($data) === count($this->elements)){
			$controls = [];
			foreach($this->elements as $i => $element){
				if($element instanceof Control){
					$controls[] = [$element, $data[$i]];
				}
			}
		}elseif(count($data) === count($this->controls)){
			$controls = array_map(null, array_values($this->controls), $data);
		}else{
			throw new FormValidationException("Expected " . count($this->elements) . " values, got " . count($data));
		}

		$values = [];
		foreach($controls as [$control, $raw]){
			try{
				$values[$control->getName()] = $control->validate($raw);
			}catch(FormValidationException $e){
				throw new FormValidationException("\"" . $control->getName() . "\": " . $e->getMessage(), 0, $e);
			}
		}

		if($this->submitHandler !== null){
			($this->submitHandler)($player, new CustomFormResponse($this->controls, $values));
		}
	}

	public function jsonSerialize() : array{
		$json = [
			"type" => "custom_form",
			"title" => $this->title,
			"content" => $this->elements,
		];
		if($this->icon !== null){
			$json["icon"] = $this->icon;
		}
		return $json;
	}
}
