<?php

declare(strict_types=1);

namespace liteform;

use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

/**
 * Shared base of every form. A form object holds no per-player state, so one instance
 * can be built once and sent to many players.
 */
abstract class BaseForm implements Form{

	/** @var (\Closure(Player, CloseReason) : void)|null */
	protected ?\Closure $closeHandler = null;

	public function __construct(protected string $title = ""){}

	public function getTitle() : string{ return $this->title; }

	/** @return $this */
	public function setTitle(string $title) : static{
		$this->title = $title;
		return $this;
	}

	/** @return $this */
	public function title(string $title) : static{
		return $this->setTitle($title);
	}

	/**
	 * Called when the player closes the form without answering (or the client was busy).
	 * The callback may take just (Player $player) or (Player $player, CloseReason $reason).
	 *
	 * @param \Closure(Player, CloseReason) : void $handler
	 * @return $this
	 */
	public function onClose(\Closure $handler) : static{
		$this->closeHandler = $handler;
		return $this;
	}

	/** Sends this form to one or more players. Offline players are skipped. */
	public function send(Player ...$players) : void{
		foreach($players as $player){
			if($player->isOnline()){
				$player->sendForm($this);
			}
		}
	}

	/** @internal Called by PocketMine when the client answers. */
	final public function handleResponse(Player $player, $data) : void{
		if($data === null){
			$reason = LiteForm::takeCloseReason($player);
			if($this->closeHandler !== null){
				($this->closeHandler)($player, $reason);
			}
			return;
		}
		$this->handleSubmit($player, $data);
	}

	/**
	 * @throws FormValidationException if the client sent data this form could not have produced
	 */
	abstract protected function handleSubmit(Player $player, mixed $data) : void;

	/** @return array<string, mixed> */
	abstract public function jsonSerialize() : array;
}
