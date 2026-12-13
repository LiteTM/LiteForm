<?php

declare(strict_types=1);

namespace liteformexample;

use liteform\CloseReason;
use liteform\CustomForm;
use liteform\CustomFormResponse;
use liteform\element\Button;
use liteform\LiteForm;
use liteform\FormIcon;
use liteform\ModalForm;
use liteform\PaginatedForm;
use liteform\SimpleForm;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\TextFormat as TF;

final class Main extends PluginBase{

	protected function onEnable() : void{
		// Optional: close reasons + a custom page in the client's Settings screen.
		LiteForm::register($this);
		LiteForm::setServerSettings(fn(Player $player) => CustomForm::create("LiteForm Demo")
			->setIcon("textures/items/book_writable")
			->label("Your personal settings")
			->toggle("chat", "Show chat messages", true)
			->onSubmit(function(Player $p, CustomFormResponse $r) : void{
				$p->sendMessage("Chat " . ($r->getBool("chat") ? "on" : "off"));
			}));
	}

	public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool{
		if(!$sender instanceof Player){
			$sender->sendMessage(TF::RED . "Use this in-game.");
			return true;
		}
		$this->mainMenu($sender);
		return true;
	}

	private function mainMenu(Player $player) : void{
		SimpleForm::create(TF::BOLD . "LiteForm Demo", "Pick a form type")
			->header("Forms")
			->button("Custom form", "textures/items/book_writable", fn(Player $p) => $this->customForm($p))
			->button("Modal form", FormIcon::path("textures/items/diamond_sword"), fn(Player $p) => $this->modalForm($p))
			->button("Paginated list", "textures/items/paper", fn(Player $p) => $this->paginated($p))
			->divider()
			->label("Quick helpers")
			->button("Prompt", value: "prompt")
			->button("Alert", value: "alert")
			->onSubmit(function(Player $p, Button $b) : void{
				match($b->getValue()){
					"prompt" => LiteForm::prompt($p, "Prompt", "Say something", fn(Player $p, string $text) => $p->sendMessage("You said: $text")),
					"alert" => LiteForm::alert($p, "Alert", "Hello " . $p->getName() . "!", "Back", fn(Player $p) => $this->mainMenu($p)),
					default => null,
				};
			})
			->onClose(function(Player $p, CloseReason $reason) : void{
				$p->sendMessage("Menu closed (" . $reason->name . ")");
			})
			->send($player);
	}

	private function customForm(Player $player) : void{
		CustomForm::create("Duel Settings")
			->header("Match")
			->dropdown("kit", "Kit", ["NoDebuff", "Sumo", "Gapple"], 0, "The loadout both players get")
			->slider("rounds", "Rounds", 1, 5, 1, 3)
			->stepSlider("time", "Time limit", ["1 min", "3 min", "5 min"], 1)
			->divider()
			->toggle("ranked", "Ranked", false, tooltip: "Counts toward ELO")
			->input("note", "Note", "optional")
			->onSubmit(function(Player $p, CustomFormResponse $r) : void{
				$p->sendMessage(sprintf(
					"Kit %s, %d rounds, %s, %s, note: \"%s\"",
					$r->getOption("kit"), $r->getInt("rounds"), $r->getOption("time"),
					$r->getBool("ranked") ? "ranked" : "unranked", $r->getString("note")
				));
			})
			->onClose(fn(Player $p) => $this->mainMenu($p))
			->send($player);
	}

	private function modalForm(Player $player) : void{
		ModalForm::create("Are you sure?", "This is a modal form.", "Yes!", "Nope")
			->onYes(fn(Player $p) => $p->sendMessage(TF::GREEN . "You said yes"))
			->onNo(fn(Player $p) => $this->mainMenu($p))
			->send($player);
	}

	private function paginated(Player $player) : void{
		$form = PaginatedForm::create("Numbers", "25 buttons, 8 per page", 8);
		for($i = 1; $i <= 25; $i++){
			$form->button("Number $i", value: (string) $i);
		}
		$form->onSubmit(fn(Player $p, Button $b, int $index) => $p->sendMessage("Picked " . $b->getValue() . " (index $index)"))
			->send($player);
	}
}
