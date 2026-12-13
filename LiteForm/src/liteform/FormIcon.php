<?php

declare(strict_types=1);

namespace liteform;

/**
 * An image shown on a SimpleForm button or a server-settings CustomForm.
 *
 *   FormIcon::path("textures/items/diamond_sword")   // texture from a resource pack (vanilla or yours)
 *   FormIcon::url("https://example.com/icon.png")     // downloaded by the client
 *   FormIcon::of("textures/ui/icon_book_writable")    // auto-detects path vs url
 */
final class FormIcon implements \JsonSerializable{

	public const TYPE_PATH = "path";
	public const TYPE_URL = "url";

	private function __construct(
		private string $type,
		private string $data
	){}

	public static function path(string $path) : self{
		return new self(self::TYPE_PATH, $path);
	}

	public static function url(string $url) : self{
		return new self(self::TYPE_URL, $url);
	}

	/** "http://..." or "https://..." becomes a URL icon, anything else a resource-pack path. */
	public static function of(string $pathOrUrl) : self{
		return preg_match('/^https?:\/\//i', $pathOrUrl) === 1 ? self::url($pathOrUrl) : self::path($pathOrUrl);
	}

	/** Accepts an icon, a path/url string, or null. */
	public static function from(FormIcon|string|null $icon) : ?self{
		return is_string($icon) ? ($icon === "" ? null : self::of($icon)) : $icon;
	}

	public function getType() : string{ return $this->type; }

	public function getData() : string{ return $this->data; }

	/** @return array{type: string, data: string} */
	public function jsonSerialize() : array{
		return ["type" => $this->type, "data" => $this->data];
	}
}
