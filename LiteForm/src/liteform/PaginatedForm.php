<?php

declare(strict_types=1);

namespace liteform;

use liteform\element\Button;
use pocketmine\player\Player;

/**
 * A menu that splits a long list of buttons into pages with Previous / Next buttons.
 *
 *   $form = PaginatedForm::create("Online players", "Pick someone", perPage: 8);
 *   foreach($server->getOnlinePlayers() as $target){
 *       $form->button($target->getName(), "textures/items/name_tag", value: $target->getName());
 *   }
 *   $form->onSubmit(fn(Player $p, Button $b, int $index) => $p->sendMessage("Picked " . $b->getValue()))
 *        ->send($player);
 *
 * $index in onSubmit is the position in the full list, not on the page.
 */
class PaginatedForm{

	/** @var list<Button> */
	protected array $buttons = [];

	/** @var (\Closure(Player, Button, int) : void)|null */
	protected ?\Closure $submitHandler = null;
	/** @var (\Closure(Player, CloseReason) : void)|null */
	protected ?\Closure $closeHandler = null;

	protected string $previousText = "« Previous";
	protected string $nextText = "Next »";
	protected FormIcon|string|null $previousIcon = null;
	protected FormIcon|string|null $nextIcon = null;
	/** Appended to the title, %d = page, %d = page count. Empty to disable. */
	protected string $pageFormat = " (%d/%d)";

	public function __construct(
		protected string $title = "",
		protected string $content = "",
		protected int $perPage = 10
	){
		if($perPage < 1){
			throw new \InvalidArgumentException("perPage must be at least 1");
		}
	}

	public static function create(string $title = "", string $content = "", int $perPage = 10) : static{
		return new static($title, $content, $perPage);
	}

	/** @param (\Closure(Player, Button, int) : void)|null $onClick @return $this */
	public function button(string $text, FormIcon|string|null $icon = null, ?\Closure $onClick = null, ?string $value = null) : static{
		$this->buttons[] = new Button($text, FormIcon::from($icon), $onClick, $value);
		return $this;
	}

	/** @return $this */
	public function addButton(Button $button) : static{
		$this->buttons[] = $button;
		return $this;
	}

	/** @param \Closure(Player, Button, int) : void $handler @return $this */
	public function onSubmit(\Closure $handler) : static{
		$this->submitHandler = $handler;
		return $this;
	}

	/** @param \Closure(Player, CloseReason) : void $handler @return $this */
	public function onClose(\Closure $handler) : static{
		$this->closeHandler = $handler;
		return $this;
	}

	/** Customizes the navigation buttons (text and optional icons). @return $this */
	public function navigation(string $previousText, string $nextText, FormIcon|string|null $previousIcon = null, FormIcon|string|null $nextIcon = null) : static{
		$this->previousText = $previousText;
		$this->nextText = $nextText;
		$this->previousIcon = $previousIcon;
		$this->nextIcon = $nextIcon;
		return $this;
	}

	/** sprintf format appended to the title, e.g. " - Page %d of %d". "" disables it. @return $this */
	public function pageFormat(string $format) : static{
		$this->pageFormat = $format;
		return $this;
	}

	public function getPageCount() : int{
		return max(1, (int) ceil(count($this->buttons) / $this->perPage));
	}

	/** Sends the given page (0-based, clamped to the valid range). */
	public function send(Player $player, int $page = 0) : void{
		$this->buildPage($page)->send($player);
	}

	/** Builds the SimpleForm for one page, if you want to tweak it before sending. */
	public function buildPage(int $page) : SimpleForm{
		$pages = $this->getPageCount();
		$page = max(0, min($pages - 1, $page));
		$offset = $page * $this->perPage;

		$title = $this->title . ($this->pageFormat !== "" && $pages > 1 ? sprintf($this->pageFormat, $page + 1, $pages) : "");
		$form = SimpleForm::create($title, $this->content);

		if($page > 0){
			$form->button($this->previousText, $this->previousIcon, fn(Player $p) => $this->send($p, $page - 1));
		}
		foreach(array_slice($this->buttons, $offset, $this->perPage) as $i => $button){
			$index = $offset + $i;
			$form->addButton(new Button(
				$button->getText(),
				$button->getIcon(),
				function(Player $p) use ($button, $index) : void{
					$handler = $button->getClickHandler() ?? $this->submitHandler;
					if($handler !== null){
						$handler($p, $button, $index);
					}
				},
				$button->getValue()
			));
		}
		if($page < $pages - 1){
			$form->button($this->nextText, $this->nextIcon, fn(Player $p) => $this->send($p, $page + 1));
		}
		if($this->closeHandler !== null){
			$form->onClose($this->closeHandler);
		}
		return $form;
	}
}
