<?php

declare(strict_types=1);

namespace liteform;

use pocketmine\event\EventPriority;
use pocketmine\event\server\DataPacketReceiveEvent;
use pocketmine\form\FormValidationException;
use pocketmine\network\mcpe\protocol\ModalFormResponsePacket;
use pocketmine\network\mcpe\protocol\ServerSettingsRequestPacket;
use pocketmine\network\mcpe\protocol\ServerSettingsResponsePacket;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;

/**
 * Entry point and one-line helpers.
 *
 * Forms work without any setup. Call LiteForm::register($this) in onEnable() only if you want:
 *   - CloseReason::CLOSED / BUSY in onClose callbacks (otherwise always UNKNOWN)
 *   - a custom page in the client's Settings screen (setServerSettings)
 */
final class LiteForm{

	private static ?Plugin $plugin = null;

	/** @var (\Closure(Player) : ?CustomForm)|null */
	private static ?\Closure $settingsProvider = null;

	/** @var \WeakMap<Player, array{int, CustomForm}> settings form waiting for an answer, per player */
	private static \WeakMap $pendingSettings;

	/** @var \WeakMap<Player, CloseReason> */
	private static \WeakMap $closeReasons;

	private function __construct(){}

	/** Hooks the packet listener. Safe to call more than once; only the first plugin is used. */
	public static function register(Plugin $plugin) : void{
		if(self::$plugin !== null && self::$plugin->isEnabled()){
			return;
		}
		self::$plugin = $plugin;
		self::$pendingSettings = new \WeakMap();
		self::$closeReasons = new \WeakMap();

		$plugin->getServer()->getPluginManager()->registerEvent(
			DataPacketReceiveEvent::class,
			self::onPacketReceive(...),
			EventPriority::LOWEST,
			$plugin
		);
	}

	public static function isRegistered() : bool{
		return self::$plugin !== null && self::$plugin->isEnabled();
	}

	/**
	 * Adds your own tab to the client's Settings screen. The provider is called each time a player
	 * opens Settings; return null to show nothing for that player. Use CustomForm::setIcon() for the tab icon.
	 * Requires register().
	 *
	 *   LiteForm::setServerSettings(fn(Player $p) => CustomForm::create("My Server")
	 *       ->setIcon("textures/ui/settings_glyph_color_2x")
	 *       ->toggle("scoreboard", "Show scoreboard", true)
	 *       ->onSubmit(fn(Player $p, CustomFormResponse $r) => ...));
	 *
	 * @param (\Closure(Player) : ?CustomForm)|null $provider null removes the page
	 */
	public static function setServerSettings(?\Closure $provider) : void{
		if($provider !== null && !self::isRegistered()){
			throw new \LogicException("Call LiteForm::register(\$plugin) before setServerSettings()");
		}
		self::$settingsProvider = $provider;
	}

	/** @internal Used by BaseForm to learn why a form was closed. */
	public static function takeCloseReason(Player $player) : CloseReason{
		if(!self::isRegistered() || !isset(self::$closeReasons[$player])){
			return CloseReason::UNKNOWN;
		}
		$reason = self::$closeReasons[$player];
		unset(self::$closeReasons[$player]);
		return $reason;
	}

	private static function onPacketReceive(DataPacketReceiveEvent $event) : void{
		$packet = $event->getPacket();
		$player = $event->getOrigin()->getPlayer();
		if($player === null){
			return;
		}

		if($packet instanceof ServerSettingsRequestPacket){
			$event->cancel();
			$provider = self::$settingsProvider;
			$form = $provider !== null ? $provider($player) : null;
			if($form === null){
				return;
			}
			// High id range so it never clashes with Player's own form counter (which starts at 0).
			$id = mt_rand(0x40000000, 0x7fffffff);
			self::$pendingSettings[$player] = [$id, $form];
			$event->getOrigin()->sendDataPacket(ServerSettingsResponsePacket::create($id, json_encode($form, JSON_THROW_ON_ERROR)));
			return;
		}

		if(!$packet instanceof ModalFormResponsePacket){
			return;
		}

		$pending = self::$pendingSettings[$player] ?? null;
		if($pending !== null && $pending[0] === $packet->formId){
			$event->cancel();
			unset(self::$pendingSettings[$player]);
			self::handleSettingsResponse($player, $pending[1], $packet);
			return;
		}

		if($packet->cancelReason !== null){
			self::$closeReasons[$player] = $packet->cancelReason === ModalFormResponsePacket::CANCEL_REASON_USER_BUSY ? CloseReason::BUSY : CloseReason::CLOSED;
		}
	}

	private static function handleSettingsResponse(Player $player, CustomForm $form, ModalFormResponsePacket $packet) : void{
		$data = null;
		if($packet->cancelReason !== null){
			self::$closeReasons[$player] = $packet->cancelReason === ModalFormResponsePacket::CANCEL_REASON_USER_BUSY ? CloseReason::BUSY : CloseReason::CLOSED;
		}elseif($packet->formData !== null){
			try{
				$data = json_decode($packet->formData, true, 16, JSON_THROW_ON_ERROR);
			}catch(\JsonException $e){
				self::$plugin?->getLogger()->debug("Bad server-settings response from " . $player->getName() . ": " . $e->getMessage());
				return;
			}
		}
		try{
			$form->handleResponse($player, $data);
		}catch(FormValidationException $e){
			self::$plugin?->getLogger()->debug("Invalid server-settings response from " . $player->getName() . ": " . $e->getMessage());
		}
	}

	/*
	 * ---- One-line helpers ----
	 */

	/**
	 * Yes/no question.
	 *
	 *   LiteForm::confirm($player, "Reset stats?", "This cannot be undone.", fn(Player $p) => $this->reset($p));
	 *
	 * @param \Closure(Player) : void      $onYes
	 * @param (\Closure(Player) : void)|null $onNo runs on "no" and when the form is closed
	 */
	public static function confirm(Player $player, string $title, string $content, \Closure $onYes, ?\Closure $onNo = null, string $yesText = "Confirm", string $noText = "Cancel") : void{
		$form = ModalForm::create($title, $content, $yesText, $noText)->onYes($onYes);
		if($onNo !== null){
			$form->onNo($onNo)->onClose($onNo);
		}
		$form->send($player);
	}

	/**
	 * Message with a single button.
	 *
	 * @param (\Closure(Player) : void)|null $then runs when the button is pressed or the form closed
	 */
	public static function alert(Player $player, string $title, string $content, string $buttonText = "OK", ?\Closure $then = null) : void{
		$form = SimpleForm::create($title, $content)->button($buttonText);
		if($then !== null){
			$form->onSubmit($then)->onClose($then);
		}
		$form->send($player);
	}

	/**
	 * Asks for one line of text.
	 *
	 *   LiteForm::prompt($player, "Rename", "New name", fn(Player $p, string $name) => ...);
	 *
	 * @param \Closure(Player, string) : void $onSubmit
	 */
	public static function prompt(Player $player, string $title, string $text, \Closure $onSubmit, string $placeholder = "", string $default = "", ?\Closure $onClose = null) : void{
		$form = CustomForm::create($title)
			->input("value", $text, $placeholder, $default)
			->onSubmit(fn(Player $p, CustomFormResponse $r) => $onSubmit($p, $r->getString("value")));
		if($onClose !== null){
			$form->onClose($onClose);
		}
		$form->send($player);
	}
}
