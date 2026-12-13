<?php

declare(strict_types=1);

namespace liteform\element;

/** Slider that snaps between labelled steps. Answer: index of the chosen step. */
class StepSlider extends OptionControl{

	protected function getType() : string{ return "step_slider"; }

	protected function serializeFields() : array{
		return ["steps" => $this->options, "default" => $this->default];
	}
}
