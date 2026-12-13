<?php

declare(strict_types=1);

namespace liteform;

use liteform\element\Button;
use liteform\element\Divider;
use liteform\element\Element;
use liteform\element\Header;
use liteform\element\Label;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

/**
 * A menu: a title, body text and a list of buttons (each with an optional icon).
 * Headers, labels and dividers can be mixed in between the buttons (Bedrock 1.21.70+);
 * they do not count toward button indexes.
 *
 *   SimpleForm::create("Server Menu", "Pick one")
 *       ->header("Games")
 *       ->button("Duels", "textures/items/diamond_sword", fn(Player $p) => $p->sendMessage("Duels!"))
 *       ->button("FFA", FormIcon::url("https://i.imgur.com/x.png"), value: "ffa")
 *       ->divider()
 *       ->button("Close")
 *       ->onSubmit(fn(Player $p, Button $b, int $index) => $p->sendMessage("You chose " . $b->getValue()))
 *       ->onClose(fn(Player $p) => $p->sendMessage("Closed"))
 *       ->send($player);
 *
 * When a button has its own click handler only that handler runs; otherwise onSubmit runs.
 */
class SimpleForm extends BaseForm{

	/** @var list<Element> buttons and decorations, in display order */
	protected array $elements = [];
	/** @var list<Button> buttons only; the client answers with an index into this list */
	protected array $buttons = [];

	/** @var (\Closure(Player, Button, int) : void)|null */
	protected ?\Closure $submitHandler = null;

	public function __construct(string $title = "", protected string $content = ""){
		parent::__construct($title);
	}

	public static function create(string $title = "", string $content = "") : static{
		return new static($title, $content);
	}

	public function getContent() : string{ return $this->content; }

	/** @return $this */
	public function setContent(string $content) : static{
		$this->content = $content;
		return $this;
	}

	/** @return $this */
	public function content(string $content) : static{
		return $this->setContent($content);
	}

	/**
	 * @param FormIcon|string|null                 $icon    FormIcon, a texture path, or an http(s) url
	 * @param (\Closure(Player, Button, int) : void)|null $onClick runs instead of onSubmit when this button is pressed
	 * @param string|null                          $value   your own id for the button (defaults to its text)
	 * @return $this
	 */
	public function button(string $text, FormIcon|string|null $icon = null, ?\Closure $onClick = null, ?string $value = null) : static{
		return $this->addButton(new Button($text, FormIcon::from($icon), $onClick, $value));
	}

	/** @return $this */
	public function addButton(Button $button) : static{
		$this->elements[] = $button;
		$this->buttons[] = $button;
		return $this;
	}

	/**
	 * Adds several buttons at once.
	 *
	 * @param iterable<Button> $buttons
	 * @return $this
	 */
	public function addButtons(iterable $buttons) : static{
		foreach($buttons as $button){
			$this->addButton($button);
		}
		return $this;
	}

	/** Large bold text between buttons. @return $this */
	public function header(string $text) : static{
		$this->elements[] = new Header($text);
		return $this;
	}

	/** Plain text between buttons. @return $this */
	public function label(string $text) : static{
		$this->elements[] = new Label($text);
		return $this;
	}

	/** A horizontal line between buttons. @return $this */
	public function divider() : static{
		$this->elements[] = new Divider();
		return $this;
	}

	/**
	 * Runs when a button without its own click handler is pressed.
	 * The callback may take (Player), (Player, Button) or (Player, Button, int $index).
	 *
	 * @param \Closure(Player, Button, int) : void $handler
	 * @return $this
	 */
	public function onSubmit(\Closure $handler) : static{
		$this->submitHandler = $handler;
		return $this;
	}

	/** @return list<Button> */
	public function getButtons() : array{ return $this->buttons; }

	public function getButton(int $index) : ?Button{ return $this->buttons[$index] ?? null; }

	/** @return list<Element> */
	public function getElements() : array{ return $this->elements; }

	protected function handleSubmit(Player $player, mixed $data) : void{
		if(is_float($data) && floor($data) === $data){
			$data = (int) $data;
		}
		if(!is_int($data)){
			throw new FormValidationException("Expected a button index, got " . gettype($data));
		}
		$button = $this->buttons[$data] ?? throw new FormValidationException("Button index $data does not exist (form has " . count($this->buttons) . " buttons)");

		$handler = $button->getClickHandler() ?? $this->submitHandler;
		if($handler !== null){
			$handler($player, $button, $data);
		}
	}

	public function jsonSerialize() : array{
		return [
			"type" => "form",
			"title" => $this->title,
			"content" => $this->content,
			"buttons" => $this->elements,
		];
	}
}
