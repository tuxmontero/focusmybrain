<aside
    id="fmb-timer"
    class="fmb-timer"
    data-mode="{{ $timer['mode'] }}"
    data-type="{{ $timer['type'] ?? 'idle' }}"
    data-remaining="{{ $timer['remaining_seconds'] }}"
    data-total="{{ $timer['total_seconds'] }}"
    data-ends-at="{{ $timer['ends_at'] }}"
    data-server-now="{{ $timer['server_now'] }}"
    data-sound="{{ $sound ? '1' : '0' }}"
    data-over-title="{{ __('focus.tab.over') }}"
    data-break-over-title="{{ __('focus.tab.break_over') }}"
    wire:key="fmb-timer"
>
    <div class="fmb-timer-card">
        <div class="fmb-timer-head">
            <button type="button" class="fmb-timer-drag" aria-label="{{ __('focus.timer.move') }}">⠿</button>
            <span class="fmb-timer-label">
                @if ($timer['type'] === 'focus')
                    {{ __('focus.timer.focus_header', ['round' => $round, 'rounds' => $rounds]) }}
                @elseif ($timer['type'] === 'break')
                    {{ $breakIsLong ? __('focus.timer.break_long') : __('focus.timer.break_short') }}
                @else
                    {{ __('focus.timer.focus') }}
                @endif
            </span>
            <span class="fmb-timer-pct">{{ __('focus.timer.total', ['percent' => $progress?->percent() ?? 0]) }}</span>
        </div>

        @if ($timer['mode'] === 'running')
            <div class="fmb-timer-clock" data-timer-clock>--:--</div>
            <div class="fmb-timer-bar"><i data-timer-bar style="width: 100%"></i></div>

            @if ($timer['type'] === 'break')
                <div class="fmb-timer-step">
                    {{ __('focus.timer.break_step', ['round' => $round, 'rounds' => $rounds]) }}
                </div>
                <button type="button" class="fmb-timer-stop" wire:click="skipBreak">{{ __('focus.timer.skip_break') }}</button>
            @else
                <div class="fmb-timer-step">{{ $timerItem?->title ?? __('focus.common.no_step') }}</div>
                <button type="button" class="fmb-timer-stop" wire:click="stopTimer">{{ __('focus.timer.stop') }}</button>
            @endif
        @elseif ($timer['mode'] === 'over' && $timer['type'] === 'break')
            <div class="fmb-timer-over">
                <strong>{{ __('focus.timer.break_over') }}</strong>
                <p>{{ __('focus.timer.break_over_round', ['round' => $round, 'rounds' => $rounds]) }}</p>
                <div class="fmb-timer-actions">
                    <button type="button" class="fmb-timer-primary" wire:click="startNextFocus">{{ __('focus.timer.start_focus') }}</button>
                    <button type="button" wire:click="skipBreak">{{ __('focus.timer.skip') }}</button>
                </div>
            </div>
        @elseif ($timer['mode'] === 'over')
            <div class="fmb-timer-over">
                <strong>{{ __('focus.timer.over') }}</strong>
                <p>{{ __('focus.timer.over_help', ['round' => $round, 'rounds' => $rounds]) }}</p>
                <div class="fmb-timer-actions">
                    <button type="button" class="fmb-timer-primary" wire:click="timerDone">{{ __('focus.timer.yes_done') }}</button>
                    <button type="button" wire:click="extendTimer">{{ __('focus.timer.more_10') }}</button>
                    <button type="button" wire:click="restNow">{{ __('focus.timer.rest') }}</button>
                </div>
            </div>
        @else
            <div class="fmb-timer-idle-label">{{ __('focus.timer.start_block') }}</div>
            <div class="fmb-timer-blocks">
                @foreach ($blocks as $minutes)
                    <button type="button" class="fmb-timer-block {{ $loop->index === 1 ? 'is-primary' : '' }}" wire:click="startTimer({{ $minutes }})">
                        {{ __('focus.timer.minutes', ['minutes' => $minutes]) }}
                    </button>
                @endforeach
            </div>
            <div class="fmb-timer-step">{{ $timerItem?->title ?? __('focus.common.no_step') }}</div>
        @endif
    </div>
</aside>
