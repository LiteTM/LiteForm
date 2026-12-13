<?php

declare(strict_types=1);

namespace liteform;

use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

/**
 * A yes/no dialog with exactly two buttons.
 *
 *   ModalForm::create("Leave queue?", "You will lose your spot.")
 *       ->buttons("Leave", "Stay")
 *       ->onYes(fn(Player $p) => $this->queue->remove($p))
 *       ->onNo(fn(Player $p) => $p->sendMessage("Staying"))
 *       ->send($player);
 *
 * Or a single handler: ->onSubmit(fn(Player $p, bool $choice) => ...)
 * onSubmit runs in addition to onYes / onNo.
 */
class ModalForm extends BaseForm{

	/** @var (\Closure(Player, bool) : void)|null */
	protected ?\Closure $submitHandler = null;
	/** @var (\Closure(Player) : void)|null */
	protected ?\Closure $yesHandler = null;
	/** @var (\Closure(Player) : void)|null */
	protected ?\Closure $noHandler = null;

	public function __construct(
		string $title = "",
		protected string $content = "",
		protected string $yesText = "Yes",
		protected string $noText = "No"
	){
		parent::__construct($title);
	}

	public static function create(string $title = "", string $content = "", string $yesText = "Yes", string $noText = "No") : static{
		return new static($title, $content, $yesText, $noText);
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

	/** Sets the text of the top (yes) and bottom (no) buttons. @return $this */
	public function buttons(string $yesText, string $noText) : static{
		$this->yesText = $yesText;
		$this->noText = $noText;
		return $this;
	}

	public function getYesText() : string{ return $this->yesText; }

	public function getNoText() : string{ return $this->noText; }

	/** @param \Closure(Player) : void $handler @return $this */
	public function onYes(\Closure $handler) : static{
		$this->yesHandler = $handler;
		return $this;
	}

	/** @param \Closure(Player) : void $handler @return $this */
	public function onNo(\Closure $handler) : static{
		$this->noHandler = $handler;
		return $this;
	}

	/** @param \Closure(Player, bool) : void $handler @return $this */
	public function onSubmit(\Closure $handler) : static{
		$this->submitHandler = $handler;
		return $this;
	}

	protected function handleSubmit(Player $player, mixed $data) : void{
		if(!is_bool($data)){
			throw new FormValidationException("Expected a boolean, got " . gettype($data));
		}
		$handler = $data ? $this->yesHandler : $this->noHandler;
		if($handler !== null){
			$handler($player);
		}
		if($this->submitHandler !== null){
			($this->submitHandler)($player, $data);
		}
	}

	public function jsonSerialize() : array{
		return [
			"type" => "modal",
			"title" => $this->title,
			"content" => $this->content,
			"button1" => $this->yesText,
			"button2" => $this->noText,
		];
	}
}
