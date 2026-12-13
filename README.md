# LiteForm

A lightweight form library for **PocketMine-MP 5**. Build menus, dialogs and settings forms in one chain of calls, with button icons and every element the Bedrock client supports.

```php
SimpleForm::create("Server Menu", "Pick a game")
    ->button("Duels", "textures/items/diamond_sword", fn(Player $p) => $this->openDuels($p))
    ->button("Close")
    ->send($player);
```

## Features

- Every form type: simple menus, yes/no dialogs and custom forms
- Every element: button, toggle, input, slider, step slider, dropdown, label, header and divider
- Button icons from a resource-pack path or a URL
- Tooltips on custom form inputs
- Answers read back by name, with types and ranges checked for you
- Paginated menus for long lists
- A custom tab in the player's Settings screen
- Tells you whether a form was closed by the player or refused because the client was busy
- One-line `confirm`, `alert` and `prompt` helpers

## Requirements

- PocketMine-MP 5.x
- PHP 8.1 or newer
- Bedrock 1.21.70 or newer for headers, dividers and tooltips

## Installation

**Poggit:** add LiteForm to your `.poggit.yml` as a virion. The antigen is `liteform`.

**Folder plugin:** copy `src/liteform` into your plugin's `src/` folder.

> Two plugins that both ship `liteform` unshaded will conflict. If you copy it by hand, rename the namespace, for example to `yourplugin\libs\liteform`.

## Simple form

A list of buttons. Each button can have an icon, its own handler and an id.

```php
use liteform\SimpleForm;
use liteform\FormIcon;
use liteform\element\Button;

SimpleForm::create("Server Menu", "Pick a game")
    ->header("Games")
    ->button("Duels", "textures/items/diamond_sword", fn(Player $p) => $this->openDuels($p))
    ->button("FFA", FormIcon::url("https://example.com/ffa.png"), value: "ffa")
    ->divider()
    ->button("Close", value: "close")
    ->onSubmit(fn(Player $p, Button $button, int $index) => $p->sendMessage("You picked " . $button->getValue()))
    ->send($player);
```

- **Icons:** pass a path like `"textures/items/apple"`, an `https://` URL, or a `FormIcon`.
- **Handlers:** a button with its own handler runs that handler. Every other button goes to `onSubmit`.
- **Index:** `$index` counts buttons only, so headers, labels and dividers never shift it.

## Modal form

A dialog with two buttons.

```php
use liteform\ModalForm;

ModalForm::create("Leave queue?", "You will lose your spot.", "Leave", "Stay")
    ->onYes(fn(Player $p) => $this->queue->remove($p))
    ->onNo(fn(Player $p) => $p->sendMessage("Staying in queue"))
    ->send($player);
```

Use `->onSubmit(fn(Player $p, bool $choice) => ...)` to handle both buttons in one place.

## Custom form

A form with inputs. Give each input a name, then read its answer by that name.

```php
use liteform\CustomForm;
use liteform\CustomFormResponse;

CustomForm::create("Duel Settings")
    ->header("Match")
    ->dropdown("kit", "Kit", ["NoDebuff", "Sumo", "Gapple"])
    ->slider("rounds", "Rounds", min: 1, max: 5, step: 1, default: 3)
    ->stepSlider("time", "Time limit", ["1m", "3m", "5m"], default: 1)
    ->divider()
    ->toggle("ranked", "Ranked", tooltip: "Counts toward your ELO")
    ->input("note", "Note", placeholder: "Optional")
    ->onSubmit(function(Player $p, CustomFormResponse $response) : void{
        $kit    = $response->getOption("kit");    // "Sumo"
        $rounds = $response->getInt("rounds");    // 3
        $ranked = $response->getBool("ranked");   // false
        $note   = $response->getString("note");   // ""
    })
    ->send($player);
```

### Elements

| Element | Method | Answer |
|---|---|---|
| Toggle | `toggle(name, text, default, tooltip)` | `getBool()` |
| Input | `input(name, text, placeholder, default, tooltip)` | `getString()` |
| Slider | `slider(name, text, min, max, step, default, tooltip)` | `getFloat()`, `getInt()` |
| Step slider | `stepSlider(name, text, steps, default, tooltip)` | `getInt()` index, `getOption()` text |
| Dropdown | `dropdown(name, text, options, default, tooltip)` | `getInt()` index, `getOption()` text |
| Label | `label(text)` | none |
| Header | `header(text)` | none |
| Divider | `divider()` | none |

`CustomFormResponse` also has `get()`, `has()` and `getAll()`.

### Validation

LiteForm checks every answer before your callback runs. If the client sends something the form could not have produced, such as a wrong type, a value out of range or the wrong number of values, the response is logged and dropped.

Building a form with a duplicate name, an empty option list or a default outside the range throws an `InvalidArgumentException` right away.

## Paginated form

Splits a long list of buttons into pages with Previous and Next buttons.

```php
use liteform\PaginatedForm;

$form = PaginatedForm::create("Players", "Pick someone", perPage: 8);
foreach($this->getServer()->getOnlinePlayers() as $target){
    $form->button($target->getName(), "textures/items/name_tag", value: $target->getName());
}
$form->onSubmit(fn(Player $p, Button $button) => $this->openProfile($p, $button->getValue()))
    ->send($player);
```

`$index` is the position in the full list, not on the page. Use `->navigation("« Back", "More »")` to change the page buttons, and `->send($player, 2)` to open a specific page (pages start at 0).

## Closing a form

Every form has `onClose`. The second argument is optional.

```php
use liteform\CloseReason;

$form->onClose(function(Player $p, CloseReason $reason) : void{
    if($reason === CloseReason::BUSY){
        // The client was in chat or an inventory and refused the form.
    }
});
```

| Reason | Meaning |
|---|---|
| `CLOSED` | The player closed the form. |
| `BUSY` | The client was showing another screen. Send the form again later. |
| `UNKNOWN` | `LiteForm::register()` was not called, so the reason is not known. |

## Settings tab

Adds your own tab to the player's Settings screen. The callback runs each time a player opens Settings. Return `null` to show nothing to that player.

```php
use liteform\LiteForm;

protected function onEnable() : void{
    LiteForm::register($this);
    LiteForm::setServerSettings(fn(Player $p) => CustomForm::create("My Server")
        ->setIcon("textures/items/book_writable")
        ->toggle("scoreboard", "Show scoreboard", true)
        ->onSubmit(fn(Player $p, CustomFormResponse $r) => $this->setScoreboard($p, $r->getBool("scoreboard"))));
}
```

`LiteForm::register($this)` is only needed for the settings tab and for close reasons. Every other feature works without it.

## Helpers

```php
LiteForm::confirm($player, "Reset stats?", "This cannot be undone.", fn(Player $p) => $this->reset($p));
LiteForm::alert($player, "Welcome", "Have fun!");
LiteForm::prompt($player, "Rename", "New name", fn(Player $p, string $name) => $this->rename($p, $name));
```

## Tips

- A form holds no player data. Build it once and send it to many players with `$form->send(...$players)`.
- Things can change while a form is open. In your callbacks, check again that the player is still in the queue, the arena still exists, and so on.
- Callbacks may take fewer arguments than listed. `fn(Player $p) => ...` works everywhere.
- To add your own input type, extend `liteform\element\Control`.

## Example plugin

`examples/LiteFormExample` uses every feature. Copy `src/liteform` into its `src/` folder, load it, and run `/forms` in game.
